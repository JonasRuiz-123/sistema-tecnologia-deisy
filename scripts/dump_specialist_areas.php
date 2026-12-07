<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/database.php';
$db = (new Database())->getConnection();
if (!$db) { echo "NO_CONN\n"; exit(1); }
$rows = $db->query('SELECT id, especialista, area_especifica, rol, disponibilidad FROM especialista ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo implode(' | ', [$r['id'], $r['especialista'], $r['area_especifica'], $r['rol'], $r['disponibilidad']]) . PHP_EOL;
}
