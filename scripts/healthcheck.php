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

$root = dirname(__DIR__);
$errors = 0;
$warnings = 0;

$report = static function (string $status, string $message) use (&$errors, &$warnings): void {
    if ($status === 'error') {
        $errors++;
    } elseif ($status === 'warn') {
        $warnings++;
    }

    $stream = $status === 'error' ? STDERR : STDOUT;
    fwrite($stream, '[' . $status . '] ' . $message . PHP_EOL);
};

$requiredTables = [
    'solicitante', 'especialista', 'tipo', 'marca', 'solicitud',
    'asistencia_historico', 'auditoria_general', 'auditoria_solicitudes',
    'sistema_metadata', 'password_resets', 'schema_migrations',
    'security_throttle', 'solicitud_comentarios', 'solicitud_adjuntos',
    'notificaciones', 'area',
];

$requiredColumns = [
    'solicitante' => ['ci', 'nombre', 'password', 'estatus_cuenta', 'intentos_fallidos', 'forzar_cambio_clave'],
    'especialista' => ['id', 'ci', 'especialista', 'rol', 'password', 'estatus_cuenta', 'celular', 'foto', 'forzar_cambio_clave'],
    'solicitud' => ['id', 'ci', 'tsolicitud', 'marca_id', 'descripcion', 'estatus', 'especialista_id', 'prioridad', 'encuesta_nota'],
    'security_throttle' => ['bucket_key', 'scope', 'hits', 'window_start', 'updated_at'],
];

$protectedFiles = [
    '.htaccess',
    'config/.htaccess',
    'includes/.htaccess',
    'scripts/.htaccess',
    'database/.htaccess',
    'logs/.htaccess',
    'uploads/.htaccess',
    'backups/.htaccess',
];

$writableDirs = ['logs', 'uploads/reposos', 'uploads/adjuntos', 'backups'];

try {
    $db = (new Database())->getConnection();
    $report('ok', 'Conexión a MySQL: ' . DB_HOST . ':' . DB_PORT . '/' . DB_NAME);
    $report('ok', 'Zona horaria: ' . APP_TIMEZONE);

    // --- Tablas requeridas ---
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
        $report('error', 'Faltan tablas: ' . implode(', ', $missing));
        $report('error', 'Ejecute: php scripts/migrate.php');
    } else {
        $report('ok', 'Todas las tablas requeridas existen');
    }

    // --- Columnas requeridas ---
    if ($missing === []) {
        $missingColumns = [];
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = :schema AND table_name = :table AND column_name = :column'
        );

        foreach ($requiredColumns as $table => $columns) {
            foreach ($columns as $column) {
                $stmt->execute([':schema' => DB_NAME, ':table' => $table, ':column' => $column]);
                if (!(int) $stmt->fetchColumn()) {
                    $missingColumns[] = $table . '.' . $column;
                }
            }
        }

        if ($missingColumns !== []) {
            $report('warn', 'Columnas faltantes: ' . implode(', ', $missingColumns));
        } else {
            $report('ok', 'Columnas clave presentes');
        }
    }

    // --- Migraciones aplicadas ---
    $migrationDir = $root . '/database/migrations';
    $migrationFiles = array_map('basename', glob($migrationDir . '/*.sql') ?: []);
    sort($migrationFiles, SORT_STRING);

    try {
        $applied = $db->query('SELECT filename FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
        $pending = array_values(array_diff($migrationFiles, $applied));
        $orphaned = array_values(array_diff($applied, $migrationFiles));

        if ($pending !== []) {
            $report('warn', 'Migraciones pendientes: ' . implode(', ', $pending));
        } else {
            $report('ok', 'Migraciones al día (' . count($applied) . ' aplicadas)');
        }

        if ($orphaned !== []) {
            $report('info', 'Migraciones registradas sin archivo: ' . implode(', ', $orphaned));
        }
    } catch (Throwable $exception) {
        $report('warn', 'No se pudo leer schema_migrations: ' . $exception->getMessage());
    }

    // --- Directorios de escritura ---
    foreach ($writableDirs as $dir) {
        $path = $root . '/' . $dir;
        if (!is_dir($path)) {
            $report('warn', 'Directorio ausente: ' . $dir);
        } elseif (!is_writable($path)) {
            $report('warn', 'Sin permiso de escritura: ' . $dir);
        } else {
            $report('ok', 'Directorio escribible: ' . $dir);
        }
    }

    // --- Archivos de protección ---
    foreach ($protectedFiles as $relative) {
        $path = $root . '/' . $relative;
        if (!is_file($path)) {
            $report('warn', 'Falta archivo de protección: ' . $relative);
        }
    }

    // --- Reglas de seguridad en el .htaccess raíz ---
    $htaccess = @file_get_contents($root . '/.htaccess');
    if ($htaccess === false) {
        $report('warn', 'No se pudo leer el .htaccess raíz');
    } else {
        if (preg_match('/\.\(sql\|/', $htaccess) || str_contains($htaccess, 'sql|dump')) {
            $report('ok', '.htaccess deniega respaldos y documentación sensible');
        } else {
            $report('warn', '.htaccess no parece denegar *.sql/*.md/*.dump');
        }

        if (str_contains($htaccess, 'Content-Security-Policy')) {
            $report('ok', 'Content-Security-Policy configurada');
        } else {
            $report('warn', 'Content-Security-Policy no configurada');
        }
    }

    // --- Triggers de base de datos (informativo) ---
    try {
        $triggers = $db->query('SHOW TRIGGERS')->fetchAll(PDO::FETCH_ASSOC);
        $report('info', 'Triggers de BD instalados: ' . count($triggers) . ' (la app audita desde PHP)');
    } catch (Throwable $exception) {
        $report('info', 'No se pudieron consultar los triggers: ' . $exception->getMessage());
    }

    // --- mysqldump para respaldos ---
    $dumpCandidates = PHP_OS_FAMILY === 'Windows'
        ? ['C:\\xampp\\mysql\\bin\\mysqldump.exe']
        : ['/usr/bin/mysqldump', '/usr/local/bin/mysqldump'];
    $dumpFound = false;
    foreach ($dumpCandidates as $candidate) {
        if (is_file($candidate)) {
            $dumpFound = true;
            break;
        }
    }
    if ($dumpFound) {
        $report('ok', 'mysqldump disponible para scripts/backup.php');
    } else {
        $report('warn', 'mysqldump no encontrado; defina FONDAS_MYSQLDUMP para respaldos');
    }

    // --- Datos mínimos ---
    $staff = (int) $db->query('SELECT COUNT(*) FROM especialista')->fetchColumn();
    $requesters = (int) $db->query('SELECT COUNT(*) FROM solicitante')->fetchColumn();
    $report('info', 'Especialistas: ' . $staff);
    $report('info', 'Solicitantes: ' . $requesters);

    $row = $db->query('SELECT password FROM especialista WHERE password IS NOT NULL LIMIT 1')->fetch();
    if ($row && password_verify('Fondas2026*', (string) $row['password'])) {
        $report('warn', 'Se detectó la contraseña semilla Fondas2026*; cámbiela antes de producción');
    } else {
        $report('ok', 'No se detectó la contraseña semilla');
    }

    fwrite(STDOUT, PHP_EOL . 'Diagnóstico completado: ' . $errors . ' error(es), ' . $warnings . ' advertencia(s).' . PHP_EOL);
    exit($errors > 0 ? 1 : 0);
} catch (Throwable $exception) {
    fwrite(STDERR, '[error] ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
