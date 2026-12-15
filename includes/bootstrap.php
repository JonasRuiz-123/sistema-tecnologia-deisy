<?php
/**
 * Arranque comun: sesion segura, errores, helpers de autenticacion,
 * CSRF, respuestas JSON y auditoria.
 */

require_once __DIR__ . '/../config/config.php';

if (!defined('LOG_DIR')) {
    define('LOG_DIR', dirname(__DIR__) . '/logs');
}

if (!is_dir(LOG_DIR)) {
    @mkdir(LOG_DIR, 0775, true);
}

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('display_startup_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', LOG_DIR . '/app.log');

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443);

    session_name(SESSION_NAME);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME);

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

if (!function_exists('app_log')) {
    function app_log(string $message, array $context = []): void
    {
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;
        if ($context !== []) {
            $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $logFile = LOG_DIR . '/app.log';

        // Rotación simple: evita que el log crezca sin límite.
        clearstatcache(true, $logFile);
        if (is_file($logFile) && filesize($logFile) > 5 * 1024 * 1024) {
            @rename($logFile, LOG_DIR . '/app-' . date('Ymd-His') . '.log');
        }

        @file_put_contents($logFile, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('redirect')) {
    function redirect(string $url): never
    {
        $url = str_replace(["\r", "\n"], '', $url);
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('app_base_path')) {
    /**
     * Ruta base de la aplicación (sin barra final).
     * Permite que los enlaces y redirecciones funcionen desde la raíz o
     * desde subcarpetas como views/, ajax/ o scripts/.
     */
    function app_base_path(): string
    {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = rtrim(dirname($script), '/');

        if (in_array(basename($dir), ['views', 'ajax', 'scripts'], true)) {
            $dir = rtrim(dirname($dir), '/');
        }

        return $dir === '/' ? '' : $dir;
    }
}

if (!function_exists('app_url')) {
    function app_url(string $path = ''): string
    {
        $base = app_base_path();
        $path = ltrim($path, '/');

        return $path === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $path;
    }
}

if (!function_exists('abort')) {
    function abort(int $code, string $message = 'Acceso no permitido.'): never
    {
        if (in_array($code, [401, 403, 419], true)) {
            app_log('Acceso denegado', [
                'code' => $code,
                'uri' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
                'ip' => client_ip(),
                'user' => (string) ($_SESSION['ci'] ?? 'invitado'),
            ]);
        }

        http_response_code($code);
        header('Content-Type: text/html; charset=UTF-8');
        $safe = e($message);
        echo "<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'><title>Error {$code}</title></head>"
            . "<body style='font-family:Segoe UI,sans-serif;background:#f4f7f6;display:flex;align-items:center;"
            . "justify-content:center;height:100vh;margin:0'><div style='background:#fff;padding:36px;border-radius:12px;"
            . "box-shadow:0 10px 30px rgba(0,0,0,.08);max-width:520px;text-align:center'>"
            . "<h1 style='color:#b71c1c;margin-top:0'>{$code}</h1><p>{$safe}</p>"
            . "<a href='javascript:history.back()' style='color:#2e7d32;font-weight:bold'>Volver</a></div></body></html>";
        exit;
    }
}

if (!function_exists('flash')) {
    function flash(string $type, string $message): void
    {
        if (!isset($_SESSION['_flashes']) || !is_array($_SESSION['_flashes'])) {
            $_SESSION['_flashes'] = [];
        }
        $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('flashes')) {
    function flashes(): array
    {
        $items = $_SESSION['_flashes'] ?? [];
        unset($_SESSION['_flashes']);
        return is_array($items) ? $items : [];
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (PHP_SAPI === 'cli') {
            return '';
        }
        if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf(bool $strict = true): bool
    {
        $sent = $_POST['_csrf'] ?? '';
        $expected = $_SESSION['_csrf'] ?? '';

        $valid = is_string($sent)
            && is_string($expected)
            && $expected !== ''
            && hash_equals($expected, $sent);

        if (!$valid && $strict) {
            app_log('CSRF inválido', [
                'uri' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
                'ip' => client_ip(),
                'user' => (string) ($_SESSION['ci'] ?? 'invitado'),
            ]);
            abort(419, 'La sesión expiró o el formulario no es válido. Recargue la página e intente de nuevo.');
        }

        return $valid;
    }
}

if (!function_exists('current_user')) {
    function current_user(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        return [
            'id' => $_SESSION['user_id'],
            'ci' => $_SESSION['ci'] ?? null,
            'nombre' => $_SESSION['nombre'] ?? '',
            'rol' => $_SESSION['rol'] ?? '',
            'user_type' => $_SESSION['user_type'] ?? '',
        ];
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return current_user() !== null;
    }
}

if (!function_exists('is_staff')) {
    function is_staff(): bool
    {
        $user = current_user();
        return $user !== null && $user['user_type'] === 'especialista';
    }
}

if (!function_exists('es_rol_jefatura')) {
    /**
     * Gerente y Coordinador comparten exactamente los mismos permisos.
     */
    function es_rol_jefatura(?string $rol): bool
    {
        return in_array($rol, ['Gerente', 'Coordinador'], true);
    }
}

if (!function_exists('is_jefatura')) {
    function is_jefatura(): bool
    {
        $user = current_user();
        return is_staff() && es_rol_jefatura($user['rol'] ?? '');
    }
}

if (!function_exists('is_tecnico')) {
    function is_tecnico(): bool
    {
        $user = current_user();
        return is_staff() && ($user['rol'] ?? '') === 'Tecnico';
    }
}

if (!function_exists('is_solicitante')) {
    function is_solicitante(): bool
    {
        $user = current_user();
        return $user !== null && $user['user_type'] === 'solicitante';
    }
}

if (!function_exists('home_url')) {
    function home_url(): string
    {
        return is_staff()
            ? app_url('views/home_especialista.php')
            : app_url('index_solicitante.php');
    }
}

if (!function_exists('require_login')) {
    function require_login(?string $loginUrl = null): void
    {
        if (!is_logged_in()) {
            flash('warning', 'Debe iniciar sesión para continuar.');
            redirect($loginUrl ?? app_url('login.php'));
        }

        // Cierre por inactividad: evita que una sesión abandonada quede abierta.
        $lastActivity = (int) ($_SESSION['_last_activity'] ?? 0);
        if ($lastActivity > 0 && (time() - $lastActivity) > SESSION_LIFETIME) {
            session_logout();
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            flash('warning', 'Su sesión expiró por inactividad. Vuelva a iniciar sesión.');
            redirect($loginUrl ?? app_url('login.php'));
        }

        $_SESSION['_last_activity'] = time();

        // Contraseña temporal pendiente: obliga a cambiarla antes de continuar.
        if (!empty($_SESSION['must_change_password'])) {
            $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
            $exempt = [
                'mi_cuenta.php', 'procesar_mi_cuenta.php', 'logout.php',
                'login.php', 'validar_login.php',
                'gestion_clave.php', 'nueva_clave.php', 'guardar_clave.php',
                'registro_usuario.php',
            ];

            if (!in_array($script, $exempt, true)) {
                flash('warning', 'Debe cambiar su contraseña temporal antes de continuar.');
                redirect(app_url('mi_cuenta.php'));
            }
        }
    }
}

if (!function_exists('require_guest')) {
    function require_guest(string $homeUrl): void
    {
        if (is_logged_in()) {
            redirect($homeUrl);
        }
    }
}

if (!function_exists('require_role')) {
    function require_role(array $roles, ?string $loginUrl = null): void
    {
        require_login($loginUrl);

        $user = current_user();
        $role = $user['rol'] ?? '';
        $type = $user['user_type'] ?? '';

        if (in_array($role, $roles, true) || in_array($type, $roles, true)) {
            return;
        }

        abort(403, 'No tiene permisos para acceder a este módulo.');
    }
}

if (!function_exists('client_ip')) {
    function client_ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? 'Desconocida';
    }
}

if (!function_exists('normalize_ci')) {
    function normalize_ci(mixed $value): string
    {
        return preg_replace('/\D+/', '', (string) $value) ?? '';
    }
}

if (!function_exists('post_value')) {
    function post_value(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }
}

if (!function_exists('password_policy_error')) {
    /**
     * Política central de contraseñas. Devuelve el primer error encontrado
     * o null si la contraseña cumple los requisitos.
     *
     * Requisitos: 10 caracteres mínimo, máximo 72 bytes (límite bcrypt),
     * al menos una mayúscula, una minúscula y un número. Se rechazan
     * contraseñas demasiado comunes.
     */
    function password_policy_error(string $password): ?string
    {
        if (mb_strlen($password, 'UTF-8') < 10) {
            return 'La contraseña debe tener al menos 10 caracteres.';
        }

        if (strlen($password) > 72) {
            return 'La contraseña no puede superar los 72 caracteres.';
        }

        if (!preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/\d/', $password)) {
            return 'La contraseña debe incluir al menos una mayúscula, una minúscula y un número.';
        }

        $normalized = mb_strtolower($password, 'UTF-8');
        $common = [
            '1234567890', '12345678910', 'password', 'password1', 'password123',
            'contrasena', 'contraseña', 'qwertyuiop', 'qwerty1234', 'admin12345',
            'administrador', 'iloveyou', 'bienvenido', 'abc123456', 'abc1234567',
            'clave12345', 'clave123456', 'fondas2026', 'fondas2027', 'fondas1234',
            'sistema2026',
        ];

        if (in_array($normalized, $common, true)) {
            return 'La contraseña es demasiado común. Elija una más segura.';
        }

        return null;
    }
}

if (!function_exists('valid_password')) {
    function valid_password(string $password): bool
    {
        return password_policy_error($password) === null;
    }
}

if (!function_exists('temporary_password')) {
    /**
     * Genera una contraseña temporal que cumple la política vigente.
     */
    function temporary_password(int $length = 14): string
    {
        $sets = [
            'ABCDEFGHJKLMNPQRSTUVWXYZ',
            'abcdefghijkmnopqrstuvwxyz',
            '23456789',
            '!@#$%&*?',
        ];
        $all = implode('', $sets);
        $chars = [];

        foreach ($sets as $set) {
            $chars[] = $set[random_int(0, strlen($set) - 1)];
        }

        $length = max($length, count($chars));
        while (count($chars) < $length) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}

if (!function_exists('session_login')) {
    function session_login(array $user): void
    {
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['ci'] = $user['ci'];
        $_SESSION['nombre'] = $user['nombre'];
        $_SESSION['rol'] = $user['rol'];
        $_SESSION['user_type'] = $user['user_type'];
        $_SESSION['_created_at'] = time();
        $_SESSION['_last_activity'] = time();
        $_SESSION['must_change_password'] = !empty($user['must_change']) ? 1 : 0;
        unset($_SESSION['temp_ci'], $_SESSION['temp_user_type']);
    }
}

if (!function_exists('session_logout')) {
    function session_logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }

        session_destroy();
    }
}

if (!function_exists('audit_log')) {
    function audit_log(PDO $db, string $tipo, string $descripcion, ?string $usuario = null, ?string $ip = null): void
    {
        try {
            $user = current_user();
            $usuario = $usuario ?? ($user['nombre'] ?? 'Sistema');
            $ip = $ip ?? client_ip();

            $stmt = $db->prepare(
                'INSERT INTO auditoria_general (tipo_movimiento, descripcion, usuario, direccion_ip)
                 VALUES (:tipo, :descripcion, :usuario, :ip)'
            );
            $stmt->execute([
                ':tipo' => $tipo,
                ':descripcion' => $descripcion,
                ':usuario' => $usuario,
                ':ip' => $ip,
            ]);
        } catch (Throwable $exception) {
            app_log('No se pudo registrar auditoría', [
                'tipo' => $tipo,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}

if (!function_exists('audit_ticket')) {
    /**
     * Registra trazabilidad de cambios de estado de un ticket en auditoria_solicitudes.
     */
    function audit_ticket(
        PDO $db,
        int $ticketId,
        ?string $estatusAnterior,
        string $estatusNuevo,
        ?array $actor = null
    ): void {
        try {
            $user = $actor ?? current_user() ?? [];
            $nombre = (string) ($user['nombre'] ?? 'Sistema');
            $ci = (string) ($user['ci'] ?? 'N/A');
            $rol = (string) ($user['rol'] ?? 'Sistema');
            $ip = client_ip();
            $ua = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Navegador'), 0, 500);

            $stmt = $db->prepare(
                'INSERT INTO auditoria_solicitudes
                    (id_solicitud, estatus_anterior, estatus_nuevo, usuario_que_cambio,
                     cedula_usuario, rol_usuario, direccion_ip, user_agent)
                 VALUES
                    (:id_solicitud, :estatus_anterior, :estatus_nuevo, :usuario,
                     :cedula, :rol, :ip, :ua)'
            );
            $stmt->execute([
                ':id_solicitud' => $ticketId,
                ':estatus_anterior' => $estatusAnterior ?? 'N/A',
                ':estatus_nuevo' => $estatusNuevo,
                ':usuario' => $nombre,
                ':cedula' => $ci !== '' ? $ci : 'N/A',
                ':rol' => $rol !== '' ? $rol : 'Sistema',
                ':ip' => $ip,
                ':ua' => $ua,
            ]);
        } catch (Throwable $exception) {
            app_log('No se pudo registrar auditoría de ticket', [
                'ticket_id' => $ticketId,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}

if (!function_exists('json_response')) {
    function json_response(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('area_specialty_map')) {
    /**
     * Áreas disponibles y su especialidad. Usa el catálogo de la tabla
     * `area` cuando está disponible y cae al mapa fijo si no existe.
     */
    function area_specialty_map(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $cache = [
            'Soporte' => 'Soporte Técnico',
            'Soporte Técnico' => 'Soporte Técnico',
            'Infraestructura' => 'Infraestructura',
            'Desarrollo' => 'Desarrollo',
            'Impresoras y Toner' => 'Impresoras y Toner',
            'SIGA' => 'Analista Funcional',
        ];

        try {
            if (!class_exists('Database')) {
                require_once __DIR__ . '/../config/database.php';
            }

            $db = (new Database())->getConnection();
            $rows = $db->query('SELECT nombre, especialidad FROM area WHERE activa = 1 ORDER BY nombre ASC')
                ->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $nombre = trim((string) ($row['nombre'] ?? ''));
                $especialidad = trim((string) ($row['especialidad'] ?? ''));
                if ($nombre !== '' && $especialidad !== '') {
                    $cache[$nombre] = $especialidad;
                }
            }
        } catch (Throwable $exception) {
            // Sin catálogo en BD: se mantiene el mapa fijo.
        }

        return $cache;
    }
}

if (!function_exists('normalize_status')) {
    function normalize_status(?string $status): string
    {
        $status = strtoupper(trim((string) $status));
        $status = str_replace('_', ' ', $status);

        $map = [
            'ABIERTO' => 'ABIERTO',
            'EN PROCESO' => 'EN PROCESO',
            'CERRADO' => 'CERRADO',
            'CANCELADO' => 'CANCELADO',
            'URGENTE' => 'URGENTE',
        ];

        return $map[$status] ?? $status;
    }
}

if (!function_exists('status_label')) {
    function status_label(?string $status, ?string $fechaInicial = null): string
    {
        $normalized = normalize_status($status);
        if ($normalized === 'ABIERTO' && $fechaInicial !== null) {
            $start = strtotime($fechaInicial);
            if ($start !== false && (time() - $start) >= 3600) {
                $hours = (int) floor((time() - $start) / 3600);
                return 'URGENTE (' . $hours . 'H)';
            }
        }
        return $normalized;
    }
}

if (!function_exists('status_class')) {
    function status_class(?string $status, ?string $fechaInicial = null): string
    {
        $label = status_label($status, $fechaInicial);
        if (str_starts_with($label, 'URGENTE')) {
            return 'urgente';
        }
        return match (normalize_status($status)) {
            'ABIERTO' => 'abierto',
            'EN PROCESO' => 'proceso',
            'CERRADO' => 'cerrado',
            'CANCELADO' => 'cancelado',
            default => 'abierto',
        };
    }
}

if (!function_exists('password_reset_token')) {
    function password_reset_token(): string
    {
        return bin2hex(random_bytes(32));
    }
}

if (!function_exists('password_reset_hash')) {
    function password_reset_hash(string $token): string
    {
        return hash('sha256', $token);
    }
}

if (!function_exists('throttle_hit')) {
    /**
     * Límite de intentos persistente por IP + identificador (cédula).
     *
     * Complementa a rate_limit_hit (que vive en la sesión) para frenar
     * fuerza bruta desde sesiones nuevas o cookies limpiadas.
     * Devuelve false cuando se excede el límite. Si la tabla no existe
     * (instalación antigua sin migrar), opera en modo fail-open.
     */
    function throttle_hit(PDO $db, string $scope, string $identifier = '', int $max = 5, int $seconds = 300): bool
    {
        try {
            $scope = mb_substr($scope, 0, 40);
            $identifier = mb_substr($identifier, 0, 190);
            $ip = mb_substr(client_ip(), 0, 45);
            $bucketKey = hash('sha256', $scope . '|' . $ip . '|' . $identifier);
            $now = date('Y-m-d H:i:s');
            $windowLimit = date('Y-m-d H:i:s', time() - max(1, $seconds));

            // Limpieza ligera y probabilística de cubetas antiguas.
            if (random_int(1, 100) === 1) {
                $cleanup = $db->prepare('DELETE FROM security_throttle WHERE updated_at < :limit');
                $cleanup->execute([':limit' => date('Y-m-d H:i:s', time() - 86400)]);
            }

            $upsert = $db->prepare(
                'INSERT INTO security_throttle
                    (bucket_key, scope, ip, identifier, hits, window_start, updated_at)
                 VALUES (:bucket_key, :scope, :ip, :identifier, 1, :now_a, :now_b)
                 ON DUPLICATE KEY UPDATE
                    hits = IF(window_start < :limit_a, 1, hits + 1),
                    window_start = IF(window_start < :limit_b, :now_c, window_start),
                    updated_at = :now_d'
            );
            $upsert->execute([
                ':bucket_key' => $bucketKey,
                ':scope' => $scope,
                ':ip' => $ip,
                ':identifier' => $identifier,
                ':now_a' => $now,
                ':now_b' => $now,
                ':limit_a' => $windowLimit,
                ':limit_b' => $windowLimit,
                ':now_c' => $now,
                ':now_d' => $now,
            ]);

            $stmt = $db->prepare('SELECT hits FROM security_throttle WHERE bucket_key = :bucket_key LIMIT 1');
            $stmt->execute([':bucket_key' => $bucketKey]);

            return (int) $stmt->fetchColumn() <= $max;
        } catch (Throwable $exception) {
            app_log('Límite de intentos no disponible', [
                'scope' => $scope,
                'error' => $exception->getMessage(),
            ]);
            return true;
        }
    }
}

if (!function_exists('throttle_reset')) {
    /**
     * Reinicia la cubeta de throttle de un alcance/identificador tras un
     * acceso correcto. No borra el límite global por IP.
     */
    function throttle_reset(PDO $db, string $scope, string $identifier = ''): void
    {
        try {
            $bucketKey = hash(
                'sha256',
                mb_substr($scope, 0, 40) . '|' . mb_substr(client_ip(), 0, 45) . '|' . mb_substr($identifier, 0, 190)
            );
            $stmt = $db->prepare('DELETE FROM security_throttle WHERE bucket_key = :bucket_key');
            $stmt->execute([':bucket_key' => $bucketKey]);
        } catch (Throwable $exception) {
            app_log('No se pudo reiniciar el límite de intentos', [
                'scope' => $scope,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}

if (!function_exists('notificar')) {
    /**
     * Crea una notificación in-app para un usuario. Fail-safe: si la tabla
     * no existe (instalación sin migrar), solo registra en el log.
     */
    function notificar(PDO $db, string $tipo, string|int $destinatario, string $titulo, string $mensaje, ?string $url = null): void
    {
        try {
            if (!in_array($tipo, ['especialista', 'solicitante'], true)) {
                return;
            }

            $stmt = $db->prepare(
                'INSERT INTO notificaciones (destinatario_tipo, destinatario_id, titulo, mensaje, url)
                 VALUES (:tipo, :destinatario, :titulo, :mensaje, :url)'
            );
            $stmt->execute([
                ':tipo' => $tipo,
                ':destinatario' => (string) $destinatario,
                ':titulo' => mb_substr($titulo, 0, 150),
                ':mensaje' => mb_substr($mensaje, 0, 500),
                ':url' => $url !== null ? mb_substr($url, 0, 255) : null,
            ]);
        } catch (Throwable $exception) {
            app_log('No se pudo crear la notificación', ['error' => $exception->getMessage()]);
        }
    }
}

if (!function_exists('notificar_ci')) {
    /**
     * Notifica por cédula, resolviendo si pertenece a un solicitante o a un especialista.
     */
    function notificar_ci(PDO $db, string $ci, string $titulo, string $mensaje, ?string $url = null): void
    {
        $ci = normalize_ci($ci);
        if ($ci === '') {
            return;
        }

        try {
            $stmt = $db->prepare('SELECT ci FROM solicitante WHERE ci = :ci LIMIT 1');
            $stmt->execute([':ci' => $ci]);

            if ($stmt->fetchColumn()) {
                notificar($db, 'solicitante', $ci, $titulo, $mensaje, $url);
                return;
            }

            $stmt = $db->prepare('SELECT id FROM especialista WHERE ci = :ci LIMIT 1');
            $stmt->execute([':ci' => $ci]);
            $id = $stmt->fetchColumn();

            if ($id !== false) {
                notificar($db, 'especialista', (string) $id, $titulo, $mensaje, $url);
            }
        } catch (Throwable $exception) {
            app_log('No se pudo resolver el destinatario', ['error' => $exception->getMessage()]);
        }
    }
}

if (!function_exists('notificar_staff')) {
    /**
     * Notifica a todo el personal activo (jefatura y técnicos).
     */
    function notificar_staff(PDO $db, string $titulo, string $mensaje, ?string $url = null): void
    {
        try {
            $ids = $db->query("SELECT id FROM especialista WHERE estatus_cuenta = 'Activo'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $id) {
                notificar($db, 'especialista', (string) $id, $titulo, $mensaje, $url);
            }
        } catch (Throwable $exception) {
            app_log('No se pudo notificar al personal', ['error' => $exception->getMessage()]);
        }
    }
}

if (!function_exists('notificaciones_sin_leer')) {
    function notificaciones_sin_leer(PDO $db, array $user): int
    {
        try {
            $stmt = $db->prepare(
                'SELECT COUNT(*) FROM notificaciones
                 WHERE destinatario_tipo = :tipo AND destinatario_id = :id AND leida = 0'
            );
            $stmt->execute([
                ':tipo' => (string) ($user['user_type'] ?? ''),
                ':id' => (string) ($user['user_type'] === 'especialista' ? ($user['id'] ?? '') : ($user['ci'] ?? '')),
            ]);
            return (int) $stmt->fetchColumn();
        } catch (Throwable $exception) {
            return 0;
        }
    }
}

if (!function_exists('rate_limit_hit')) {
    /**
     * Rate limit sencillo por sesión. Devuelve false cuando se excede el límite.
     */
    function rate_limit_hit(string $key, int $max = 5, int $seconds = 60): bool
    {
        $now = time();
        $bucket = $_SESSION['_rate'][$key] ?? ['count' => 0, 'start' => $now];

        if (($now - (int) $bucket['start']) > $seconds) {
            $bucket = ['count' => 0, 'start' => $now];
        }

        $bucket['count'] = (int) $bucket['count'] + 1;
        $_SESSION['_rate'][$key] = $bucket;

        return $bucket['count'] <= $max;
    }
}
