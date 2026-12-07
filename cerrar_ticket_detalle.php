<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

require_login();

if (!is_staff()) {
    abort(403, 'Solo el personal técnico puede cerrar tickets.');
}

$db = (new Database())->getConnection();
$user = current_user();

$idTicket = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($idTicket <= 0) {
    flash('danger', 'Ticket no válido.');
    redirect('ver_tickets.php');
}

$stmt = $db->prepare(
    'SELECT s.*, sol.nombre AS solicitante, sol.ubicacion,
            e.especialista AS tecnico_nombre, e.id AS tecnico_id
     FROM solicitud s
     LEFT JOIN solicitante sol ON s.ci = sol.ci
     LEFT JOIN especialista e ON s.especialista_id = e.id
     WHERE s.id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $idTicket]);
$ticket = $stmt->fetch();

if (!$ticket) {
    abort(404, 'El ticket solicitado no existe.');
}

$esJefe = is_jefe();
$esAsignado = (int) ($ticket['especialista_id'] ?? 0) === (int) $user['id'];

if (!$esJefe && !$esAsignado) {
    if (normalize_status($ticket['estatus']) === 'ABIERTO' && empty($ticket['especialista_id'])) {
        flash('warning', 'Primero debe aceptar el ticket #' . $idTicket . ' en la lista antes de cerrarlo.');
        redirect('ver_tickets.php');
    }
    abort(403, 'Solo el técnico asignado o el Jefe pueden cerrar este ticket.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_cierre'])) {
    verify_csrf();

    $solucion = trim((string) ($_POST['solucion'] ?? ''));

    if ($solucion === '') {
        flash('danger', 'Debe indicar la solución aplicada antes de cerrar el ticket.');
        redirect('cerrar_ticket_detalle.php?id=' . $idTicket);
    }

    if (mb_strlen($solucion) > 5000) {
        flash('danger', 'La solución no puede superar los 5000 caracteres.');
        redirect('cerrar_ticket_detalle.php?id=' . $idTicket);
    }

    if (normalize_status($ticket['estatus']) === 'CERRADO') {
        flash('warning', 'El ticket #' . $idTicket . ' ya estaba cerrado.');
        redirect('ver_tickets.php');
    }

    try {
        $close = $db->prepare(
            "UPDATE solicitud
             SET estatus = 'CERRADO', fechafinal = NOW(), solucion = :solucion
             WHERE id = :id AND estatus <> 'CERRADO'"
        );
        $close->execute([':solucion' => $solucion, ':id' => $idTicket]);

        if ($close->rowCount() === 1) {
            audit_ticket($db, $idTicket, normalize_status($ticket['estatus']), 'CERRADO');
            audit_log($db, 'Cierre de Ticket', 'Se cerró el ticket #' . $idTicket . '.');
            flash('success', 'Ticket #' . $idTicket . ' cerrado correctamente.');
        } else {
            flash('warning', 'El ticket #' . $idTicket . ' ya había sido cerrado.');
        }
    } catch (Throwable $exception) {
        app_log('Error al cerrar ticket', ['error' => $exception->getMessage()]);
        flash('danger', 'No se pudo cerrar el ticket. Intente de nuevo.');
    }

    redirect('ver_tickets.php');
}

