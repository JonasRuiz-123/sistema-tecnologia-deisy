<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

if (!rate_limit_hit('login', 10, 60)) {
    flash('danger', 'Demasiados intentos. Espere un minuto antes de volver a intentar.');
    redirect('login.php');
}

verify_csrf();

$db = null;

try {
    $db = (new Database())->getConnection();
    $ci = normalize_ci($_POST['ci'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($ci === '' || $password === '') {
        flash('danger', 'Debe indicar cédula y contraseña.');
        redirect('login.php');
    }

    // Límite persistente por IP y cédula: frena fuerza bruta incluso con
    // sesiones nuevas o cookies limpiadas. Fail-open si falta la tabla.
    if (!throttle_hit($db, 'login_ip', '', 100, 300) || !throttle_hit($db, 'login_ci', $ci, 10, 300)) {
        audit_log($db, 'Login Bloqueado', 'Demasiados intentos desde la misma IP o cédula.', $ci, client_ip());
        flash('danger', 'Demasiados intentos. Espere unos minutos antes de volver a intentar.');
        redirect('login.php');
    }

    $stmt = $db->prepare(
        'SELECT id, ci, especialista, rol, password, estatus_cuenta, intentos_fallidos, ultimo_intento_fallido, forzar_cambio_clave
         FROM especialista WHERE ci = :ci LIMIT 1'
    );
    $stmt->execute([':ci' => $ci]);
    $staff = $stmt->fetch();

    $stmt = $db->prepare(
        'SELECT ci, nombre, password, estatus_cuenta, intentos_fallidos, ultimo_intento_fallido, forzar_cambio_clave
         FROM solicitante WHERE ci = :ci LIMIT 1'
    );
    $stmt->execute([':ci' => $ci]);
    $requester = $stmt->fetch();

    if (!$staff && !$requester) {
        audit_log($db, 'Login Fallido', 'Intento de acceso con cédula no registrada.', $ci, client_ip());
        flash('danger', 'Cédula o contraseña incorrecta.');
        redirect('login.php');
    }

    $account = $staff ?: $requester;
    $userType = $staff ? 'especialista' : 'solicitante';
    $displayName = $staff ? $staff['especialista'] : $requester['nombre'];

    $attempts = (int) ($account['intentos_fallidos'] ?? 0);
    $lastAttempt = $account['ultimo_intento_fallido'] ?? null;
    $locked = false;

    if ($attempts >= LOGIN_MAX_ATTEMPTS && $lastAttempt !== null) {
        $last = strtotime((string) $lastAttempt);
        if ($last !== false && (time() - $last) < (LOGIN_LOCK_MINUTES * 60)) {
            $locked = true;
        }
    }

    if ($locked) {
        audit_log($db, 'Login Bloqueado', 'Cuenta bloqueada temporalmente por intentos fallidos.', $displayName, client_ip());
        flash('danger', 'Cuenta bloqueada temporalmente. Intente de nuevo en ' . LOGIN_LOCK_MINUTES . ' minutos.');
        redirect('login.php');
    }

    if (($account['estatus_cuenta'] ?? '') !== 'Activo') {
        audit_log($db, 'Login Fallido', 'Cuenta inactiva o pendiente.', $displayName, client_ip());
        flash('danger', 'La cuenta no está activa. Contacte a la oficina de tecnología.');
        redirect('login.php');
    }

    $hash = (string) ($account['password'] ?? '');
    if ($hash === '' || !password_verify($password, $hash)) {
        $failSql = $staff
            ? 'UPDATE especialista SET intentos_fallidos = intentos_fallidos + 1, ultimo_intento_fallido = NOW() WHERE id = :id'
            : 'UPDATE solicitante SET intentos_fallidos = intentos_fallidos + 1, ultimo_intento_fallido = NOW() WHERE ci = :id';

        $fail = $db->prepare($failSql);
        $fail->execute([':id' => $staff ? $staff['id'] : $requester['ci']]);

        audit_log($db, 'Login Fallido', 'Contraseña incorrecta.', $displayName, client_ip());
        flash('danger', 'Cédula o contraseña incorrecta.');
        redirect('login.php');
    }

    // Éxito: limpiar intentos y regenerar sesión.
    $resetSql = $staff
        ? 'UPDATE especialista SET intentos_fallidos = 0, ultimo_intento_fallido = NULL WHERE id = :id'
        : 'UPDATE solicitante SET intentos_fallidos = 0, ultimo_intento_fallido = NULL WHERE ci = :id';

    $reset = $db->prepare($resetSql);
    $reset->execute([':id' => $staff ? $staff['id'] : $requester['ci']]);

    // Acceso correcto: liberar la cubeta de esta cédula.
    throttle_reset($db, 'login_ci', $ci);

    if ($staff) {
        session_login([
            'id' => (int) $staff['id'],
            'ci' => (string) ($staff['ci'] ?? ''),
            'nombre' => (string) $staff['especialista'],
            'rol' => (string) $staff['rol'],
            'user_type' => 'especialista',
            'must_change' => (int) ($staff['forzar_cambio_clave'] ?? 0) === 1,
        ]);
    } else {
        session_login([
            'id' => (string) $requester['ci'],
            'ci' => (string) $requester['ci'],
            'nombre' => (string) $requester['nombre'],
            'rol' => 'Solicitante',
            'user_type' => 'solicitante',
            'must_change' => (int) ($requester['forzar_cambio_clave'] ?? 0) === 1,
        ]);
    }

    audit_log($db, 'Inicio de Sesión', 'Acceso exitoso al sistema (' . $userType . ').', $displayName, client_ip());
    redirect(home_url());
} catch (Throwable $exception) {
    app_log('Error en validar_login', ['error' => $exception->getMessage()]);
    flash('danger', 'No se pudo procesar el inicio de sesión. Intente de nuevo.');
    redirect('login.php');
}
