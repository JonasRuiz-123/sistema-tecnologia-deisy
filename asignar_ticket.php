<?php
/**
 * Archivo legado. La asignación de tickets se realiza aceptando el ticket
 * desde ver_tickets.php (cola abierta).
 */

require_once __DIR__ . '/includes/bootstrap.php';

require_login();

flash('warning', 'Los tickets se aceptan directamente desde el panel de tickets.');
redirect('ver_tickets.php');
