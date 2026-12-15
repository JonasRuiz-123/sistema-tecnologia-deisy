<?php
/*SISTEMA FONDAS - actualizacion de estatus y asistencia del personal.*/

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/database.php';

require_login();

if (!is_staff()) {
    abort(403, 'No tiene permisos para actualizar la asistencia.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('control_personal.php');
}

verify_csrf();

$user = current_user();
$esJefatura = is_jefatura();

$idEspecialista = (int) ($_POST['id_especialista'] ?? 0);
$estado = post_value('disponibilidad');
$motivo = post_value('motivo_permiso');
$fechaDesde = post_value('fecha_desde');
$fechaHasta = post_value('fecha_hasta');

$estadosValidos = ['Activo', 'Inactivo', 'Reposo Médico', 'Vacaciones', 'Permiso Institucional'];

if ($idEspecialista <= 0) {
    flash('danger', 'No se recibió el especialista a actualizar.');
    redirect('control_personal.php');
}

if (!$esJefatura && $idEspecialista !== (int) $user['id']) {
    abort(403, 'Solo puede actualizar su propio estatus.');
}

if (!in_array($estado, $estadosValidos, true)) {
    flash('danger', 'El estatus seleccionado no es válido.');
    redirect('control_personal.php');
}

if (($fechaDesde !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde))
    || ($fechaHasta !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta))) {
    flash('danger', 'Las fechas indicadas no son válidas.');
    redirect('control_personal.php');
}

if ($fechaDesde !== '' && $fechaHasta !== '' && $fechaHasta < $fechaDesde) {
    flash('danger', 'La fecha "Hasta" no puede ser anterior a la fecha "Desde".');
    redirect('control_personal.php');
}

$db = (new Database())->getConnection();

try {
    $check = $db->prepare('SELECT id FROM especialista WHERE id = :id LIMIT 1');
    $check->execute([':id' => $idEspecialista]);
    if (!$check->fetchColumn()) {
        flash('danger', 'El especialista indicado no existe.');
        redirect('control_personal.php');
    }

    $reposoArchivoRuta = null;

    if ($estado === 'Reposo Médico' && isset($_FILES['reposo_medico_file']) && ($_FILES['reposo_medico_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['reposo_medico_file'];

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al subir el archivo de reposo médico.');
        }

        if (($file['size'] ?? 0) > UPLOAD_MAX_BYTES) {
            throw new RuntimeException('El archivo supera el tamaño máximo permitido (2 MB).');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: '';
        $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

        if (!isset($allowedTypes[$mime])) {
            throw new RuntimeException('Solo se permiten archivos JPG y PNG para el reposo médico.');
        }

        $uploadDir = dirname(__DIR__) . '/uploads/reposos';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('No se pudo preparar el directorio de reposos.');
        }

        $extension = $allowedTypes[$mime];
        $filename = 'reposo_' . $idEspecialista . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $destination = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('No se pudo guardar el archivo de reposo médico.');
        }

        $reposoArchivoRuta = 'uploads/reposos/' . $filename;
    }

    $db->beginTransaction();

    // Al marcar entrada se limpia la hora de salida en el resto de estados
    // se registra la hora actual como salida/permiso.
    $horaSalida = in_array($estado, ['Activo', 'Disponible'], true) ? null : date('H:i:s');

    $update = $db->prepare(
        'UPDATE especialista
         SET disponibilidad = :estado_disponibilidad,
             estado_asistencia = :estado_asistencia,
             motivo_permiso = :motivo,
             hora_salida_permiso = :hora_salida
         WHERE id = :id'
    );
    $update->execute([
        ':estado_disponibilidad' => $estado,
        ':estado_asistencia' => $estado,
        ':motivo' => $motivo,
        ':hora_salida' => $horaSalida,
        ':id' => $idEspecialista,
    ]);

    $insert = $db->prepare(
        'INSERT INTO asistencia_historico
            (id_especialista, tipo_movimiento, fecha, hora, fecha_inicio, fecha_fin_permiso, detalle, reposo_archivo)
         VALUES
            (:id, :movimiento, CURDATE(), CURTIME(), :fecha_inicio, :fecha_fin, :detalle, :archivo)'
    );
    $insert->execute([
        ':id' => $idEspecialista,
        ':movimiento' => $estado,
        ':fecha_inicio' => $fechaDesde !== '' ? $fechaDesde : null,
        ':fecha_fin' => $fechaHasta !== '' ? $fechaHasta : null,
        ':detalle' => $motivo,
        ':archivo' => $reposoArchivoRuta,
    ]);

    $db->commit();

    audit_log($db, 'Actualización de Asistencia', 'Se actualizó el estatus a ' . $estado . '.');

    flash('success', 'Estatus actualizado correctamente.');
    redirect('control_personal.php');
} catch (Throwable $exception) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    app_log('Error al actualizar asistencia', ['error' => $exception->getMessage()]);

    if (isset($destination) && is_file($destination)) {
        @unlink($destination);
    }

    flash('danger', $exception instanceof RuntimeException ? $exception->getMessage() : 'No se pudo actualizar el estatus.');
    redirect('control_personal.php');
}
