<?php
/**
 * FONDAS - Exportación CSV de tickets respetando rol y filtros.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

require_login();

$db = (new Database())->getConnection();
$user = current_user();
$esSolicitante = is_solicitante();

$estado = (string) ($_GET['estado'] ?? 'todos');
$desde = (string) ($_GET['desde'] ?? '');
$hasta = (string) ($_GET['hasta'] ?? '');

$sql = "SELECT s.id, s.area_problema, s.descripcion, s.solucion, s.estatus, s.prioridad,
               s.fechainicial, s.fechafinal,
               t.tipo AS tipo_equipo, m.marca AS marca_equipo,
               e.especialista AS tecnico,
               sol.nombre AS nombre_persona, sol.ubicacion AS departamento_origen
        FROM solicitud s
        LEFT JOIN tipo t ON s.tsolicitud = t.id
        LEFT JOIN marca m ON s.marca_id = m.id
        LEFT JOIN especialista e ON s.especialista_id = e.id
        LEFT JOIN solicitante sol ON s.ci = sol.ci";

$where = [];
$params = [];

if ($esSolicitante) {
    $where[] = 's.ci = :ci';
    $params[':ci'] = (string) $user['ci'];
}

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
    case 'cancelado':
        $where[] = "s.estatus = 'CANCELADO'";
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

if ($where !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY s.fechainicial DESC';

$stmt = $db->prepare($sql);
$stmt->execute($params);

$filename = 'tickets_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: private, max-age=0, no-store');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
if ($out === false) {
    exit;
}

// BOM para que Excel respete los acentos.
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'ID', 'Área', 'Descripción', 'Solución', 'Estatus', 'Prioridad',
    'Fecha inicio', 'Fecha cierre', 'Tipo de equipo', 'Marca',
    'Técnico', 'Solicitante', 'Ubicación',
]);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, [
        $row['id'],
        $row['area_problema'],
        $row['descripcion'],
        $row['solucion'] ?? '',
        $row['estatus'],
        $row['prioridad'] ?? 'Media',
        $row['fechainicial'],
        $row['fechafinal'] ?? '',
        $row['tipo_equipo'] ?? '',
        $row['marca_equipo'] ?? '',
        $row['tecnico'] ?? '',
        $row['nombre_persona'] ?? '',
        $row['departamento_origen'] ?? '',
    ]);
}

fclose($out);
exit;
