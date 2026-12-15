<?php
/**
 * Archivo legado. El panel de estadísticas válido es views/dashboard.php,
 * protegido por la jefatura. Se conserva este punto de entrada solo como redirección.
 */

require_once __DIR__ . '/includes/bootstrap.php';

require_login();

if (!is_jefatura()) {
    abort(403, 'Solo Gerente o Coordinador puede acceder a las estadísticas.');
}

redirect('views/dashboard.php');
