<?php
/* FONDAS - Fuente de datos para la tabla de tickets (procesamiento en servidor).*/

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/database.php';

require_login();

$db = (new Database())->getConnection();
$user = current_user();
$esSolicitante = is_solicitante();
$esStaff = is_staff();

$draw = (int) ($_GET['draw'] ?? 0);
$start = max(0, (int) ($_GET['start'] ?? 0));
$length = (int) ($_GET['length'] ?? 10);
if ($length <= 0 || $length > 100) {
    $length = 10;
}

$search = trim((string) ($_GET['search']['value'] ?? ''));
$estado = (string) ($_GET['estado'] ?? 'todos');
$desde = (string) ($_GET['desde'] ?? '');
$hasta = (string) ($_GET['hasta'] ?? '');

$from = " FROM solicitud s
    LEFT JOIN tipo t ON s.tsolicitud = t.id
    LEFT JOIN marca m ON s.marca_id = m.id
    LEFT JOIN especialista e ON s.especialista_id = e.id
    LEFT JOIN solicitante sol ON s.ci = sol.ci";

$roleWhere = [];
$roleParams = [];

if ($esSolicitante) {
    $roleWhere[] = 's.ci = :ci';
    $roleParams[':ci'] = (string) $user['ci'];
}

try {
    $roleSql = $roleWhere ? ' WHERE ' . implode(' AND ', $roleWhere) : '';

    // Contadores de los chips calculados en SQL (sin traer todas las filas).
    $countsStmt = $db->prepare(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(estatus = 'ABIERTO' AND NOT (prioridad = 'Urgente' OR fechainicial <= NOW() - INTERVAL 1 HOUR)), 0) AS abierto,
                COALESCE(SUM(estatus = 'EN PROCESO'), 0) AS proceso,
                COALESCE(SUM(estatus = 'ABIERTO' AND (prioridad = 'Urgente' OR fechainicial <= NOW() - INTERVAL 1 HOUR)), 0) AS urgente,
                COALESCE(SUM(estatus = 'CERRADO'), 0) AS cerrado
         FROM solicitud s" . $roleSql
    );
    $countsStmt->execute($roleParams);
    $counts = $countsStmt->fetch() ?: [];
    $recordsTotal = (int) ($counts['total'] ?? 0);

    $where = $roleWhere;
    $params = $roleParams;

    switch ($estado) {
        case 'abierto':
            $where[] = "s.estatus = 'ABIERTO' AND NOT (s.prioridad = 'Urgente' OR s.fechainicial <= NOW() - INTERVAL 1 HOUR)";
            break;
        case 'urgente':
            $where[] = "s.estatus = 'ABIERTO' AND (s.prioridad = 'Urgente' OR s.fechainicial <= NOW() - INTERVAL 1 HOUR)";
            break;
        case 'proceso':
            $where[] = "s.estatus = 'EN PROCESO'";
            break;
        case 'cerrado':
            $where[] = "s.estatus = 'CERRADO'";
            break;
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
        $where[] = 's.fechainicial >= :desde';
        $params[':desde'] = $desde . ' 00:00:00';
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
        $where[] = 's.fechainicial < :hasta';
        $params[':hasta'] = date('Y-m-d', strtotime($hasta . ' +1 day')) . ' 00:00:00';
    }

    if ($search !== '') {
        $where[] = "(CAST(s.id AS CHAR) LIKE :q1 OR s.descripcion LIKE :q2 OR s.area_problema LIKE :q3
            OR e.especialista LIKE :q4 OR sol.nombre LIKE :q5 OR t.tipo LIKE :q6
            OR m.marca LIKE :q7 OR s.estatus LIKE :q8)";
        $like = '%' . $search . '%';
        for ($i = 1; $i <= 8; $i++) {
            $params[':q' . $i] = $like;
        }
    }

    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $countStmt = $db->prepare('SELECT COUNT(*)' . $from . $whereSql);
    $countStmt->execute($params);
    $recordsFiltered = (int) $countStmt->fetchColumn();

    $dataSql = "SELECT s.id, s.area_problema, s.descripcion, s.solucion, s.estatus, s.fechainicial,
                       s.especialista_id, s.prioridad, t.tipo AS tipo_equipo, m.marca AS marca_equipo,
                       e.especialista AS tecnico, sol.nombre AS nombre_persona,
                       sol.ubicacion AS departamento_origen"
        . $from . $whereSql . "
        ORDER BY CASE WHEN s.estatus = 'CERRADO' THEN 1 ELSE 0 END, s.fechainicial DESC
        LIMIT " . $start . ', ' . $length;

    $dataStmt = $db->prepare($dataSql);
    $dataStmt->execute($params);
    $tickets = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

    $rows = [];
    foreach ($tickets as $t) {
        $fecha_creacion = new DateTime((string) $t['fechainicial']);
        $ahora = new DateTime();
        $dif = $ahora->diff($fecha_creacion);
        $horas_pasadas = ($dif->days * 24) + $dif->h;
        $estatus_raw = strtoupper(trim((string) ($t['estatus'] ?? '')));

        $clase = 'abierto';
        $texto = (string) $t['estatus'];
        $prioridad = (string) ($t['prioridad'] ?? 'Media');
        $esUrgente = $estatus_raw === 'ABIERTO' && ($horas_pasadas >= 1 || $prioridad === 'Urgente');

        if ($estatus_raw === 'CERRADO') {
            $clase = 'cerrado';
        } elseif ($estatus_raw === 'EN PROCESO') {
            $clase = 'proceso';
        } elseif ($esUrgente) {
            $clase = 'urgente';
            $texto = $horas_pasadas >= 1 ? 'URGENTE (' . $horas_pasadas . 'H)' : 'URGENTE';
        }

        $puedeCerrar = is_jefe() || ((int) ($t['especialista_id'] ?? 0) === (int) $user['id']);

        $cells = [];

        // ID / enlace al detalle del ticket
        $cells[] = '<a href="ticket_detalle.php?id=' . (int) $t['id'] . '" class="ticket-id'
            . (($esStaff && $puedeCerrar) ? '' : ' is-muted') . '" title="Ver detalle del ticket">#'
            . (int) $t['id'] . '</a>';

        // Detalles de la falla
        $detalle = '<span class="ticket-desc">' . htmlspecialchars((string) $t['descripcion']) . '</span>';
        $detalle .= '<span class="ticket-meta">';
        if (!empty($t['area_problema'])) {
            $detalle .= '<i class="fas fa-tag" aria-hidden="true"></i> ' . htmlspecialchars((string) $t['area_problema'])
                . ' <span aria-hidden="true">·</span> ';
        }
        $detalle .= '<i class="fas fa-desktop" aria-hidden="true"></i> ' . htmlspecialchars((string) ($t['tipo_equipo'] ?? 'No indicado'))
            . ' <span aria-hidden="true">·</span> '
            . '<i class="fas fa-industry" aria-hidden="true"></i> ' . htmlspecialchars((string) ($t['marca_equipo'] ?? 'No registrada'))
            . ' <span aria-hidden="true">·</span> '
            . '<i class="fas fa-flag" aria-hidden="true"></i> ' . htmlspecialchars($prioridad)
            . '</span>';
        if ($estatus_raw === 'CERRADO' && !empty($t['solucion'])) {
            $detalle .= '<span class="ticket-meta" style="color: var(--f-green-800);">'
                . '<i class="fas fa-circle-check" aria-hidden="true"></i> <strong>Solución:</strong> '
                . htmlspecialchars((string) $t['solucion']) . '</span>';
        }
        $cells[] = $detalle;

        // Solicitante / ubicacion (solo personal)
        if (!$esSolicitante) {
            $cells[] = '<span class="ticket-person">' . htmlspecialchars((string) ($t['nombre_persona'] ?? 'N/A')) . '</span>'
                . '<small class="ticket-meta" style="margin-top:3px;">'
                . htmlspecialchars((string) ($t['departamento_origen'] ?? 'Sin ubicación')) . '</small>';
        }

        // Tecnico
        $cells[] = '<span class="ticket-person">' . htmlspecialchars((string) ($t['tecnico'] ?? 'Pendiente')) . '</span>';

        // Estado + acciones
        $estadoCell = '<span class="f-badge f-badge--' . e($clase) . ' status-pill ' . ($clase === 'urgente' ? 'f-pulse' : '') . '">'
            . htmlspecialchars($texto) . '</span>';

        if ($estatus_raw === 'ABIERTO' && $esStaff) {
            $estadoCell .= '<div class="ticket-actions"><form method="POST">'
                . csrf_field()
                . '<input type="hidden" name="aceptar_id" value="' . (int) $t['id'] . '">'
                . '<button type="submit" class="f-btn f-btn--primary f-btn--xs">'
                . '<i class="fas fa-hand-pointer" aria-hidden="true"></i> Aceptar</button></form></div>';
        } elseif ($esStaff && $puedeCerrar && $estatus_raw !== 'CERRADO') {
            $estadoCell .= '<div class="ticket-actions">'
                . '<a href="cerrar_ticket_detalle.php?id=' . (int) $t['id'] . '" class="f-btn f-btn--outline f-btn--xs">'
                . '<i class="fas fa-check" aria-hidden="true"></i> Cerrar</a></div>';
        }
        $cells[] = $estadoCell;

        // Fecha
        $cells[] = '<span class="ticket-date" data-fecha="' . date('Y-m-d', strtotime((string) $t['fechainicial'])) . '">'
            . date('d/m/Y', strtotime((string) $t['fechainicial']))
            . '<br><span class="f-muted">' . date('h:i A', strtotime((string) $t['fechainicial'])) . '</span></span>';

        $rows[] = [
            'id' => (int) $t['id'],
            'estado' => $clase,
            'cells' => $cells,
        ];
    }

    json_response([
        'draw' => $draw,
        'recordsTotal' => $recordsTotal,
        'recordsFiltered' => $recordsFiltered,
        'data' => $rows,
        'counts' => [
            'total' => (int) ($counts['total'] ?? 0),
            'abierto' => (int) ($counts['abierto'] ?? 0),
            'proceso' => (int) ($counts['proceso'] ?? 0),
            'urgente' => (int) ($counts['urgente'] ?? 0),
            'cerrado' => (int) ($counts['cerrado'] ?? 0),
        ],
    ]);
} catch (Throwable $exception) {
    app_log('Error en tickets_datatable', ['error' => $exception->getMessage()]);
    json_response(['error' => 'No se pudieron cargar los tickets.'], 500);
}
