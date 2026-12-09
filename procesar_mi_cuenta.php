<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('mi_cuenta.php');
}

verify_csrf();

if (!rate_limit_hit('mi_cuenta', 10, 300)) {
    flash('danger', 'Demasiados intentos. Espere unos minutos antes de volver a intentar.');
    redirect('mi_cuenta.php');
}

$current = (string) ($_POST['current_password'] ?? '');
$password = (string) ($_POST['password'] ?? '');
$passwordConf = (string) ($_POST['password_conf'] ?? '');

if ($current === '' || $password === '' || $passwordConf === '') {
    flash('danger', 'Complete todos los campos de contraseña.');
    redirect('mi_cuenta.php');
}

if ($password !== $passwordConf) {
    flash('danger', 'Las contraseñas nuevas no coinciden.');
    redirect('mi_cuenta.php');
}

$policyError = password_policy_error($password);
if ($policyError !== null) {
    flash('danger', $policyError);
    redirect('mi_cuenta.php');
}

try {
    $db = (new Database())->getConnection();
    $user = current_user();
    $userType = (string) ($user['user_type'] ?? '');
    $ci = (string) ($user['ci'] ?? '');
    $nombre = (string) ($user['nombre'] ?? 'Usuario');

    if ($userType !== 'especialista' && $userType !== 'solicitante') {
        abort(403, 'No se pudo identificar su tipo de cuenta.');
    }

    // Límite persistente por IP + cédula para el cambio de contraseña.
    if (!throttle_hit($db, 'mi_cuenta_ip', '', 60, 600) || !throttle_hit($db, 'mi_cuenta_ci', $ci, 10, 600)) {
        audit_log($db, 'Cambio de Contraseña Bloqueado', 'Demasiados intentos desde la misma IP o cédula.', $nombre, client_ip());
        flash('danger', 'Demasiados intentos. Espere unos minutos antes de volver a intentar.');
        redirect('mi_cuenta.php');
    }

    if ($userType === 'especialista') {
        $stmt = $db->prepare('SELECT password FROM especialista WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) ($user['id'] ?? 0)]);
    } else {
        $stmt = $db->prepare('SELECT password FROM solicitante WHERE ci = :ci LIMIT 1');
        $stmt->execute([':ci' => $ci]);
    }

    $row = $stmt->fetch();
    $hashActual = (string) ($row['password'] ?? '');

    if ($hashActual === '' || !password_verify($current, $hashActual)) {
        audit_log($db, 'Cambio de Contraseña Fallido', 'La contraseña actual no coincide.', $nombre, client_ip());
        flash('danger', 'La contraseña actual no es correcta.');
        redirect('mi_cuenta.php');
    }

    if (password_verify($password, $hashActual)) {
        flash('danger', 'La contraseña nueva debe ser diferente a la actual.');
        redirect('mi_cuenta.php');
    }

    $nuevoHash = password_hash($password, PASSWORD_DEFAULT);

    if ($userType === 'especialista') {
        $update = $db->prepare(
            'UPDATE especialista
             SET password = :password, intentos_fallidos = 0, ultimo_intento_fallido = NULL,
                 forzar_cambio_clave = 0
             WHERE id = :id'
        );
        $update->execute([
            ':password' => $nuevoHash,
            ':id' => (int) ($user['id'] ?? 0),
        ]);
    } else {
        $update = $db->prepare(
            'UPDATE solicitante
             SET password = :password, intentos_fallidos = 0, ultimo_intento_fallido = NULL,
                 forzar_cambio_clave = 0
             WHERE ci = :ci'
        );
        $update->execute([
            ':password' => $nuevoHash,
            ':ci' => $ci,
        ]);
    }

    throttle_reset($db, 'mi_cuenta_ci', $ci);
    unset($_SESSION['must_change_password']);

    audit_log($db, 'Cambio de Contraseña', 'El usuario actualizó su contraseña desde Mi cuenta.', $nombre, client_ip());

    flash('success', 'Su contraseña fue actualizada correctamente.');
    redirect('mi_cuenta.php');
} catch (Throwable $exception) {
    app_log('Error al cambiar la contraseña', ['error' => $exception->getMessage()]);
    flash('danger', 'No se pudo actualizar la contraseña. Intente de nuevo.');
    redirect('mi_cuenta.php');
}
