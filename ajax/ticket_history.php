<?php
/** FONDAS - Historial de un ticket para el modal de auditoría (bajo demanda). */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/database.php';

require_login();

if (!is_jefatura()) {
    json_response(['error' => 'No autorizado'], 403);
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    json_response(['error' => 'Ticket no válido.'], 422);
}

try {
    $db = (new Database())->getConnection();
    $stmt = $db->prepare(
        'SELECT estatus_anterior, estatus_nuevo, usuario_que_cambio, rol_usuario,
                direccion_ip, fecha_movimiento
         FROM auditoria_solicitudes
         WHERE id_solicitud = :id
         ORDER BY fecha_movimiento DESC, id_auditoria DESC'
    );
    $stmt->execute([':id' => $id]);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($logs === []) {
        json_response([
            'count' => 0,
            'html' => '<p style="padding:15px; text-align:center; color:#777;">No hay historial disponible para este ticket.</p>',
        ]);
    }

    $html = '<table style="width:100%; border-collapse: collapse; font-size: 0.9em; text-align: left;">';
    $html .= '<thead style="background:#e8f5e9; border-bottom: 2px solid #2e7d32;"><tr>'
        . '<th style="padding:10px;">Fecha y Hora</th>'
        . '<th style="padding:10px;">Transición de Estado</th>'
        . '<th style="padding:10px;">Usuario Responsable</th>'
        . '<th style="padding:10px;">Dispositivo / IP</th>'
        . '</tr></thead><tbody>';

    foreach ($logs as $log) {
        $clase_ant = 'cerrado';
        if ($log['estatus_anterior'] === 'ABIERTO') {
            $clase_ant = 'abierto';
        } elseif ($log['estatus_anterior'] === 'EN PROCESO') {
            $clase_ant = 'proceso';
        }

        $clase_nue = 'cerrado';
        if ($log['estatus_nuevo'] === 'ABIERTO') {
            $clase_nue = 'abierto';
        } elseif ($log['estatus_nuevo'] === 'EN PROCESO') {
            $clase_nue = 'proceso';
        }

        $html .= '<tr style="border-bottom: 1px solid #ddd;">'
            . '<td style="padding:10px; font-weight:bold; color:#455a64;">'
            . e(date('d/m/Y - h:i A', strtotime((string) $log['fecha_movimiento']))) . '</td>'
            . '<td style="padding:10px;">'
            . '<span class="status-pill ' . $clase_ant . '">' . e((string) ($log['estatus_anterior'] ?? 'N/A')) . '</span> ➔ '
            . '<span class="status-pill ' . $clase_nue . '">' . e((string) ($log['estatus_nuevo'] ?? 'N/A')) . '</span>'
            . '</td>'
            . '<td style="padding:10px;"><strong>' . e((string) ($log['usuario_que_cambio'] ?? 'Desconocido')) . '</strong>'
            . '<br><small style="color:#777;">Rol: ' . e((string) ($log['rol_usuario'] ?? 'N/A')) . '</small></td>'
            . '<td style="padding:10px;"><span class="ip-address">IP: ' . e((string) ($log['direccion_ip'] ?? '127.0.0.1')) . '</span></td>'
            . '</tr>';
    }

    $html .= '</tbody></table>';

    json_response(['count' => count($logs), 'html' => $html]);
} catch (Throwable $exception) {
    app_log('Error en ticket_history', ['error' => $exception->getMessage()]);
    json_response(['error' => 'No se pudo cargar el historial.'], 500);
}
