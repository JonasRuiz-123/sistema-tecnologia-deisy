<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

require_login();

$db = (new Database())->getConnection();
$user = current_user();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    flash('danger', 'Ticket no válido.');
    redirect('ver_tickets.php');
}

$stmt = $db->prepare(
    'SELECT s.*, t.tipo AS tipo_equipo, m.marca AS marca_equipo,
            e.especialista AS tecnico, sol.nombre AS solicitante, sol.ubicacion
     FROM solicitud s
     LEFT JOIN tipo t ON s.tsolicitud = t.id
     LEFT JOIN marca m ON s.marca_id = m.id
     LEFT JOIN especialista e ON s.especialista_id = e.id
     LEFT JOIN solicitante sol ON s.ci = sol.ci
     WHERE s.id = :id LIMIT 1'
);
$stmt->execute([':id' => $id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    abort(404, 'El ticket solicitado no existe.');
}

$esSolicitante = is_solicitante();
$esStaff = is_staff();
$esJefatura = is_jefatura();
$esDueno = (string) ($user['ci'] ?? '') === (string) $ticket['ci'];
$esAsignado = (int) ($ticket['especialista_id'] ?? 0) === (int) ($user['id'] ?? 0);

if ($esSolicitante && !$esDueno) {
    abort(403, 'No tiene permisos para ver este ticket.');
}

$estatus = normalize_status($ticket['estatus']);
$cerrado = in_array($estatus, ['CERRADO', 'CANCELADO'], true);
$prioridad = (string) ($ticket['prioridad'] ?? 'Media');
$prioridadClase = match ($prioridad) {
    'Urgente' => 'f-badge--urgente',
    'Alta' => 'f-badge--gold',
    'Baja' => 'f-badge--neutral',
    default => 'f-badge--success',
};

$comentarios = $db->prepare(
    'SELECT autor_nombre, autor_rol, comentario, created_at
     FROM solicitud_comentarios WHERE id_solicitud = :id ORDER BY created_at ASC, id ASC'
);
$comentarios->execute([':id' => $id]);
$comentarios = $comentarios->fetchAll(PDO::FETCH_ASSOC);

$adjuntos = $db->prepare(
    'SELECT id, archivo, nombre_original, mime, tamano, subido_por, created_at
     FROM solicitud_adjuntos WHERE id_solicitud = :id ORDER BY created_at ASC, id ASC'
);
$adjuntos->execute([':id' => $id]);
$adjuntos = $adjuntos->fetchAll(PDO::FETCH_ASSOC);

$historial = $db->prepare(
    'SELECT estatus_anterior, estatus_nuevo, usuario_que_cambio, fecha_movimiento
     FROM auditoria_solicitudes WHERE id_solicitud = :id
     ORDER BY fecha_movimiento DESC, id_auditoria DESC LIMIT 20'
);
$historial->execute([':id' => $id]);
$historial = $historial->fetchAll(PDO::FETCH_ASSOC);

$especialistas = [];
if ($esJefatura) {
    $especialistas = $db->query(
        "SELECT id, especialista FROM especialista WHERE estatus_cuenta = 'Activo' ORDER BY especialista ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
}

$puedeCancelar = ($esDueno || $esJefatura) && !$cerrado;
$puedeCerrar = $esStaff && ($esJefatura || $esAsignado) && !$cerrado;
$puedeReasignar = $esJefatura && $estatus !== 'CERRADO';
$puedePrioridad = $esJefatura || $esAsignado;
$puedeComentar = $esStaff || $esDueno;

$nombre_usuario = (string) ($user['nombre'] ?? 'Usuario');
$inicial_usuario = mb_strtoupper(mb_substr($nombre_usuario, 0, 1, 'UTF-8'), 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #<?php echo $id; ?> - FONDAS</title>
    <link rel="stylesheet" href="assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <style>
        .td-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px; margin: 0; }
        .td-meta dt { margin: 0 0 3px; color: var(--f-muted); font-size: .7rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
        .td-meta dd { margin: 0; color: var(--f-green-950); font-size: .86rem; font-weight: 700; }
        .td-desc { margin: 18px 0 0; padding: 14px 16px; border-radius: 12px; background: #fbfdfc; border: 1px solid var(--f-line); color: var(--f-ink); line-height: 1.6; white-space: pre-wrap; }
        .td-timeline { list-style: none; margin: 0; padding: 0; }
        .td-timeline li { position: relative; padding: 0 0 16px 22px; border-left: 2px solid var(--f-line); }
        .td-timeline li:last-child { padding-bottom: 0; border-left-color: transparent; }
        .td-timeline li::before { content: ""; position: absolute; left: -7px; top: 3px; width: 12px; height: 12px; border-radius: 50%; background: var(--f-green-500); border: 2px solid #fff; box-shadow: 0 0 0 2px var(--f-green-100); }
        .td-timeline time { display: block; color: var(--f-muted); font-size: .72rem; }
        .td-timeline strong { color: var(--f-green-900); font-size: .84rem; }
        .td-comment { padding: 12px 14px; border: 1px solid var(--f-line); border-radius: 12px; background: #fff; margin-bottom: 10px; }
        .td-comment__head { display: flex; justify-content: space-between; gap: 10px; margin-bottom: 6px; color: var(--f-muted); font-size: .72rem; }
        .td-comment__head strong { color: var(--f-green-900); font-size: .8rem; }
        .td-comment p { margin: 0; color: var(--f-ink); font-size: .86rem; line-height: 1.55; white-space: pre-wrap; word-break: break-word; }
        .td-file { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 12px; border: 1px solid var(--f-line); border-radius: 11px; margin-bottom: 8px; font-size: .8rem; }
        .td-file a { color: var(--f-green-700); font-weight: 700; text-decoration: none; word-break: break-all; }
        .td-file small { color: var(--f-muted); }
        .td-actions { display: grid; gap: 12px; }
    </style>
</head>
<body class="f-body">
    <a class="f-skip-link" href="#contenido">Saltar al contenido</a>

    <div class="f-shell">
        <div class="f-cintillo">
            <img src="img/logo3.png" alt="Cintillo FONDAS">
        </div>

        <header class="f-topbar">
            <div class="f-topbar__left">
                <a href="<?php echo e(home_url()); ?>" class="f-brand">
                    <span class="f-brand__mark"><i class="fas fa-ticket" aria-hidden="true"></i></span>
                    <span class="f-brand__text">
                        <span class="f-brand__title">Ticket #<?php echo $id; ?></span>
                        <span class="f-brand__subtitle">Detalle y seguimiento</span>
                    </span>
                </a>
            </div>
            <div class="f-topbar__right">
                <?php include __DIR__ . '/includes/notificaciones_bell.php'; ?>

                <div class="f-user-menu">
                    <button type="button" class="f-user-menu__btn" aria-haspopup="true" aria-expanded="false">
                        <span class="f-avatar" aria-hidden="true"><?php echo e($inicial_usuario); ?></span>
                        <span class="f-user-menu__name">
                            <small><?php echo e((string) ($user['rol'] ?? 'Usuario')); ?></small>
                            <strong><?php echo e($nombre_usuario); ?></strong>
                        </span>
                        <i class="fas fa-chevron-down" aria-hidden="true" style="font-size:.65rem;opacity:.75"></i>
                    </button>
                    <div class="f-user-menu__panel" role="menu">
                        <a href="<?php echo e(home_url()); ?>" role="menuitem"><i class="fas fa-house" aria-hidden="true"></i> Ir al panel</a>
                        <a href="ver_tickets.php" role="menuitem"><i class="fas fa-list" aria-hidden="true"></i> Lista de tickets</a>
                        <a href="manual.php" role="menuitem"><i class="fas fa-book-open" aria-hidden="true"></i> Manual de usuario</a>
                        <a href="mi_cuenta.php" role="menuitem"><i class="fas fa-user-shield" aria-hidden="true"></i> Mi cuenta</a>
                        <a href="logout.php" class="is-danger" role="menuitem"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Cerrar sesión</a>
                    </div>
                </div>
                <a href="ver_tickets.php" class="f-btn f-btn--ghost f-btn--sm">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Volver
                </a>
            </div>
        </header>

        <main id="contenido" class="f-main f-main--wide">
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
                    <span class="f-eyebrow">Solicitud #<?php echo $id; ?></span>
                    <h1 class="f-page-title">Detalle del <span>ticket</span></h1>
                    <p class="f-page-subtitle">Historial, conversación y archivos asociados a esta solicitud.</p>
                </div>
                <div class="f-toolbar__group">
                    <span class="f-badge f-badge--<?php echo e(status_class($ticket['estatus'], $ticket['fechainicial'])); ?>">
                        <?php echo e(status_label($ticket['estatus'], $ticket['fechainicial'])); ?>
                    </span>
                    <span class="f-badge <?php echo $prioridadClase; ?>">
                        <i class="fas fa-flag" aria-hidden="true"></i> <?php echo e($prioridad); ?>
                    </span>
                </div>
            </div>

            <div class="f-grid-2">
                <section class="f-card">
                    <div class="f-card__header">
                        <h2 class="f-card__title"><i class="fas fa-circle-info" aria-hidden="true"></i> Información del caso</h2>
                    </div>
                    <div class="f-card__body">
                        <dl class="td-meta">
                            <div><dt>Solicitante</dt><dd><?php echo e($ticket['solicitante'] ?? $ticket['ci']); ?></dd></div>
                            <div><dt>Ubicación</dt><dd><?php echo e($ticket['ubicacion'] ?? 'No definida'); ?></dd></div>
                            <div><dt>Área</dt><dd><?php echo e($ticket['area_problema']); ?></dd></div>
                            <div><dt>Técnico</dt><dd><?php echo e($ticket['tecnico'] ?? 'Pendiente'); ?></dd></div>
                            <div><dt>Equipo</dt><dd><?php echo e($ticket['tipo_equipo'] ?? 'No indicado'); ?></dd></div>
                            <div><dt>Marca</dt><dd><?php echo e($ticket['marca_equipo'] ?? 'No registrada'); ?></dd></div>
                            <div><dt>Fecha de inicio</dt><dd><?php echo e(date('d/m/Y h:i A', strtotime((string) $ticket['fechainicial']))); ?></dd></div>
                            <div><dt>Fecha de cierre</dt><dd><?php echo $ticket['fechafinal'] ? e(date('d/m/Y h:i A', strtotime((string) $ticket['fechafinal']))) : 'Pendiente'; ?></dd></div>
                        </dl>

                        <div class="td-desc"><?php echo e($ticket['descripcion']); ?></div>

                        <?php if (!empty($ticket['solucion'])): ?>
                            <div class="f-alert f-alert--success" style="margin-top:16px;" role="note">
                                <i class="fas fa-circle-check" aria-hidden="true"></i>
                                <p><strong>Solución:</strong> <?php echo e($ticket['solucion']); ?></p>
                            </div>
                        <?php endif; ?>

                        <?php if ($estatus === 'CERRADO' && $esDueno && ($ticket['encuesta_nota'] ?? null) === null): ?>
                            <form action="procesar_ticket_detalle.php" method="POST" style="margin-top:18px;">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <input type="hidden" name="accion" value="encuesta">
                                <label class="f-label" for="nota">¿Cómo califica la atención recibida?</label>
                                <select name="nota" id="nota" class="f-select" required>
                                    <option value="">Seleccione una calificación</option>
                                    <option value="5">5 · Excelente</option>
                                    <option value="4">4 · Muy buena</option>
                                    <option value="3">3 · Buena</option>
                                    <option value="2">2 · Regular</option>
                                    <option value="1">1 · Deficiente</option>
                                </select>
                                <label class="f-label" for="encuesta_comentario" style="margin-top:12px;">Comentario (opcional)</label>
                                <textarea name="comentario" id="encuesta_comentario" class="f-textarea" maxlength="500"
                                          style="min-height:80px" placeholder="Cuéntenos qué tal fue la atención..."></textarea>
                                <button type="submit" class="f-btn f-btn--primary" style="margin-top:10px;">
                                    <i class="fas fa-star" aria-hidden="true"></i> Enviar calificación
                                </button>
                            </form>
                        <?php elseif (!empty($ticket['encuesta_nota'])): ?>
                            <?php $nota = (int) $ticket['encuesta_nota']; ?>
                            <div class="f-alert f-alert--success" style="margin-top:16px;" role="note">
                                <i class="fas fa-star" aria-hidden="true"></i>
                                <p>
                                    <strong>Calificación del solicitante:</strong> <?php echo $nota; ?>/5
                                    <?php echo e(str_repeat('★', $nota) . str_repeat('☆', 5 - $nota)); ?>
                                    <?php if (!empty($ticket['encuesta_comentario'])): ?>
                                        <br><?php echo e($ticket['encuesta_comentario']); ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="f-card">
                    <div class="f-card__header">
                        <h2 class="f-card__title"><i class="fas fa-sliders" aria-hidden="true"></i> Acciones</h2>
                    </div>
                    <div class="f-card__body td-actions">
                        <?php if ($puedeCerrar): ?>
                            <a href="cerrar_ticket_detalle.php?id=<?php echo $id; ?>" class="f-btn f-btn--primary f-btn--block">
                                <i class="fas fa-check" aria-hidden="true"></i> Gestionar cierre
                            </a>
                        <?php endif; ?>

                        <?php if ($puedePrioridad): ?>
                            <form action="procesar_ticket_detalle.php" method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <input type="hidden" name="accion" value="prioridad">
                                <label class="f-label" for="prioridad">Prioridad</label>
                                <div class="f-input-group">
                                    <select name="prioridad" id="prioridad" class="f-select" style="width:auto;flex:1 1 auto;border-radius:12px 0 0 12px;">
                                        <?php foreach (['Baja', 'Media', 'Alta', 'Urgente'] as $opcion): ?>
                                            <option value="<?php echo $opcion; ?>" <?php echo $prioridad === $opcion ? 'selected' : ''; ?>><?php echo $opcion; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="f-btn f-btn--light" style="border-radius:0 12px 12px 0;">
                                        <i class="fas fa-save" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>

                        <?php if ($puedeReasignar && $especialistas !== []): ?>
                            <form action="procesar_ticket_detalle.php" method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <input type="hidden" name="accion" value="reasignar">
                                <label class="f-label" for="especialista_id">Reasignar técnico</label>
                                <div class="f-input-group">
                                    <select name="especialista_id" id="especialista_id" class="f-select" style="width:auto;flex:1 1 auto;border-radius:12px 0 0 12px;">
                                        <?php foreach ($especialistas as $esp): ?>
                                            <option value="<?php echo (int) $esp['id']; ?>" <?php echo (int) $esp['id'] === (int) ($ticket['especialista_id'] ?? 0) ? 'selected' : ''; ?>>
                                                <?php echo e($esp['especialista']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="f-btn f-btn--light" style="border-radius:0 12px 12px 0;">
                                        <i class="fas fa-user-check" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>

                        <?php if ($puedeCancelar): ?>
                            <form action="procesar_ticket_detalle.php" method="POST" onsubmit="return confirm('¿Cancelar este ticket? Esta acción no se puede deshacer.');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <input type="hidden" name="accion" value="cancelar">
                                <button type="submit" class="f-btn f-btn--danger f-btn--block">
                                    <i class="fas fa-ban" aria-hidden="true"></i> Cancelar ticket
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="f-card">
                    <div class="f-card__header">
                        <h2 class="f-card__title"><i class="fas fa-timeline" aria-hidden="true"></i> Historial de estados</h2>
                    </div>
                    <div class="f-card__body">
                        <?php if ($historial === []): ?>
                            <p class="f-hint" style="margin:0;">Aún no hay cambios de estado registrados.</p>
                        <?php else: ?>
                            <ul class="td-timeline">
                                <?php foreach ($historial as $h): ?>
                                    <li>
                                        <time><?php echo e(date('d/m/Y h:i A', strtotime((string) $h['fecha_movimiento']))); ?></time>
                                        <strong><?php echo e($h['estatus_anterior'] ?? 'N/A'); ?> ➔ <?php echo e($h['estatus_nuevo']); ?></strong>
                                        <div class="f-hint">Por <?php echo e($h['usuario_que_cambio'] ?? 'Sistema'); ?></div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="f-card">
                    <div class="f-card__header">
                        <h2 class="f-card__title"><i class="fas fa-paperclip" aria-hidden="true"></i> Archivos adjuntos</h2>
                        <span class="f-badge f-badge--neutral"><?php echo count($adjuntos); ?></span>
                    </div>
                    <div class="f-card__body">
                        <?php if ($adjuntos === []): ?>
                            <p class="f-hint" style="margin:0 0 14px;">No hay archivos adjuntos.</p>
                        <?php else: ?>
                            <?php foreach ($adjuntos as $a): ?>
                                <div class="td-file">
                                    <a href="descargar_adjunto.php?id=<?php echo (int) $a['id']; ?>">
                                        <i class="fas fa-file" aria-hidden="true"></i> <?php echo e($a['nombre_original']); ?>
                                    </a>
                                    <small><?php echo e(number_format(((int) $a['tamano']) / 1024, 1)); ?> KB</small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if ($puedeComentar): ?>
                            <form action="procesar_ticket_detalle.php" method="POST" enctype="multipart/form-data" style="margin-top:14px;">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <input type="hidden" name="accion" value="adjuntar">
                                <label class="f-label" for="adjunto">Añadir archivo (PDF, JPG, PNG o TXT)</label>
                                <div class="f-input-group">
                                    <input type="file" name="adjunto" id="adjunto" class="f-input"
                                           accept=".pdf,.jpg,.jpeg,.png,.txt" required
                                           style="border-radius:12px 0 0 12px;">
                                    <button type="submit" class="f-btn f-btn--primary" style="border-radius:0 12px 12px 0;">
                                        <i class="fas fa-upload" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <section class="f-card f-mt-4">
                <div class="f-card__header">
                    <h2 class="f-card__title"><i class="fas fa-comments" aria-hidden="true"></i> Conversación</h2>
                    <span class="f-badge f-badge--neutral"><?php echo count($comentarios); ?></span>
                </div>
                <div class="f-card__body">
                    <?php if ($comentarios === []): ?>
                        <p class="f-hint" style="margin:0 0 14px;">Todavía no hay comentarios.</p>
                    <?php endif; ?>

                    <?php foreach ($comentarios as $c): ?>
                        <div class="td-comment">
                            <div class="td-comment__head">
                                <strong><?php echo e($c['autor_nombre']); ?><?php echo !empty($c['autor_rol']) ? ' · ' . e($c['autor_rol']) : ''; ?></strong>
                                <span><?php echo e(date('d/m/Y h:i A', strtotime((string) $c['created_at']))); ?></span>
                            </div>
                            <p><?php echo e($c['comentario']); ?></p>
                        </div>
                    <?php endforeach; ?>

                    <?php if ($puedeComentar): ?>
                        <form action="procesar_ticket_detalle.php" method="POST" style="margin-top:14px;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <input type="hidden" name="accion" value="comentar">
                            <label class="f-label" for="comentario">Escribir un comentario</label>
                            <textarea name="comentario" id="comentario" class="f-textarea" maxlength="3000"
                                      placeholder="Agregue información, preguntas o avances del caso..." required></textarea>
                            <button type="submit" class="f-btn f-btn--primary" style="margin-top:10px;">
                                <i class="fas fa-paper-plane" aria-hidden="true"></i> Publicar comentario
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>
        </main>

        <footer class="f-footer">
            <strong>FONDAS</strong> · Fondo para el Desarrollo Agrario Socialista (Venezuela)<br>
            Desarrollado por el Departamento de Tecnología e Información © 2026
        </footer>
    </div>

    <script src="assets/theme/fondas-ui.js"></script>
</body>
</html>
