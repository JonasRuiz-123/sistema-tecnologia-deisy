<?php
/**
 * FONDAS - Administración del catálogo de áreas de atención.
 * Módulo exclusivo de la jefatura (Gerente o Coordinador).
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/database.php';

require_login();

if (!is_jefatura()) {
    abort(403, 'Solo Gerente o Coordinador puede administrar el catálogo de áreas.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('control_personal.php#areas');
}

verify_csrf();

$db = (new Database())->getConnection();
$accion = post_value('accion');

try {
    if ($accion === 'crear') {
        $nombre = trim(post_value('nombre'));
        $especialidad = trim(post_value('especialidad'));

        if ($nombre === '' || $especialidad === '') {
            flash('danger', 'Indique el nombre del área y su especialidad.');
            redirect('control_personal.php#areas');
        }

        if (mb_strlen($nombre) > 100 || mb_strlen($especialidad) > 100) {
            flash('danger', 'El nombre y la especialidad no pueden superar los 100 caracteres.');
            redirect('control_personal.php#areas');
        }

        $check = $db->prepare('SELECT id FROM area WHERE nombre = :nombre LIMIT 1');
        $check->execute([':nombre' => $nombre]);

        if ($check->fetchColumn()) {
            flash('warning', 'Ya existe un área con ese nombre.');
            redirect('control_personal.php#areas');
        }

        $insert = $db->prepare('INSERT INTO area (nombre, especialidad, activa) VALUES (:nombre, :especialidad, 1)');
        $insert->execute([':nombre' => $nombre, ':especialidad' => $especialidad]);

        audit_log($db, 'Área Creada', 'Se añadió el área "' . $nombre . '" (' . $especialidad . ') al catálogo.');
        flash('success', 'Área "' . $nombre . '" añadida al catálogo.');
    } elseif ($accion === 'activar' || $accion === 'desactivar') {
        $id = (int) ($_POST['id'] ?? 0);
        $activa = $accion === 'activar' ? 1 : 0;

        $update = $db->prepare('UPDATE area SET activa = :activa WHERE id = :id');
        $update->execute([':activa' => $activa, ':id' => $id]);

        if ($update->rowCount() !== 1) {
            flash('warning', 'El área indicada no existe o no cambió.');
        } else {
            audit_log($db, 'Área Actualizada', 'El área #' . $id . ' quedó ' . ($activa ? 'activa' : 'inactiva') . ' en el catálogo.');
            flash('success', 'El área quedó ' . ($activa ? 'activa' : 'inactiva') . '.');
        }
    } else {
        flash('danger', 'Acción no reconocida.');
    }
} catch (Throwable $exception) {
    app_log('Error al administrar áreas', ['error' => $exception->getMessage()]);
    flash('danger', 'No se pudo actualizar el catálogo de áreas.');
}

redirect('control_personal.php#areas');
