<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('registro.php');
}

verify_csrf();

$db = (new Database())->getConnection();
$user = current_user();

$ci = normalize_ci($_POST['ci'] ?? '');
$area = post_value('area_problema');
$idTipo = (int) ($_POST['id_tipo'] ?? 0);
$idMarca = (int) ($_POST['id_marca'] ?? 0);
$descripcion = post_value('descripcion');

$areasValidas = array_keys(area_specialty_map());

if ($ci === '' || $area === '' || $idTipo <= 0 || $idMarca <= 0 || $descripcion === '') {
    flash('danger', 'Complete todos los campos obligatorios.');
    redirect('registro.php');
}

if (!in_array($area, $areasValidas, true)) {
    flash('danger', 'El área seleccionada no es válida.');
    redirect('registro.php');
}

if (mb_strlen($descripcion) > 2000) {
    flash('danger', 'La descripción no puede superar los 2000 caracteres.');
    redirect('registro.php');
}

try {
    // La cédula debe corresponder al usuario de la sesión.
    if (is_staff()) {
        $stmt = $db->prepare('SELECT ci FROM especialista WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $user['id']]);
        $sessionCi = normalize_ci($stmt->fetchColumn() ?: '');
    } else {
        $sessionCi = normalize_ci((string) $user['ci']);
    }

    if ($sessionCi === '' || $sessionCi !== $ci) {
        abort(403, 'La cédula enviada no corresponde a su sesión.');
    }

    $checkRequester = $db->prepare('SELECT ci FROM solicitante WHERE ci = :ci LIMIT 1');
    $checkRequester->execute([':ci' => $ci]);
    if (!$checkRequester->fetchColumn()) {
        flash('danger', 'No existe una ficha de solicitante asociada a su cédula.');
        redirect('registro.php');
    }

    $checkType = $db->prepare('SELECT id FROM tipo WHERE id = :id LIMIT 1');
    $checkType->execute([':id' => $idTipo]);
    if (!$checkType->fetchColumn()) {
        flash('danger', 'El tipo de equipo seleccionado no es válido.');
        redirect('registro.php');
    }

    $checkBrand = $db->prepare('SELECT id FROM marca WHERE id = :id LIMIT 1');
    $checkBrand->execute([':id' => $idMarca]);
    if (!$checkBrand->fetchColumn()) {
        flash('danger', 'La marca seleccionada no es válida.');
        redirect('registro.php');
    }

    $insert = $db->prepare(
        'INSERT INTO solicitud (ci, area_problema, tsolicitud, marca_id, descripcion, estatus, fechainicial)
         VALUES (:ci, :area, :tipo, :marca, :descripcion, :estatus, NOW())'
    );
    $insert->execute([
        ':ci' => $ci,
        ':area' => $area,
        ':tipo' => $idTipo,
        ':marca' => $idMarca,
        ':descripcion' => $descripcion,
        ':estatus' => 'ABIERTO',
    ]);

    $ticketId = (int) $db->lastInsertId();

    audit_ticket($db, $ticketId, 'N/A', 'ABIERTO');
    audit_log($db, 'Registro de Ticket', 'Se registró la solicitud #' . $ticketId . ' en el área ' . $area . '.');

    notificar_staff(
        $db,
        'Nuevo ticket #' . $ticketId,
        'Se registró una solicitud de ' . $area . ' por ' . ($user['nombre'] ?? 'un usuario') . '.',
        app_url('ver_tickets.php')
    );

    flash('success', 'Solicitud #' . $ticketId . ' registrada correctamente. Un técnico del área la atenderá.');
    redirect('ver_tickets.php');
} catch (Throwable $exception) {
    app_log('Error al registrar ticket', ['error' => $exception->getMessage()]);
    flash('danger', 'No se pudo registrar la solicitud. Intente de nuevo.');
    redirect('registro.php');
}
