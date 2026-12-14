<?php
/**
 * Exporta únicamente la estructura (DDL: tablas, vistas, rutinas y triggers)
 * de la base de datos a database/schema.sql para versionarla en Git sin datos.
 * Uso: php scripts/export_schema.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!preg_match('/^[A-Za-z0-9_]+$/', DB_NAME)) {
    fwrite(STDERR, 'Nombre de base de datos inválido.' . PHP_EOL);
    exit(1);
}

$root = dirname(__DIR__);
$targetFile = $root . '/database/schema.sql';

$dumpBin = (string) getenv('FONDAS_MYSQLDUMP');
$candidates = PHP_OS_FAMILY === 'Windows'
    ? [
        'C:\\xampp\\mysql\\bin\\mysqldump.exe',
        'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe',
        'C:\\Program Files\\MariaDB 10.4\\bin\\mysqldump.exe',
    ]
    : ['/usr/bin/mysqldump', '/usr/local/bin/mysqldump', '/opt/homebrew/bin/mysqldump'];

if ($dumpBin === '' || !is_file($dumpBin)) {
    $dumpBin = '';
    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            $dumpBin = $candidate;
            break;
        }
    }
}

if ($dumpBin === '') {
    $probe = PHP_OS_FAMILY === 'Windows' ? 'where mysqldump 2>NUL' : 'command -v mysqldump 2>/dev/null';
    $found = trim((string) @shell_exec($probe));
    if ($found !== '') {
        $dumpBin = PHP_OS_FAMILY === 'Windows' ? (string) strtok($found, "\r\n") : $found;
    }
}

if ($dumpBin === '' || !is_file($dumpBin)) {
    fwrite(STDERR, 'No se encontró mysqldump. Defina FONDAS_MYSQLDUMP con la ruta completa.' . PHP_EOL);
    exit(1);
}

$command = implode(' ', [
    escapeshellarg($dumpBin),
    '--host=' . escapeshellarg(DB_HOST),
    '--port=' . (int) DB_PORT,
    '--user=' . escapeshellarg(DB_USER),
    '--default-character-set=utf8mb4',
    '--no-data',
    '--routines',
    '--triggers',
    '--events',
    '--single-transaction',
    '--no-tablespaces',
    '--skip-dump-date',
    escapeshellarg(DB_NAME),
]);

$env = getenv();
if (!is_array($env)) {
    $env = [];
}
$env['MYSQL_PWD'] = DB_PASS;

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];

$process = @proc_open($command, $descriptors, $pipes, $root, $env);
if (!is_resource($process)) {
    fwrite(STDERR, 'No se pudo iniciar mysqldump.' . PHP_EOL);
    exit(1);
}

fclose($pipes[0]);
$stdout = (string) stream_get_contents($pipes[1]);
$stderr = trim((string) stream_get_contents($pipes[2]));
fclose($pipes[1]);
fclose($pipes[2]);
$exitCode = proc_close($process);

if ($exitCode !== 0 || strlen(trim($stdout)) < 50) {
    fwrite(STDERR, 'La exportación de estructura falló (código ' . $exitCode . ').' . PHP_EOL);
    if ($stderr !== '') {
        fwrite(STDERR, $stderr . PHP_EOL);
    }
    exit(1);
}

// Normaliza salidas variables (AUTO_INCREMENT, fechas de volcado y saltos CRLF)
// para evitar commits falsos cuando no cambió la estructura real.
$normalized = str_replace(["\r\n", "\r"], "\n", $stdout);
$normalized = (string) preg_replace('/\s+AUTO_INCREMENT=\d+/i', '', $normalized);
$normalized = (string) preg_replace('/^-- Dump completed on .*$\n?/m', '', $normalized);
$normalized = rtrim($normalized) . "\n";

$existing = is_file($targetFile) ? str_replace(["\r\n", "\r"], "\n", (string) file_get_contents($targetFile)) : null;

if ($existing === $normalized) {
    fwrite(STDOUT, '[ok] Estructura sin cambios: database/schema.sql' . PHP_EOL);
    exit(0);
}

if (file_put_contents($targetFile, $normalized) === false) {
    fwrite(STDERR, 'No se pudo escribir database/schema.sql.' . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, '[ok] Estructura actualizada en database/schema.sql (' . strlen($normalized) . ' bytes)' . PHP_EOL);
exit(0);
