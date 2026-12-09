<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('gestion_clave.php');
}

verify_csrf();

if (!rate_limit_hit('guardar_clave', 10, 300)) {
    flash('danger', 'Demasiados intentos. Espere unos minutos e intente de nuevo.');
    redirect('gestion_clave.php');
}

$token = trim((string) ($_POST['token'] ?? ''));
$password = (string) ($_POST['p1'] ?? '');
$passwordConf = (string) ($_POST['p2'] ?? '');

if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    flash('danger', 'El enlace de recuperación no es válido. Solicite uno nuevo.');
    redirect('gestion_clave.php');
}

if (!valid_password($password)) {
    flash('danger', password_policy_error($password) ?? 'La contraseña no cumple la política de seguridad.');
    redirect('nueva_clave.php?token=' . urlencode($token));
}

if ($password !== $passwordConf) {
    flash('danger', 'Las contraseñas no coinciden.');
    redirect('nueva_clave.php?token=' . urlencode($token));
}

try {
    $db = (new Database())->getConnection();
    $db->beginTransaction();

    $stmt = $db->prepare(
        'SELECT id, user_type, ci
         FROM password_resets
         WHERE token_hash = :hash AND used_at IS NULL AND expires_at > NOW()
         LIMIT 1
         FOR UPDATE'
    );
    $stmt->execute([':hash' => password_reset_hash($token)]);
    $reset = $stmt->fetch();

    if (!$reset) {
        $db->rollBack();
        flash('danger', 'El enlace de recuperación expiró o ya fue utilizado. Solicite uno nuevo.');
        redirect('gestion_clave.php');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    if ($reset['user_type'] === 'especialista') {
        $update = $db->prepare(
            'UPDATE especialista
             SET password = :password, estatus_cuenta = :estatus,
                 intentos_fallidos = 0, ultimo_intento_fallido = NULL,
                 forzar_cambio_clave = 0
             WHERE ci = :ci'
        );
        $update->execute([
            ':password' => $hash,
            ':estatus' => 'Activo',
            ':ci' => $reset['ci'],
        ]);
        $displayName = (string) $reset['ci'];
    } else {
        $update = $db->prepare(
            'UPDATE solicitante
             SET password = :password, estatus_cuenta = :estatus,
                 intentos_fallidos = 0, ultimo_intento_fallido = NULL,
                 forzar_cambio_clave = 0
             WHERE ci = :ci'
        );
        $update->execute([
            ':password' => $hash,
            ':estatus' => 'Activo',
            ':ci' => $reset['ci'],
        ]);
        $displayName = (string) $reset['ci'];
    }

    if ($update->rowCount() === 0) {
        $db->rollBack();
        flash('danger', 'No se encontró la cuenta asociada. Contacte a la oficina de tecnología.');
        redirect('gestion_clave.php');
    }

    $used = $db->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id');
    $used->execute([':id' => $reset['id']]);

    // Invalidar cualquier otro token pendiente del mismo usuario.
    $invalidate = $db->prepare(
        'UPDATE password_resets SET used_at = NOW()
         WHERE user_type = :user_type AND ci = :ci AND used_at IS NULL'
    );
    $invalidate->execute([':user_type' => $reset['user_type'], ':ci' => $reset['ci']]);

    $db->commit();

    audit_log($db, 'Cambio de Contraseña', 'El usuario actualizó su contraseña mediante enlace temporal.', $displayName, client_ip());

    flash('success', 'Su contraseña fue actualizada correctamente. Ya puede iniciar sesión.');
    redirect('login.php');
} catch (Throwable $exception) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    app_log('Error al guardar nueva contraseña', ['error' => $exception->getMessage()]);
    flash('danger', 'No se pudo guardar la contraseña. Intente de nuevo.');
    redirect('gestion_clave.php');
}
