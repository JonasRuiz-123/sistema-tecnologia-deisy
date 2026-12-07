<?php
/**
 * Endpoint de depuración deshabilitado.
 */

http_response_code(404);
header('Content-Type: text/plain; charset=UTF-8');
echo 'No encontrado.';
exit;
