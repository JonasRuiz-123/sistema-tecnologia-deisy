<?php
/**
 * FONDAS - Acciones del detalle del ticket:
 * comentar, adjuntar archivo, cancelar, reasignar y cambiar prioridad.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('ver_tickets.php');
}

verify_csrf();

$db = (new Database())->getConnection();
$user = current_user();

$id = (int) ($_POST['id'] ?? 0);
$accion = post_value('accion');

if ($id <= 0) {
    flash('danger', 'Ticket no válido.');
    redirect('ver_tickets.php');
}

$stmt = $db->prepare('SELECT * FROM solicitud WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    abort(404, 'El ticket solicitado no existe.');
}

$esSolicitante = is_solicitante();
$esStaff = is_staff();
$esJefatura = is_jefatura();
$esDueno = (string) ($user['ci'] ?? '') === (string) $ticket['ci'];
$esAsignado = (int) ($ticket['especialista_id'] ?? 0) === (int) ($user['id'] ?? 0);

if ($esSolicitante && !$esDueno) {
    abort(403, 'No tiene permisos para modificar este ticket.');
}

$estatusActual = normalize_status($ticket['estatus']);
$cerrado = in_array($estatusActual, ['CERRADO', 'CANCELADO'], true);

if (!rate_limit_hit('ticket_acciones', 30, 60)) {
    flash('danger', 'Demasiadas acciones seguidas. Espere un momento.');
    redirect('ticket_detalle.php?id=' . $id);
}

try {
    switch ($accion) {
        case 'comentar':
            $texto = trim((string) ($_POST['comentario'] ?? ''));

            if ($texto === '') {
                flash('danger', 'Escriba un comentario antes de enviarlo.');
                break;
            }
            if (mb_strlen($texto) > 3000) {
                flash('danger', 'El comentario no puede superar los 3000 caracteres.');
                break;
            }

            $insert = $db->prepare(
                'INSERT INTO solicitud_comentarios (id_solicitud, autor_nombre, autor_ci, autor_rol, comentario)
                 VALUES (:id, :nombre, :ci, :rol, :comentario)'
            );
            $insert->execute([
                ':id' => $id,
                ':nombre' => (string) ($user['nombre'] ?? 'Usuario'),
                ':ci' => (string) ($user['ci'] ?? ''),
                ':rol' => (string) ($user['rol'] ?? ''),
                ':comentario' => $texto,
            ]);

            audit_log($db, 'Comentario en Ticket', 'Se agregó un comentario al ticket #' . $id . '.');

            $autorCi = (string) ($user['ci'] ?? '');
            $autorId = (int) ($user['id'] ?? 0);
            $enlace = app_url('ticket_detalle.php?id=' . $id);

            if ((string) $ticket['ci'] !== $autorCi) {
                notificar_ci($db, (string) $ticket['ci'], 'Nuevo comentario en el ticket #' . $id,
                    mb_substr($texto, 0, 140), $enlace);
            }

            if (!empty($ticket['especialista_id']) && (int) $ticket['especialista_id'] !== $autorId) {
                notificar($db, 'especialista', (string) $ticket['especialista_id'],
                    'Nuevo comentario en el ticket #' . $id, mb_substr($texto, 0, 140), $enlace);
            }

            flash('success', 'Comentario publicado.');
            break;

        case 'adjuntar':
            $file = $_FILES['adjunto'] ?? null;

            if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                flash('danger', 'Seleccione un archivo para adjuntar.');
                break;
            }
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                flash('danger', 'No se pudo recibir el archivo. Intente de nuevo.');
                break;
            }
            if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > UPLOAD_MAX_BYTES) {
                flash('danger', 'El archivo supera el tamaño máximo permitido.');
                break;
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file((string) $file['tmp_name']) ?: '';
            $tiposPermitidos = [
                'application/pdf' => 'pdf',
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'text/plain' => 'txt',
            ];

            if (!isset($tiposPermitidos[$mime])) {
                flash('danger', 'Formato no permitido. Use PDF, JPG, PNG o TXT.');
                break;
            }

            $dir = __DIR__ . '/uploads/adjuntos';
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                flash('danger', 'No se pudo preparar el almacenamiento de adjuntos.');
                break;
            }

            $extension = $tiposPermitidos[$mime];
            $archivo = 'adj_' . $id . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
            $destino = $dir . '/' . $archivo;

            if (!move_uploaded_file((string) $file['tmp_name'], $destino)) {
                flash('danger', 'No se pudo guardar el archivo adjunto.');
                break;
            }

            $nombreOriginal = mb_substr(basename((string) ($file['name'] ?? 'archivo')), 0, 200);

            $insert = $db->prepare(
                'INSERT INTO solicitud_adjuntos (id_solicitud, archivo, nombre_original, mime, tamano, subido_por)
                 VALUES (:id, :archivo, :original, :mime, :tamano, :por)'
            );
            $insert->execute([
                ':id' => $id,
                ':archivo' => 'uploads/adjuntos/' . $archivo,
                ':original' => $nombreOriginal,
                ':mime' => $mime,
                ':tamano' => (int) $file['size'],
                ':por' => (string) ($user['nombre'] ?? 'Usuario'),
            ]);

            audit_log($db, 'Adjunto en Ticket', 'Se adjuntó un archivo al ticket #' . $id . ' (' . $mime . ').');
            flash('success', 'Archivo adjuntado correctamente.');
            break;

        case 'cancelar':
            if (!$esDueno && !$esJefatura) {
                abort(403, 'Solo el solicitante del ticket, el Gerente o el Coordinador pueden cancelarlo.');
            }
            if ($cerrado) {
                flash('warning', 'El ticket ya está cerrado o cancelado.');
                break;
            }

            $update = $db->prepare(
                "UPDATE solicitud SET estatus = 'CANCELADO', fechafinal = NOW()
                 WHERE id = :id AND estatus NOT IN ('CERRADO', 'CANCELADO')"
            );
            $update->execute([':id' => $id]);

            if ($update->rowCount() === 1) {
                audit_ticket($db, $id, $estatusActual, 'CANCELADO');
                audit_log($db, 'Ticket Cancelado', 'Se canceló el ticket #' . $id . '.');

                $enlace = app_url('ticket_detalle.php?id=' . $id);
                if ((string) $ticket['ci'] !== (string) ($user['ci'] ?? '')) {
                    notificar_ci($db, (string) $ticket['ci'], 'Ticket #' . $id . ' cancelado',
                        'La solicitud fue cancelada por la oficina de tecnología.', $enlace);
                }
                if (!empty($ticket['especialista_id']) && (int) $ticket['especialista_id'] !== (int) ($user['id'] ?? 0)) {
                    notificar($db, 'especialista', (string) $ticket['especialista_id'],
                        'Ticket #' . $id . ' cancelado', 'El ticket asignado fue cancelado.', $enlace);
                }

                flash('success', 'Ticket #' . $id . ' cancelado.');
            } else {
                flash('warning', 'El ticket cambió de estado antes de cancelarlo.');
            }
            break;

        case 'reasignar':
            if (!$esJefatura) {
                abort(403, 'Solo Gerente o Coordinador puede reasignar tickets.');
            }
            if ($estatusActual === 'CERRADO') {
                flash('warning', 'No se puede reasignar un ticket cerrado.');
                break;
            }

            $nuevoTecnico = (int) ($_POST['especialista_id'] ?? 0);
            $check = $db->prepare('SELECT id, especialista FROM especialista WHERE id = :id LIMIT 1');
            $check->execute([':id' => $nuevoTecnico]);
            $tecnico = $check->fetch();

            if (!$tecnico) {
                flash('danger', 'El especialista seleccionado no existe.');
                break;
            }

            $update = $db->prepare('UPDATE solicitud SET especialista_id = :esp WHERE id = :id');
            $update->execute([':esp' => $nuevoTecnico, ':id' => $id]);

            audit_log($db, 'Ticket Reasignado', 'El ticket #' . $id . ' fue reasignado a ' . $tecnico['especialista'] . '.');
            flash('success', 'Ticket reasignado a ' . $tecnico['especialista'] . '.');
            break;

        case 'prioridad':
            if (!$esJefatura && !$esAsignado) {
                abort(403, 'Solo Gerente, Coordinador o el técnico asignado pueden cambiar la prioridad.');
            }

            $prioridad = post_value('prioridad');
            if (!in_array($prioridad, ['Baja', 'Media', 'Alta', 'Urgente'], true)) {
                flash('danger', 'Prioridad no válida.');
                break;
            }

            $update = $db->prepare('UPDATE solicitud SET prioridad = :prioridad WHERE id = :id');
            $update->execute([':prioridad' => $prioridad, ':id' => $id]);

            audit_log($db, 'Prioridad de Ticket', 'Ticket #' . $id . ' marcado como prioridad ' . $prioridad . '.');
            flash('success', 'Prioridad actualizada a ' . $prioridad . '.');
            break;

        case 'encuesta':
            if (!$esDueno || $estatusActual !== 'CERRADO') {
                flash('danger', 'Solo el solicitante del ticket puede calificarlo, una vez cerrado.');
                break;
            }
            if ($ticket['encuesta_nota'] !== null) {
                flash('warning', 'Este ticket ya fue calificado.');
                break;
            }

            $nota = (int) ($_POST['nota'] ?? 0);
            $comentario = trim((string) ($_POST['comentario'] ?? ''));

            if ($nota < 1 || $nota > 5) {
                flash('danger', 'Seleccione una calificación entre 1 y 5.');
                break;
            }
            if (mb_strlen($comentario) > 500) {
                flash('danger', 'El comentario no puede superar los 500 caracteres.');
                break;
            }

            $update = $db->prepare(
                'UPDATE solicitud
                 SET encuesta_nota = :nota, encuesta_comentario = :comentario, encuesta_fecha = NOW()
                 WHERE id = :id AND encuesta_nota IS NULL'
            );
            $update->execute([
                ':nota' => $nota,
                ':comentario' => $comentario !== '' ? $comentario : null,
                ':id' => $id,
            ]);

            if ($update->rowCount() === 1) {
                audit_log($db, 'Encuesta de Satisfacción', 'Ticket #' . $id . ' calificado con ' . $nota . '/5.');
                flash('success', 'Gracias por calificar el servicio.');
            } else {
                flash('warning', 'El ticket ya había sido calificado.');
            }
            break;

        default:
            flash('danger', 'Acción no reconocida.');
    }
} catch (Throwable $exception) {
    app_log('Error en detalle de ticket', ['accion' => $accion, 'error' => $exception->getMessage()]);
    flash('danger', 'No se pudo completar la acción. Intente de nuevo.');
}

redirect('ticket_detalle.php?id=' . $id);
