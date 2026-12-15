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

$esJefatura = is_jefatura();
$esAsignado = (int) ($ticket['especialista_id'] ?? 0) === (int) $user['id'];

if (!$esJefatura && !$esAsignado) {
    if (normalize_status($ticket['estatus']) === 'ABIERTO' && empty($ticket['especialista_id'])) {
        flash('warning', 'Primero debe aceptar el ticket #' . $idTicket . ' en la lista antes de cerrarlo.');
        redirect('ver_tickets.php');
    }
    abort(403, 'Solo el técnico asignado, el Gerente o el Coordinador pueden cerrar este ticket.');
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
            notificar_ci(
                $db,
                (string) $ticket['ci'],
                'Ticket #' . $idTicket . ' cerrado',
                'Su solicitud fue atendida. Puede calificar el servicio en el detalle del ticket.',
                app_url('ticket_detalle.php?id=' . $idTicket)
            );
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
$estadoClase = status_class($ticket['estatus'], $ticket['fechainicial']);
$estadoTexto = status_label($ticket['estatus'], $ticket['fechainicial']);
$nombre_usuario = (string) ($user['nombre'] ?? 'Especialista');
$inicial_usuario = mb_strtoupper(mb_substr($nombre_usuario, 0, 1, 'UTF-8'), 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cierre de Ticket - FONDAS</title>
    <link rel="stylesheet" href="assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <style>
        .ticket-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }
        .ticket-fact {
            padding: 14px;
            border: 1px solid var(--f-line);
            border-radius: 13px;
            background: linear-gradient(180deg, #fff, #fbfdfc);
        }
        .ticket-fact__label {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 6px;
            color: var(--f-muted);
            font-size: .68rem;
            font-weight: 800;
            letter-spacing: .07em;
            text-transform: uppercase;
        }
        .ticket-fact__label i { color: var(--f-green-600); }
        .ticket-fact__value { color: var(--f-ink); font-size: .86rem; font-weight: 600; line-height: 1.45; }
        .ticket-fact__value.is-alert { color: var(--f-red); }
        .fault-box {
            padding: 16px;
            border-radius: 14px;
            border: 1px solid var(--f-line);
            background: var(--f-green-50);
            color: #33463d;
            font-size: .88rem;
            line-height: 1.6;
            white-space: pre-wrap;
        }
        .solution-box {
            padding: 16px;
            border-radius: 14px;
            border: 1px solid #b7e3c8;
            background: #e8f7ee;
            color: #0f5132;
            font-size: .88rem;
            line-height: 1.6;
            white-space: pre-wrap;
        }
        .close-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 18px;
        }
        .char-count { float: right; margin-top: 6px; color: var(--f-muted); font-size: .72rem; font-variant-numeric: tabular-nums; }
        .char-count.is-near { color: #9a7400; font-weight: 700; }
        .char-count.is-over { color: var(--f-red); font-weight: 700; }
    </style>
</head>
<body class="f-body">
    <a class="f-skip-link" href="#contenido">Saltar al contenido</a>

    <div class="f-shell">
        <div class="f-cintillo">
            <img src="img/logo3.png" alt="FONDAS">
        </div>

        <header class="f-topbar">
            <div class="f-topbar__left">
                <a href="ver_tickets.php" class="f-brand">
                    <span class="f-brand__mark"><i class="fas fa-circle-check" aria-hidden="true"></i></span>
                    <span class="f-brand__text">
                        <span class="f-brand__title">Cierre de ticket #<?php echo (int) $ticket['id']; ?></span>
                        <span class="f-brand__subtitle">Gestión de incidencias</span>
                    </span>
                </a>
            </div>
            <div class="f-topbar__right">
                <span class="f-topbar__chip"><i class="fas fa-user" aria-hidden="true"></i> <?php echo e($nombre_usuario); ?></span>
                <a href="ver_tickets.php" class="f-btn f-btn--ghost f-btn--sm">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Volver a tickets
                </a>
            </div>
        </header>

        <main id="contenido" class="f-main f-main--narrow">
            <?php foreach (flashes() as $flash): ?>
                <?php
                $flashType = (string) ($flash['type'] ?? 'info');
                $alertClass = in_array($flashType, ['success', 'warning', 'danger'], true)
                    ? 'f-alert--' . $flashType
                    : 'f-alert--info';
                ?>
                <div class="f-alert <?php echo $alertClass; ?>" role="alert">
                    <i class="fas <?php echo $flashType === 'success' ? 'fa-circle-check' : ($flashType === 'warning' ? 'fa-triangle-exclamation' : 'fa-circle-exclamation'); ?>" aria-hidden="true"></i>
                    <p><?php echo e($flash['message']); ?></p>
                </div>
            <?php endforeach; ?>

            <div class="f-page-head">
                <div>
                    <span class="f-eyebrow">Detalle del caso</span>
                    <h1 class="f-page-title">Ticket <span>#<?php echo (int) $ticket['id']; ?></span></h1>
                    <p class="f-page-subtitle">Revisa la información registrada y documenta la solución aplicada.</p>
                </div>
                <span class="f-badge f-badge--<?php echo e($estadoClase); ?>"><?php echo e($estadoTexto); ?></span>
            </div>

            <div class="f-card f-reveal">
                <div class="f-card__body">
                    <div class="ticket-grid">
                        <div class="ticket-fact">
                            <div class="ticket-fact__label"><i class="fas fa-user" aria-hidden="true"></i> Solicitante</div>
                            <div class="ticket-fact__value"><?php echo e($ticket['solicitante'] ?? 'N/A'); ?></div>
                        </div>
                        <div class="ticket-fact">
                            <div class="ticket-fact__label"><i class="fas fa-calendar-day" aria-hidden="true"></i> Fecha de reporte</div>
                            <div class="ticket-fact__value"><?php echo e(date('d/m/Y h:i A', strtotime((string) $ticket['fechainicial']))); ?></div>
                        </div>
                        <div class="ticket-fact">
                            <div class="ticket-fact__label"><i class="fas fa-location-dot" aria-hidden="true"></i> Ubicación / Departamento</div>
                            <div class="ticket-fact__value is-alert"><?php echo e($ticket['ubicacion'] ?? 'No definida'); ?></div>
                        </div>
                        <div class="ticket-fact">
                            <div class="ticket-fact__label"><i class="fas fa-screwdriver-wrench" aria-hidden="true"></i> Técnico asignado</div>
                            <div class="ticket-fact__value"><?php echo e($ticket['tecnico_nombre'] ?? 'Sin asignar'); ?></div>
                        </div>
                    </div>

                    <div class="f-field">
                        <span class="f-label">Falla reportada</span>
                        <div class="fault-box"><?php echo e($ticket['descripcion']); ?></div>
                    </div>

                    <?php if ($estaCerrado): ?>
                        <div class="f-alert f-alert--warning" role="alert">
                            <i class="fas fa-lock" aria-hidden="true"></i>
                            <p>
                                Este ticket ya fue cerrado el
                                <strong><?php echo e($ticket['fechafinal'] ? date('d/m/Y h:i A', strtotime((string) $ticket['fechafinal'])) : '—'); ?></strong>.
                            </p>
                        </div>

                        <div class="f-field">
                            <span class="f-label">Solución registrada</span>
                            <div class="solution-box"><?php echo e($ticket['solucion'] ?? 'Sin solución registrada.'); ?></div>
                        </div>

                        <div class="close-actions">
                            <a href="ver_tickets.php" class="f-btn f-btn--primary">
                                <i class="fas fa-list-check" aria-hidden="true"></i> Volver a la lista
                            </a>
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo (int) $ticket['id']; ?>">
                            <input type="hidden" name="confirmar_cierre" value="1">

                            <div class="f-field">
                                <label class="f-label" for="tecnico_cierra">Técnico que cierra el ticket</label>
                                <input type="text" id="tecnico_cierra" class="f-input" readonly
                                       value="<?php echo e($ticket['tecnico_nombre'] ?? $user['nombre']); ?>">
                            </div>

                            <div class="f-field">
                                <label class="f-label" for="solucion">Solución aplicada <span class="f-required">*</span></label>
                                <textarea id="solucion" name="solucion" class="f-textarea" rows="6" maxlength="5000"
                                          placeholder="Indique las acciones realizadas, los repuestos o configuraciones aplicadas y el estado final del equipo..." required></textarea>
                                <span id="solCount" class="char-count">0 / 5000</span>
                                <p class="f-hint">Este texto quedará guardado en el historial del ticket y será visible para el solicitante.</p>
                            </div>

                            <div class="close-actions">
                                <a href="ver_tickets.php" class="f-btn f-btn--light">Cancelar</a>
                                <button type="submit" class="f-btn f-btn--primary f-btn--lg">
                                    <i class="fas fa-circle-check" aria-hidden="true"></i> Confirmar y cerrar ticket
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <footer class="f-footer">
            <strong>FONDAS</strong> · Fondo para el Desarrollo Agrario Socialista (Venezuela)<br>
            Desarrollado por el Departamento de Tecnología e Información © 2026
        </footer>
    </div>

    <script src="assets/theme/fondas-ui.js"></script>
    <script>
        (function () {
            var solution = document.getElementById('solucion');
            var counter = document.getElementById('solCount');
            if (!solution || !counter) return;

            function update() {
                var length = solution.value.length;
                counter.textContent = length + ' / 5000';
                counter.classList.toggle('is-near', length >= 4000 && length < 5000);
                counter.classList.toggle('is-over', length >= 5000);
            }
            solution.addEventListener('input', update);
            update();
        })();
    </script>
</body>
</html>
