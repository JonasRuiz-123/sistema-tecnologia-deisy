<?php
/**
 * logout.php
 * Cierre de sesión con trazabilidad.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

if (is_logged_in()) {
    try {
        $db = (new Database())->getConnection();
        audit_log($db, 'Cierre de Sesión', 'El usuario cerró su sesión correctamente.');
    } catch (Throwable $exception) {
        app_log('No se pudo registrar el cierre de sesión', ['error' => $exception->getMessage()]);
    }
}

session_logout();
redirect('login.php');
