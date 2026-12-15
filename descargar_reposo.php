<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

require_login();

if (!is_staff()) {
    abort(403, 'No tiene permisos para descargar reposos médicos.');
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    abort(400, 'Solicitud no válida.');
}

$db = (new Database())->getConnection();
$user = current_user();

$stmt = $db->prepare(
    'SELECT h.reposo_archivo, h.id_especialista
     FROM asistencia_historico h
     WHERE h.id = :id LIMIT 1'
);
$stmt->execute([':id' => $id]);
$registro = $stmt->fetch();

if (!$registro || empty($registro['reposo_archivo'])) {
    abort(404, 'El archivo de reposo no existe.');
}

if (!is_jefatura() && (int) $registro['id_especialista'] !== (int) $user['id']) {
    abort(403, 'No tiene permisos para ver este reposo.');
}

$relative = str_replace('\\', '/', (string) $registro['reposo_archivo']);
if (!preg_match('#^uploads/reposos/[A-Za-z0-9._-]+$#', $relative)) {
    abort(400, 'Ruta de archivo no válida.');
}

$baseDir = realpath(__DIR__ . '/uploads/reposos');
$filePath = realpath(__DIR__ . '/' . $relative);

if ($baseDir === false || $filePath === false || !str_starts_with($filePath, $baseDir . DIRECTORY_SEPARATOR) || !is_file($filePath)) {
    abort(404, 'El archivo de reposo no está disponible.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($filePath) ?: 'application/octet-stream';
$allowed = ['image/jpeg', 'image/png'];

if (!in_array($mime, $allowed, true)) {
    abort(415, 'El archivo no tiene un formato permitido.');
}

$filename = basename($filePath);

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($filePath));
header('Content-Disposition: inline; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, no-store');

readfile($filePath);
exit;
