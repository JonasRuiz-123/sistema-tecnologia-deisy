<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('gestion_clave.php');
}

verify_csrf();

if (!rate_limit_hit('recuperacion', 5, 300)) {
    flash('danger', 'Demasiados intentos de recuperación. Espere unos minutos.');
    redirect('gestion_clave.php');
}

try {
    $db = (new Database())->getConnection();
    $documento = normalize_ci($_POST['ci'] ?? '');
    $validacion = trim((string) ($_POST['verificacion'] ?? ''));

    if ($documento === '' || $validacion === '') {
        flash('danger', 'Debe indicar la cédula y el dato de validación.');
        redirect('gestion_clave.php');
    }

    // Límite persistente por IP y cédula para la recuperación.
    if (!throttle_hit($db, 'recuperacion_ip', '', 60, 900) || !throttle_hit($db, 'recuperacion_ci', $documento, 5, 900)) {
        audit_log($db, 'Recuperación Bloqueada', 'Demasiados intentos de recuperación desde la misma IP o cédula.', $documento, client_ip());
        flash('danger', 'Demasiados intentos de recuperación. Espere unos minutos.');
        redirect('gestion_clave.php');
    }

    $userType = null;
    $displayName = null;

    // Especialistas: cédula + correo registrado (sin exponer el ID interno).
    $stmt = $db->prepare(
        "SELECT id, ci, especialista, estatus_cuenta
         FROM especialista
         WHERE ci = :ci AND correo IS NOT NULL AND correo <> ''
           AND LOWER(correo) = :correo
         LIMIT 1"
    );
    $stmt->execute([
        ':ci' => $documento,
        ':correo' => mb_strtolower($validacion, 'UTF-8'),
    ]);
    $staff = $stmt->fetch();

    if ($staff) {
        if (($staff['estatus_cuenta'] ?? '') === 'Bloqueado') {
            flash('danger', 'La cuenta está bloqueada. Contacte a la oficina de tecnología.');
            redirect('gestion_clave.php');
        }
        $userType = 'especialista';
        $displayName = $staff['especialista'];
    } else {
        // Solicitantes: cédula + extensión.
        $stmt = $db->prepare(
            'SELECT ci, nombre, estatus_cuenta
             FROM solicitante WHERE ci = :ci AND extension = :extension LIMIT 1'
        );
        $stmt->execute([':ci' => $documento, ':extension' => (int) $validacion]);
        $requester = $stmt->fetch();

        if ($requester) {
            if (($requester['estatus_cuenta'] ?? '') === 'Bloqueado') {
                flash('danger', 'La cuenta está bloqueada. Contacte a la oficina de tecnología.');
                redirect('gestion_clave.php');
            }
            $userType = 'solicitante';
            $displayName = $requester['nombre'];
        }
    }

    if ($userType === null) {
        audit_log($db, 'Recuperación Fallida', 'Datos de validación incorrectos.', $documento, client_ip());
        flash('danger', 'Los datos no coinciden. Verifique su cédula y su dato de validación.');
        redirect('gestion_clave.php');
    }

    $token = password_reset_token();
    $hash = password_reset_hash($token);
    $expires = date('Y-m-d H:i:s', time() + PASSWORD_RESET_TTL);

    // Invalidar tokens anteriores del mismo usuario.
    $invalidate = $db->prepare(
        'UPDATE password_resets SET used_at = NOW()
         WHERE user_type = :user_type AND ci = :ci AND used_at IS NULL'
    );
    $invalidate->execute([':user_type' => $userType, ':ci' => $documento]);

    $insert = $db->prepare(
        'INSERT INTO password_resets (user_type, ci, token_hash, expires_at)
         VALUES (:user_type, :ci, :token_hash, :expires_at)'
    );
    $insert->execute([
        ':user_type' => $userType,
        ':ci' => $documento,
        ':token_hash' => $hash,
        ':expires_at' => $expires,
    ]);

    throttle_reset($db, 'recuperacion_ci', $documento);

    audit_log($db, 'Recuperación Iniciada', 'Se generó un token temporal de recuperación.', $displayName, client_ip());
    redirect('nueva_clave.php?token=' . urlencode($token));
} catch (Throwable $exception) {
    app_log('Error en recuperación', ['error' => $exception->getMessage()]);
    flash('danger', 'No se pudo procesar la recuperación. Intente de nuevo.');
    redirect('gestion_clave.php');
}
