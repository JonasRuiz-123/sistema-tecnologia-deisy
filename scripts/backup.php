<?php
/**
 * Respaldo de la base de datos con mysqldump y retención local.
 * Uso: php scripts/backup.php [--keep=14]
 *
 * Los archivos se guardan en backups/ (denegado por .htaccess) y se
 * conservan solo los más recientes. La contraseña se pasa por la
 * variable de entorno MYSQL_PWD para no exponerla en la línea de comandos.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$keep = 14;
foreach ($argv as $arg) {
    if (preg_match('/^--keep=(\d+)$/', (string) $arg, $match)) {
        $keep = max(1, (int) $match[1]);
    }
}

if (!preg_match('/^[A-Za-z0-9_]+$/', DB_NAME)) {
    fwrite(STDERR, 'Nombre de base de datos inválido.' . PHP_EOL);
    exit(1);
}

$root = dirname(__DIR__);
$backupDir = $root . '/backups';

if (!is_dir($backupDir) && !mkdir($backupDir, 0775, true) && !is_dir($backupDir)) {
    fwrite(STDERR, 'No se pudo crear el directorio de respaldos: ' . $backupDir . PHP_EOL);
    exit(1);
}

// Protección del directorio incluso si el .htaccess no está versionado.
$guard = $backupDir . '/.htaccess';
if (!is_file($guard)) {
    @file_put_contents($guard, "Require all denied\n");
}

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

$file = $backupDir . '/fondas_' . date('Ymd_His') . '.sql';

$command = implode(' ', [
    escapeshellarg($dumpBin),
    '--host=' . escapeshellarg(DB_HOST),
    '--port=' . (int) DB_PORT,
    '--user=' . escapeshellarg(DB_USER),
    '--default-character-set=utf8mb4',
    '--single-transaction',
    '--quick',
    '--routines',
    '--events',
    '--no-tablespaces',
    escapeshellarg(DB_NAME),
]);

$env = getenv();
if (!is_array($env)) {
    $env = [];
}
$env['MYSQL_PWD'] = DB_PASS;

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['file', $file, 'w'],
    2 => ['pipe', 'w'],
];

$process = @proc_open($command, $descriptors, $pipes, $root, $env);
if (!is_resource($process)) {
    fwrite(STDERR, 'No se pudo iniciar mysqldump.' . PHP_EOL);
    exit(1);
}

fclose($pipes[0]);
$stderr = trim((string) stream_get_contents($pipes[2]));
fclose($pipes[2]);
$exitCode = proc_close($process);

clearstatcache(true, $file);
$size = is_file($file) ? (int) filesize($file) : 0;

if ($exitCode !== 0 || $size < 100) {
    @unlink($file);
    fwrite(STDERR, 'El respaldo falló (código ' . $exitCode . ').' . PHP_EOL);
    if ($stderr !== '') {
        fwrite(STDERR, $stderr . PHP_EOL);
    }
    exit(1);
}

$files = glob($backupDir . '/fondas_*.sql') ?: [];
usort($files, static fn (string $a, string $b): int => (int) filemtime($b) <=> (int) filemtime($a));
$removed = 0;
foreach (array_slice($files, $keep) as $old) {
    if (@unlink($old)) {
        $removed++;
    }
}

fwrite(STDOUT, '[ok] Respaldo creado: ' . basename($file) . ' (' . number_format($size / 1024, 1) . ' KB)' . PHP_EOL);
fwrite(STDOUT, '[info] Respaldos conservados: ' . min(count($files), $keep) . ' / retención ' . $keep . PHP_EOL);
if ($removed > 0) {
    fwrite(STDOUT, '[info] Respaldos antiguos eliminados: ' . $removed . PHP_EOL);
}
