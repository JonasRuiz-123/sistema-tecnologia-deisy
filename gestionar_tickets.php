<?php
/**
 * Archivo legado. La gestión de tickets se realiza desde ver_tickets.php
 * con la cola abierta y aceptación atómica por parte del técnico.
 */

require_once __DIR__ . '/includes/bootstrap.php';

require_login();

flash('warning', 'La gestión de tickets se realiza desde el panel actualizado.');
redirect('ver_tickets.php');
