<?php
/**
 * Rotación y limpieza de logs.
 * Uso: php scripts/rotate_logs.php [--keep-days=30]
 *
 * - Rota app.log si supera 5 MB.
 * - Elimina los logs rotados (app-*.log) más antiguos que la retención.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';

$keepDays = 30;
foreach ($argv as $arg) {
    if (preg_match('/^--keep-days=(\d+)$/', (string) $arg, $match)) {
        $keepDays = max(1, (int) $match[1]);
    }
}

$logDir = dirname(__DIR__) . '/logs';
if (!is_dir($logDir)) {
    fwrite(STDOUT, 'No existe el directorio de logs.' . PHP_EOL);
    exit(0);
}

$maxBytes = 5 * 1024 * 1024;
$appLog = $logDir . '/app.log';
$rotated = 0;

clearstatcache(true, $appLog);
if (is_file($appLog) && filesize($appLog) >= $maxBytes) {
    $destino = $logDir . '/app-' . date('Ymd-His') . '.log';
    if (@rename($appLog, $destino)) {
        $rotated = 1;
        fwrite(STDOUT, '[ok] app.log rotado a ' . basename($destino) . PHP_EOL);
    } else {
        fwrite(STDERR, '[error] No se pudo rotar app.log' . PHP_EOL);
    }
}

$limit = time() - ($keepDays * 86400);
$removed = 0;

foreach (glob($logDir . '/app-*.log') ?: [] as $file) {
    if (@filemtime($file) < $limit && @unlink($file)) {
        $removed++;
    }
}

fwrite(STDOUT, '[info] Logs rotados: ' . $rotated . ' · eliminados por antigüedad: ' . $removed . ' (retención ' . $keepDays . ' días)' . PHP_EOL);
