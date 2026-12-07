<?php
/**
 * Archivo legado. El panel de estadísticas válido es views/dashboard.php,
 * protegido por rol Jefe. Se conserva este punto de entrada solo como redirección.
 */

require_once __DIR__ . '/includes/bootstrap.php';

require_login();

if (!is_jefe()) {
    abort(403, 'Solo el Jefe puede acceder a las estadísticas.');
}

redirect('views/dashboard.php');
