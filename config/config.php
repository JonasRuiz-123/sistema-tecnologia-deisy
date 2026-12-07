<?php
/**
 * Configuración central del sistema FONDAS.
 *
 * Lee variables desde el archivo .env de la raíz del proyecto y expone
 * constantes con valores seguros por defecto para el entorno local.
 */

if (!function_exists('fondas_load_env')) {
    function fondas_load_env(string $path): void
    {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $parts = explode('=', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $key = trim($parts[0]);
            $value = trim($parts[1]);

            if ($key === '') {
                continue;
            }

            if (
                strlen($value) >= 2
                && (($value[0] === '"' && $value[strlen($value) - 1] === '"')
                    || ($value[0] === "'" && $value[strlen($value) - 1] === "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            if (getenv($key) === false) {
                putenv($key . '=' . $value);
                $_ENV[$key] = $value;
            }
        }
    }
}

if (!function_exists('fondas_env')) {
    function fondas_env(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            return $default;
        }

        $normalized = strtolower((string) $value);
        if (in_array($normalized, ['true', '(true)'], true)) {
            return true;
        }
        if (in_array($normalized, ['false', '(false)'], true)) {
            return false;
        }
        if (in_array($normalized, ['null', '(null)'], true)) {
            return null;
        }

        return $value;
    }
}

if (!function_exists('fondas_define')) {
    function fondas_define(string $name, mixed $value): void
    {
        if (!defined($name)) {
            define($name, $value);
        }
    }
}

fondas_load_env(dirname(__DIR__) . '/.env');

fondas_define('APP_NAME', 'SISTEMA FONDAS');
fondas_define('APP_ENV', (string) fondas_env('APP_ENV', 'local'));
fondas_define('APP_DEBUG', (bool) fondas_env('APP_DEBUG', false));
fondas_define('APP_TIMEZONE', (string) fondas_env('APP_TIMEZONE', 'America/Caracas'));

fondas_define('DB_HOST', (string) fondas_env('DB_HOST', '127.0.0.1'));
fondas_define('DB_PORT', (int) fondas_env('DB_PORT', 3306));
fondas_define('DB_NAME', (string) fondas_env('DB_NAME', 'sistema_fondas'));
fondas_define('DB_USER', (string) fondas_env('DB_USER', 'root'));
fondas_define('DB_PASS', (string) fondas_env('DB_PASS', ''));

fondas_define('SESSION_NAME', (string) fondas_env('SESSION_NAME', 'FONDASSESSID'));
fondas_define('SESSION_LIFETIME', (int) fondas_env('SESSION_LIFETIME', 7200));
fondas_define('PASSWORD_RESET_TTL', (int) fondas_env('PASSWORD_RESET_TTL', 900));

fondas_define('LOGIN_MAX_ATTEMPTS', (int) fondas_env('LOGIN_MAX_ATTEMPTS', 5));
fondas_define('LOGIN_LOCK_MINUTES', (int) fondas_env('LOGIN_LOCK_MINUTES', 15));
fondas_define('UPLOAD_MAX_BYTES', (int) fondas_env('UPLOAD_MAX_BYTES', 2097152));

date_default_timezone_set(APP_TIMEZONE);
