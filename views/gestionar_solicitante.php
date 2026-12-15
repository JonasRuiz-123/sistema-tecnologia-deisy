<?php
/**
 * FONDAS - Administración de cuentas de solicitantes.
 * Módulo exclusivo de la jefatura (Gerente o Coordinador): activar, desactivar, desbloquear y
 * restablecer la contraseña con una clave temporal.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/database.php';

require_login();

if (!is_jefatura()) {
    abort(403, 'Solo Gerente o Coordinador puede administrar las cuentas de solicitantes.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('control_personal.php#solicitantes');
}

verify_csrf();

$accion = post_value('accion');
$ci = normalize_ci($_POST['ci'] ?? '');
$accionesValidas = ['activar', 'desactivar', 'desbloquear', 'reset'];

if ($ci === '' || !in_array($accion, $accionesValidas, true)) {
    flash('danger', 'Solicitud no válida para la cuenta del solicitante.');
    redirect('control_personal.php#solicitantes');
}

try {
    $db = (new Database())->getConnection();

    $stmt = $db->prepare(
        'SELECT ci, nombre, estatus_cuenta
         FROM solicitante WHERE ci = :ci LIMIT 1'
    );
    $stmt->execute([':ci' => $ci]);
    $cuenta = $stmt->fetch();

    if (!$cuenta) {
        flash('danger', 'La cuenta de solicitante indicada no existe.');
        redirect('control_personal.php#solicitantes');
    }

    $nombreCuenta = (string) $cuenta['nombre'];

    if ($accion === 'reset') {
        $temporal = temporary_password(14);
        $hash = password_hash($temporal, PASSWORD_DEFAULT);

        $update = $db->prepare(
            "UPDATE solicitante
             SET password = :password, estatus_cuenta = 'Activo',
                 intentos_fallidos = 0, ultimo_intento_fallido = NULL,
                 forzar_cambio_clave = 1
             WHERE ci = :ci"
        );
        $update->execute([
            ':password' => $hash,
            ':ci' => $ci,
        ]);

        audit_log(
            $db,
            'Cuenta de Solicitante Restablecida',
            'La jefatura generó una contraseña temporal para la cédula ' . $ci . ' (' . $nombreCuenta . ').',
            null,
            client_ip()
        );

        flash(
            'success',
            'Contraseña temporal para ' . $nombreCuenta . ' (CI ' . $ci . '): ' . $temporal
            . '. Entréguela personalmente: el sistema le pedirá cambiarla al iniciar sesión.'
        );
    } else {
        $nuevoEstatus = $accion === 'desactivar' ? 'Inactivo' : 'Activo';

        $update = $db->prepare(
            'UPDATE solicitante
             SET estatus_cuenta = :estatus, intentos_fallidos = 0, ultimo_intento_fallido = NULL
             WHERE ci = :ci'
        );
        $update->execute([
            ':estatus' => $nuevoEstatus,
            ':ci' => $ci,
        ]);

        $etiqueta = $nuevoEstatus === 'Activo'
            ? ($accion === 'desbloquear' ? 'desbloqueó' : 'activó')
            : 'desactivó';

        audit_log(
            $db,
            'Cuenta de Solicitante Actualizada',
            'La jefatura ' . $etiqueta . ' la cuenta de la cédula ' . $ci . ' (' . $nombreCuenta . ').',
            null,
            client_ip()
        );

        flash('success', 'La cuenta de ' . $nombreCuenta . ' quedó en estado ' . $nuevoEstatus . '.');
    }

    redirect('control_personal.php#solicitantes');
} catch (Throwable $exception) {
    app_log('Error al administrar cuenta de solicitante', [
        'ci' => $ci,
        'accion' => $accion,
        'error' => $exception->getMessage(),
    ]);
    flash('danger', 'No se pudo actualizar la cuenta del solicitante. Intente de nuevo.');
    redirect('control_personal.php#solicitantes');
}
