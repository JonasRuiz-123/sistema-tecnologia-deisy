<?php
/**
 * Diagnóstico de instalación.
 * Uso: php scripts/healthcheck.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$requiredTables = [
    'solicitante', 'especialista', 'tipo', 'marca', 'solicitud',
    'asistencia_historico', 'auditoria_general', 'auditoria_solicitudes',
    'sistema_metadata', 'password_resets', 'schema_migrations',
];

try {
    $db = (new Database())->getConnection();
    fwrite(STDOUT, "[ok] Conexión a MySQL: " . DB_HOST . ':' . DB_PORT . '/' . DB_NAME . PHP_EOL);
    fwrite(STDOUT, "[ok] Zona horaria: " . APP_TIMEZONE . PHP_EOL);

    $missing = [];
    foreach ($requiredTables as $table) {
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = :schema AND table_name = :table'
        );
        $stmt->execute([':schema' => DB_NAME, ':table' => $table]);

        if (!(int) $stmt->fetchColumn()) {
            $missing[] = $table;
        }
    }

    if ($missing !== []) {
        fwrite(STDERR, '[error] Faltan tablas: ' . implode(', ', $missing) . PHP_EOL);
        fwrite(STDERR, 'Ejecute: php scripts/migrate.php' . PHP_EOL);
        exit(1);
    }
    fwrite(STDOUT, '[ok] Todas las tablas requeridas existen' . PHP_EOL);

    $staff = (int) $db->query('SELECT COUNT(*) FROM especialista')->fetchColumn();
    $requesters = (int) $db->query('SELECT COUNT(*) FROM solicitante')->fetchColumn();
    fwrite(STDOUT, "[info] Especialistas: {$staff}" . PHP_EOL);
    fwrite(STDOUT, "[info] Solicitantes: {$requesters}" . PHP_EOL);

    $row = $db->query('SELECT password FROM especialista WHERE password IS NOT NULL LIMIT 1')->fetch();
    if ($row && password_verify('Fondas2026*', (string) $row['password'])) {
        fwrite(STDOUT, '[ok] Hash de contraseña semilla verificado' . PHP_EOL);
    } else {
        fwrite(STDOUT, '[info] No se verificó el hash semilla. Ejecute: php scripts/seed.php' . PHP_EOL);
    }

    fwrite(STDOUT, PHP_EOL . 'Diagnóstico completado.' . PHP_EOL);
} catch (Throwable $exception) {
    fwrite(STDERR, '[error] ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
