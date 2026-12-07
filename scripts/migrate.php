<?php
/**
 * Ejecutor de migraciones.
 * Uso: php scripts/migrate.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!preg_match('/^[A-Za-z0-9_]+$/', DB_NAME)) {
    fwrite(STDERR, "Nombre de base de datos inválido: " . DB_NAME . PHP_EOL);
    exit(1);
}

try {
    $serverDsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', DB_HOST, DB_PORT);
    $server = new PDO($serverDsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $server->exec(sprintf(
        'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        DB_NAME
    ));

    $db = (new Database())->getConnection();
    $db->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            filename VARCHAR(255) NOT NULL,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (filename)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $directory = dirname(__DIR__) . '/database/migrations';
    $files = glob($directory . '/*.sql') ?: [];
    sort($files, SORT_STRING);

    if ($files === []) {
        fwrite(STDOUT, "No hay migraciones pendientes." . PHP_EOL);
        exit(0);
    }

    $check = $db->prepare('SELECT 1 FROM schema_migrations WHERE filename = :filename');
    $record = $db->prepare('INSERT INTO schema_migrations (filename) VALUES (:filename)');

    foreach ($files as $file) {
        $filename = basename($file);
        $check->execute([':filename' => $filename]);

        if ($check->fetchColumn()) {
            fwrite(STDOUT, "[skip] {$filename}" . PHP_EOL);
            continue;
        }

        $sql = file_get_contents($file);
        if ($sql === false || trim($sql) === '') {
            fwrite(STDERR, "[error] No se pudo leer {$filename}" . PHP_EOL);
            exit(1);
        }

        $statements = array_filter(
            array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: []),
            static fn (string $statement): bool => $statement !== ''
        );

        try {
            foreach ($statements as $statement) {
                $db->exec($statement);
            }
            $record->execute([':filename' => $filename]);
            fwrite(STDOUT, "[ok]   {$filename}" . PHP_EOL);
        } catch (Throwable $exception) {
            fwrite(STDERR, "[error] {$filename}: " . $exception->getMessage() . PHP_EOL);
            exit(1);
        }
    }

    fwrite(STDOUT, "Migraciones completadas." . PHP_EOL);
} catch (Throwable $exception) {
    fwrite(STDERR, 'Error: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
