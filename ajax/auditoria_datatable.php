<?php
/** FONDAS - Fuente de datos para las tablas de auditoría (procesamiento en servidor). */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/database.php';

require_login();

if (!is_jefatura()) {
    json_response(['error' => 'No autorizado'], 403);
}

$db = (new Database())->getConnection();

$tabla = (string) ($_GET['tabla'] ?? 'tickets');
$draw = (int) ($_GET['draw'] ?? 0);
$start = max(0, (int) ($_GET['start'] ?? 0));
$length = (int) ($_GET['length'] ?? 15);
if ($length <= 0 || $length > 100) {
    $length = 15;
}

$search = trim((string) ($_GET['search']['value'] ?? ''));
$desde = (string) ($_GET['desde'] ?? '');
$hasta = (string) ($_GET['hasta'] ?? '');

try {
    if ($tabla === 'general') {
        $from = ' FROM auditoria_general g';
        $dateColumn = 'g.fecha';
        $orderBy = 'g.fecha DESC, g.id DESC';
        $recordsTotal = (int) $db->query('SELECT COUNT(*) FROM auditoria_general')->fetchColumn();

        $where = [];
        $params = [];
    } else {
        $from = ' FROM auditoria_solicitudes a LEFT JOIN solicitud s ON a.id_solicitud = s.id';
        $dateColumn = 'a.fecha_movimiento';
        $orderBy = 'a.fecha_movimiento DESC, a.id_auditoria DESC';
        $recordsTotal = (int) $db->query('SELECT COUNT(*) FROM auditoria_solicitudes')->fetchColumn();

        $where = [];
        $params = [];
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
        $where[] = $dateColumn . ' >= :desde';
        $params[':desde'] = $desde . ' 00:00:00';
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
        $where[] = $dateColumn . ' < :hasta';
        $params[':hasta'] = date('Y-m-d', strtotime($hasta . ' +1 day')) . ' 00:00:00';
    }

    if ($search !== '') {
        $like = '%' . $search . '%';

        if ($tabla === 'general') {
            $where[] = '(g.tipo_movimiento LIKE :q1 OR g.descripcion LIKE :q2 OR g.usuario LIKE :q3 OR g.direccion_ip LIKE :q4)';
            for ($i = 1; $i <= 4; $i++) {
                $params[':q' . $i] = $like;
            }
        } else {
            $where[] = '(CAST(a.id_solicitud AS CHAR) LIKE :q1 OR a.usuario_que_cambio LIKE :q2
                OR a.cedula_usuario LIKE :q3 OR a.rol_usuario LIKE :q4 OR a.direccion_ip LIKE :q5
                OR a.user_agent LIKE :q6 OR a.estatus_anterior LIKE :q7 OR a.estatus_nuevo LIKE :q8
                OR s.descripcion LIKE :q9)';
            for ($i = 1; $i <= 9; $i++) {
                $params[':q' . $i] = $like;
            }
        }
    }

    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $countStmt = $db->prepare('SELECT COUNT(*)' . $from . $whereSql);
    $countStmt->execute($params);
    $recordsFiltered = (int) $countStmt->fetchColumn();

    $rows = [];

    if ($tabla === 'general') {
        $sql = 'SELECT g.id, g.tipo_movimiento, g.descripcion, g.usuario, g.direccion_ip, g.fecha'
            . $from . $whereSql . ' ORDER BY ' . $orderBy
            . ' LIMIT ' . $start . ', ' . $length;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $g) {
            $fechaTexto = date('d/m/Y - h:i A', strtotime((string) $g['fecha']));

            $rows[] = [
                'fecha' => $fechaTexto,
                'tipo' => (string) $g['tipo_movimiento'],
                'desc' => (string) $g['descripcion'],
                'usuario' => (string) $g['usuario'],
                'ip' => (string) ($g['direccion_ip'] ?? ''),
                'cells' => [
                    '<span style="color:#455a64; font-weight:bold;">' . e($fechaTexto) . '</span>',
                    '<span class="status-pill" style="background:#e3f2fd; color:#0288d1; border-color:#0288d1;">'
                        . e((string) $g['tipo_movimiento']) . '</span>',
                    '<span style="color:#444;">' . e((string) $g['descripcion']) . '</span>',
                    '<strong>' . e((string) $g['usuario']) . '</strong>',
                    '<span class="ip-address">' . e((string) ($g['direccion_ip'] ?? '')) . '</span>',
                ],
            ];
        }
    } else {
        $sql = 'SELECT a.id_auditoria, a.id_solicitud, a.estatus_anterior, a.estatus_nuevo,
                       a.usuario_que_cambio, a.cedula_usuario, a.rol_usuario, a.direccion_ip,
                       a.user_agent, a.fecha_movimiento, s.descripcion AS detalle_ticket'
            . $from . $whereSql . ' ORDER BY ' . $orderBy
            . ' LIMIT ' . $start . ', ' . $length;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $log) {
            $clase_ant = 'abierto';
            if ($log['estatus_anterior'] === 'CERRADO') {
                $clase_ant = 'cerrado';
            } elseif ($log['estatus_anterior'] === 'EN PROCESO') {
                $clase_ant = 'proceso';
            }

            $clase_nue = 'abierto';
            if ($log['estatus_nuevo'] === 'CERRADO') {
                $clase_nue = 'cerrado';
            } elseif ($log['estatus_nuevo'] === 'EN PROCESO') {
                $clase_nue = 'proceso';
            }

            $fechaTexto = date('d/m/Y - h:i A', strtotime((string) $log['fecha_movimiento']));
            $ua = (string) ($log['user_agent'] ?? 'Dispositivo Desconocido');

            $rows[] = [
                'ticket' => (string) $log['id_solicitud'],
                'detalle' => (string) ($log['detalle_ticket'] ?? 'Sin detalle'),
                'fecha' => $fechaTexto,
                'autor' => (string) ($log['usuario_que_cambio'] ?? 'Desconocido'),
                'ip' => (string) ($log['direccion_ip'] ?? '127.0.0.1'),
                'cells' => [
                    '<span data-fecha="' . date('Y-m-d', strtotime((string) $log['fecha_movimiento'])) . '" style="color: #455a64; font-weight: bold;">'
                        . e($fechaTexto) . '</span>',
                    'Cambio de estado:<br><span class="status-pill ' . $clase_ant . '">'
                        . e((string) ($log['estatus_anterior'] ?? 'N/A')) . '</span> ➔ '
                        . '<span class="status-pill ' . $clase_nue . '">'
                        . e((string) ($log['estatus_nuevo'] ?? 'N/A')) . '</span>',
                    '<strong>' . e((string) ($log['usuario_que_cambio'] ?? 'Desconocido')) . '</strong>'
                        . '<span class="info-secundaria">Cédula: ' . e((string) ($log['cedula_usuario'] ?? 'N/A')) . '</span>'
                        . '<span class="info-secundaria">Rol: ' . e((string) ($log['rol_usuario'] ?? 'N/A')) . '</span>',
                    '<span class="ip-address">IP: ' . e((string) ($log['direccion_ip'] ?? '127.0.0.1')) . '</span>'
                        . '<span class="info-secundaria" style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="' . e($ua) . '">'
                        . e($ua) . '</span>',
                    '<strong>Ticket #' . e((string) $log['id_solicitud']) . '</strong>'
                        . '<span class="info-secundaria">' . e((string) ($log['detalle_ticket'] ?? 'Sin detalle')) . '</span>',
                ],
            ];
        }
    }

    json_response([
        'draw' => $draw,
        'recordsTotal' => $recordsTotal,
        'recordsFiltered' => $recordsFiltered,
        'data' => $rows,
    ]);
} catch (Throwable $exception) {
    app_log('Error en auditoria_datatable', ['error' => $exception->getMessage()]);
    json_response(['error' => 'No se pudo cargar la auditoría.'], 500);
}
