<?php
/**
 * Arranque común: sesión segura, errores, helpers de autenticación,
 * CSRF, respuestas JSON y auditoría.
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
        @file_put_contents(LOG_DIR . '/app.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX);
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

if (!function_exists('is_jefe')) {
    function is_jefe(): bool
    {
        $user = current_user();
        return is_staff() && ($user['rol'] ?? '') === 'Jefe';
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

if (!function_exists('valid_password')) {
    function valid_password(string $password): bool
    {
        return strlen($password) >= 8;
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
    function area_specialty_map(): array
    {
        return [
            'Soporte' => 'Soporte Técnico',
            'Soporte Técnico' => 'Soporte Técnico',
            'Infraestructura' => 'Infraestructura',
            'Desarrollo' => 'Desarrollo',
            'Impresoras y Toner' => 'Impresoras y Toner',
            'SIGA' => 'Analista Funcional',
        ];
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