$estaCerrado = normalize_status($ticket['estatus']) === 'CERRADO';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cierre de Ticket - FONDAS</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f7f6; margin: 0; padding: 0; }
        .header-cintillo { background-color: white; padding: 0; display: block; border-bottom: 4px solid #2e7d32; }
        .header-cintillo img { width: 100%; height: 95px; object-fit: fill; display: block; margin: 0; }
        .main-content { display: flex; justify-content: center; padding: 40px 20px; }
        .card { background: white; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%; max-width: 620px; overflow: hidden; }
        .card-header { background: #2e7d32; color: white; padding: 15px; text-align: center; font-weight: bold; text-transform: uppercase; }
        .card-body { padding: 25px; }
        .info-section { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #eee; }
        label { display: block; font-weight: bold; margin-bottom: 8px; color: #444; }
        textarea { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px; margin-bottom: 20px; box-sizing: border-box; font-family: inherit; }
        .btn-finalizar { background: #2e7d32; color: white; border: none; padding: 15px; width: 100%; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 16px; text-transform: uppercase; transition: 0.3s; }
        .btn-finalizar:hover { background: #1b5e20; }
        .btn-volver { display: block; text-align: center; margin-top: 15px; color: #2e7d32; text-decoration: none; padding: 10px; border: 1px solid #2e7d32; border-radius: 5px; font-weight: bold; }
        .loc-highlight { color: #d32f2f; font-weight: bold; }
        .alerta { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-weight: bold; background: #f8d7da; color: #842029; border: 1px solid #f5c2c7; }
        .solucion { background: #e8f5e9; border: 1px solid #c8e6c9; border-radius: 6px; padding: 12px; white-space: pre-wrap; }
    </style>
</head>
<body>
    <header class="header-cintillo">
        <img src="img/logo3.png" alt="FONDAS">
    </header>

    <div class="main-content">
        <div class="card">
            <div class="card-header">
                Gestión de Cierre (Ticket #<?php echo (int) $ticket['id']; ?>)
            </div>

            <div class="card-body">
                <?php foreach (flashes() as $flash): ?>
                    <div class="alerta"><?php echo e($flash['message']); ?></div>
                <?php endforeach; ?>

                <div class="info-section">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px; gap: 12px;">
                        <span><strong>Solicitante:</strong><br><?php echo e($ticket['solicitante'] ?? 'N/A'); ?></span>
                        <span style="text-align: right;"><strong>Fecha Reporte:</strong><br><?php echo e(date('d/m/Y H:i', strtotime((string) $ticket['fechainicial']))); ?></span>
                    </div>
                    <div style="margin-bottom: 10px;">
                        <strong>Ubicación / Departamento:</strong><br>
                        <span class="loc-highlight"><?php echo e($ticket['ubicacion'] ?? 'No definida'); ?></span>
                    </div>
                    <div style="margin-bottom: 10px;">
                        <strong>Técnico asignado:</strong><br>
                        <?php echo e($ticket['tecnico_nombre'] ?? 'Sin asignar'); ?>
                    </div>
                    <label>Falla Reportada:</label>
                    <p style="margin: 0; color: #666; white-space: pre-wrap;"><?php echo e($ticket['descripcion']); ?></p>
                </div>

                <?php if ($estaCerrado): ?>
                    <div class="alert alert-warning" style="padding: 14px; border-radius: 6px; background: #fff3cd; color: #664d03; font-weight: bold; margin-bottom: 16px;">
                        Este ticket ya fue cerrado el
                        <?php echo e($ticket['fechafinal'] ? date('d/m/Y H:i', strtotime((string) $ticket['fechafinal'])) : '—'); ?>.
                    </div>
                    <label>Solución registrada:</label>
                    <div class="solucion"><?php echo e($ticket['solucion'] ?? 'Sin solución registrada.'); ?></div>
                    <a href="ver_tickets.php" class="btn-volver">Volver a la Lista</a>
                <?php else: ?>
                    <form method="POST">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $ticket['id']; ?>">
                        <input type="hidden" name="confirmar_cierre" value="1">

                        <label>Técnico que cierra el ticket:</label>
                        <input type="text" readonly value="<?php echo e($ticket['tecnico_nombre'] ?? $user['nombre']); ?>" style="width:100%; padding:12px; border:1px solid #ccc; border-radius:5px; margin-bottom:20px; box-sizing:border-box; background:#f1f3f5;">

                        <label for="solucion">Solución aplicada:</label>
                        <textarea id="solucion" name="solucion" rows="5" maxlength="5000" placeholder="Indique las acciones tomadas..." required></textarea>

                        <button type="submit" class="btn-finalizar">Confirmar y Cerrar Ticket</button>
                        <a href="ver_tickets.php" class="btn-volver">Cancelar y Volver</a>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
