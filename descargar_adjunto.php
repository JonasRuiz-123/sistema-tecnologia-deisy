<?php
/**
 * FONDAS - Descarga segura de adjuntos de tickets.
 * Solo el solicitante dueño del ticket, el personal técnico o la jefatura.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

require_login();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    abort(400, 'Adjunto no válido.');
}

$db = (new Database())->getConnection();
$user = current_user();

$stmt = $db->prepare(
    'SELECT a.archivo, a.nombre_original, a.mime, s.ci
     FROM solicitud_adjuntos a
     INNER JOIN solicitud s ON a.id_solicitud = s.id
     WHERE a.id = :id LIMIT 1'
);
$stmt->execute([':id' => $id]);
$adjunto = $stmt->fetch();

if (!$adjunto) {
    abort(404, 'El adjunto no existe.');
}

$esDueno = (string) ($user['ci'] ?? '') === (string) $adjunto['ci'];
if (!is_staff() && !$esDueno) {
    abort(403, 'No tiene permisos para descargar este adjunto.');
}

$relative = str_replace('\\', '/', (string) $adjunto['archivo']);
if (!preg_match('#^uploads/adjuntos/[A-Za-z0-9._-]+$#', $relative)) {
    abort(400, 'Ruta de archivo no válida.');
}

$baseDir = realpath(__DIR__ . '/uploads/adjuntos');
$filePath = realpath(__DIR__ . '/' . $relative);

if ($baseDir === false || $filePath === false || !str_starts_with($filePath, $baseDir . DIRECTORY_SEPARATOR) || !is_file($filePath)) {
    abort(404, 'El archivo adjunto no está disponible.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($filePath) ?: 'application/octet-stream';
$allowed = ['application/pdf', 'image/jpeg', 'image/png', 'text/plain'];

if (!in_array($mime, $allowed, true)) {
    abort(415, 'El archivo no tiene un formato permitido.');
}

$nombre = preg_replace('/[^A-Za-z0-9._ -]/', '_', (string) ($adjunto['nombre_original'] ?? 'adjunto')) ?: 'adjunto';

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($filePath));
header('Content-Disposition: attachment; filename="' . $nombre . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, no-store');

readfile($filePath);
exit;
