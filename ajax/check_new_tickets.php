<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/database.php';

if (!is_logged_in()) {
    json_response(['error' => 'No autorizado'], 401);
}

if (!is_staff()) {
    json_response(['error' => 'No autorizado'], 403);
}

try {
    $db = (new Database())->getConnection();
    $stmt = $db->query("SELECT COUNT(*) FROM solicitud WHERE estatus = 'ABIERTO'");
    $count = (int) $stmt->fetchColumn();
    json_response(['open' => $count]);
} catch (Throwable $exception) {
    app_log('Error en check_new_tickets', ['error' => $exception->getMessage()]);
    json_response(['error' => 'Error al consultar tickets'], 500);
}
