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

    // Un ticket esta urgente si supera 1 hora abierto o si su prioridad es Urgente.
    $stmt = $db->query(
        "SELECT COUNT(*) AS abiertos,
                COALESCE(SUM(prioridad = 'Urgente' OR fechainicial <= NOW() - INTERVAL 1 HOUR), 0) AS urgentes,
                COALESCE(MAX(id), 0) AS ultimo_id
         FROM solicitud
         WHERE estatus = 'ABIERTO'"
    );
    $row = $stmt->fetch() ?: [];

    json_response([
        'open' => (int) ($row['abiertos'] ?? 0),
        'urgent' => (int) ($row['urgentes'] ?? 0),
        'last' => (int) ($row['ultimo_id'] ?? 0),
    ]);
} catch (Throwable $exception) {
    app_log('Error en check_new_tickets', ['error' => $exception->getMessage()]);
    json_response(['error' => 'Error al consultar tickets'], 500);
}
