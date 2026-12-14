<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

require_login();

$db = (new Database())->getConnection();
$user = current_user();
$rol_sesion = (string) ($user['rol'] ?? '');
$nombre_usuario = (string) ($user['nombre'] ?? 'Usuario');
$esSolicitante = is_solicitante();
$esStaff = is_staff();

// --- ACEPTAR TICKET: asignación atómica de la cola abierta ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aceptar_id'])) {
    if (!$esStaff) {
        abort(403, 'Solo el personal técnico puede aceptar tickets.');
    }

    verify_csrf();

    $idTicket = (int) $_POST['aceptar_id'];
    if ($idTicket <= 0) {
        flash('danger', 'Ticket no válido.');
        redirect('ver_tickets.php');
    }

    try {
        $update = $db->prepare(
            "UPDATE solicitud
             SET estatus = 'EN PROCESO', especialista_id = :esp
             WHERE id = :id AND estatus = 'ABIERTO' AND especialista_id IS NULL"
        );
        $update->execute([':esp' => (int) $user['id'], ':id' => $idTicket]);

        if ($update->rowCount() === 1) {
            audit_ticket($db, $idTicket, 'ABIERTO', 'EN PROCESO');
            audit_log($db, 'Ticket Aceptado', 'El técnico aceptó el ticket #' . $idTicket . '.');
            $ticketCi = $db->prepare('SELECT ci FROM solicitud WHERE id = :id LIMIT 1');
            $ticketCi->execute([':id' => $idTicket]);
            notificar_ci(
                $db,
                (string) $ticketCi->fetchColumn(),
                'Ticket #' . $idTicket . ' aceptado',
                'Su solicitud fue tomada por ' . ($user['nombre'] ?? 'un técnico') . '.',
                app_url('ticket_detalle.php?id=' . $idTicket)
            );
            flash('success', 'Ticket #' . $idTicket . ' aceptado. Ahora está en proceso bajo su responsabilidad.');
        } else {
            flash('warning', 'El ticket #' . $idTicket . ' ya fue aceptado por otro técnico o cambió de estado.');
        }
    } catch (Throwable $exception) {
        app_log('Error al aceptar ticket', ['error' => $exception->getMessage()]);
        flash('danger', 'No se pudo aceptar el ticket. Intente de nuevo.');
    }

    redirect('ver_tickets.php');
}

$info_perfil = "";
$ci_real = "";

if ($esSolicitante) {
    $stmt = $db->prepare('SELECT ci, ubicacion FROM solicitante WHERE ci = :ci LIMIT 1');
    $stmt->execute([':ci' => (string) $user['ci']]);
    $row = $stmt->fetch();
    $info_perfil = "Ubicación: " . ($row['ubicacion'] ?? 'No definida');
    $ci_real = (string) ($row['ci'] ?? $user['ci']);
} else {
    $stmt = $db->prepare('SELECT area_especifica FROM especialista WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) $user['id']]);
    $row = $stmt->fetch();
    $info_perfil = "Área: " . ($row['area_especifica'] ?? 'No definida');
}

// 2. Contadores para los filtros calculados en SQL (sin traer todos los tickets).
$roleWhere = $esSolicitante ? ' WHERE ci = :ci' : '';
$countsSql = "SELECT COUNT(*) AS total,
        COALESCE(SUM(estatus = 'ABIERTO' AND NOT (prioridad = 'Urgente' OR fechainicial <= NOW() - INTERVAL 1 HOUR)), 0) AS abierto,
        COALESCE(SUM(estatus = 'EN PROCESO'), 0) AS proceso,
        COALESCE(SUM(estatus = 'ABIERTO' AND (prioridad = 'Urgente' OR fechainicial <= NOW() - INTERVAL 1 HOUR)), 0) AS urgente,
        COALESCE(SUM(estatus = 'CERRADO'), 0) AS cerrado,
        COALESCE(MAX(CASE WHEN estatus = 'ABIERTO' THEN id END), 0) AS ultimo_abierto
    FROM solicitud" . $roleWhere;
$countsStmt = $db->prepare($countsSql);
if ($esSolicitante) {
    $countsStmt->bindValue(':ci', $ci_real);
}
$countsStmt->execute();
$resumen = $countsStmt->fetch() ?: [];

$conteoEstados = [
    'abierto' => (int) ($resumen['abierto'] ?? 0),
    'proceso' => (int) ($resumen['proceso'] ?? 0),
    'urgente' => (int) ($resumen['urgente'] ?? 0),
    'cerrado' => (int) ($resumen['cerrado'] ?? 0),
];
$totalTickets = (int) ($resumen['total'] ?? 0);

$openCount = 0;
if (!$esSolicitante) {
    $openCount = $conteoEstados['abierto'] + $conteoEstados['urgente'];
}

$ultimoTicketId = (int) ($resumen['ultimo_abierto'] ?? 0);

$inicial_usuario = mb_strtoupper(mb_substr($nombre_usuario, 0, 1, 'UTF-8'), 'UTF-8');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Tickets - FONDAS</title>
    <link rel="stylesheet" href="assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="assets/vendor/datatables/jquery.dataTables.min.css">
    <style>
        .ticket-id {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 58px;
            padding: 5px 10px;
            border-radius: 9px;
            border: 1px solid var(--f-line-strong);
            background: var(--f-green-50);
            color: var(--f-green-800);
            font-weight: 800;
            font-size: .8rem;
            text-decoration: none;
            transition: background .2s ease, border-color .2s ease, transform .2s ease;
        }
        a.ticket-id:hover { background: var(--f-green-100); border-color: var(--f-green-200); transform: translateY(-1px); text-decoration: none; }
        .ticket-id.is-muted { background: #f3f6f4; border-color: var(--f-line); color: var(--f-muted); }

        .ticket-desc { display: block; max-width: 46ch; color: var(--f-ink); font-weight: 600; line-height: 1.45; }
        .ticket-meta { display: block; margin-top: 5px; color: var(--f-muted); font-size: .74rem; line-height: 1.5; }
        .ticket-person { display: block; color: var(--f-green-800); font-weight: 700; }
        .ticket-person small { display: block; margin-top: 3px; color: var(--f-muted); font-weight: 500; font-size: .74rem; }
        .ticket-date { display: block; color: var(--f-muted); font-size: .78rem; white-space: nowrap; }
        .ticket-actions { display: flex; flex-direction: column; align-items: center; gap: 6px; margin-top: 7px; }
        .ticket-actions form { margin: 0; }

        .highlight-row { animation: highlightTicket 3s ease forwards; }
        @keyframes highlightTicket { from { background-color: rgba(255, 243, 224, .95); } to { background-color: transparent; } }

        .new-ticket-alert {
            position: fixed;
            top: 16px;
            left: 16px;
            right: 16px;
            z-index: 1200;
            display: none;
            justify-content: center;
            pointer-events: none;
        }
        .new-ticket-alert.show { display: flex; }
        .new-ticket-alert-content {
            width: 100%;
            max-width: 1150px;
            pointer-events: auto;
            background: rgba(255, 255, 255, .98);
            border: 1px solid rgba(255, 183, 77, .9);
            border-radius: 18px;
            padding: 16px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            box-shadow: 0 22px 50px rgba(7, 43, 25, .2);
            color: var(--f-ink);
            animation: pulseAlert 1.2s ease-in-out infinite alternate;
        }
        .new-ticket-alert-content .alert-left { display: flex; align-items: center; gap: 16px; flex: 1; }
        .new-ticket-alert-content strong { font-size: 1.08rem; color: var(--f-green-950); }
        .new-ticket-alert-content .alert-right { display: flex; align-items: center; justify-content: flex-end; }
        .bell-icon {
            width: 52px;
            height: 52px;
            flex: 0 0 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, #fff9e6, #ffe9c9);
            box-shadow: 0 10px 20px rgba(0, 0, 0, .12);
        }
        .bell-icon svg { width: 28px; height: 28px; fill: #f57c00; filter: drop-shadow(0 4px 10px rgba(0, 0, 0, .14)); }
        .bell-icon.ring svg { animation: ringBell 1s ease-in-out; }
        @keyframes ringBell { 0% { transform: rotate(0); } 25% { transform: rotate(-12deg); } 50% { transform: rotate(10deg); } 75% { transform: rotate(-6deg); } 100% { transform: rotate(0); } }
        @keyframes pulseAlert { from { transform: translateY(0); } to { transform: translateY(-4px); } }

        .new-ticket-alert.is-urgent .new-ticket-alert-content {
            border-color: rgba(183, 28, 28, .9);
            background: rgba(255, 250, 249, .99);
            animation: pulseAlertUrgent .9s ease-in-out infinite alternate;
        }
        .new-ticket-alert.is-urgent .bell-icon { background: radial-gradient(circle at 30% 30%, #fff, #ffd9d4); }
        .new-ticket-alert.is-urgent .bell-icon svg { fill: #b71c1c; }
        .new-ticket-alert.is-urgent strong { color: #8e1b1b; }
        .new-ticket-alert.is-urgent .f-btn--primary { background: #b71c1c; border-color: #b71c1c; }
        @keyframes pulseAlertUrgent { from { transform: translateY(0) scale(1); } to { transform: translateY(-3px) scale(1.008); } }

        @media (max-width: 768px) {
            .f-toolbar__group { width: 100%; }
            .ticket-desc { max-width: 34ch; }
            .new-ticket-alert-content { flex-direction: column; align-items: flex-start; }
        }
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
                        <span class="f-brand__title">Gestión de tickets</span>
                        <span class="f-brand__subtitle">Sistema de incidencias</span>
                    </span>
                </a>
            </div>

            <div class="f-topbar__right">
                <span class="f-topbar__chip">
                    <i class="fas fa-location-dot" aria-hidden="true"></i>
                    <?php echo e($info_perfil); ?>
                </span>

                <?php include __DIR__ . '/includes/notificaciones_bell.php'; ?>

                <div class="f-user-menu">
                    <button type="button" class="f-user-menu__btn" aria-haspopup="true" aria-expanded="false">
                        <span class="f-avatar" aria-hidden="true"><?php echo e($inicial_usuario); ?></span>
                        <span class="f-user-menu__name">
                            <small><?php echo $esSolicitante ? 'Solicitante' : e($rol_sesion ?: 'Especialista'); ?></small>
                            <strong><?php echo e($nombre_usuario); ?></strong>
                        </span>
                        <i class="fas fa-chevron-down" aria-hidden="true" style="font-size:.65rem;opacity:.75"></i>
                    </button>
                    <div class="f-user-menu__panel" role="menu">
                        <a href="registro.php" role="menuitem"><i class="fas fa-plus-circle" aria-hidden="true"></i> Nueva solicitud</a>
                        <a href="<?php echo e(home_url()); ?>" role="menuitem"><i class="fas fa-house" aria-hidden="true"></i> Ir al panel</a>
                        <a href="manual.php" role="menuitem"><i class="fas fa-book-open" aria-hidden="true"></i> Manual de usuario</a>
                        <a href="mi_cuenta.php" role="menuitem"><i class="fas fa-user-shield" aria-hidden="true"></i> Mi cuenta</a>
                        <a href="logout.php" class="is-danger" role="menuitem"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Cerrar sesión</a>
                    </div>
                </div>

                <a href="<?php echo e(home_url()); ?>" class="f-btn f-btn--ghost f-btn--sm">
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

            <?php if (!$esSolicitante): ?>
                <div id="newTicketAlert" class="new-ticket-alert" role="status" aria-live="polite">
                    <div class="new-ticket-alert-content">
                        <div class="alert-left">
                            <div class="bell-icon" id="bellIcon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6V11c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5S10.5 3.17 10.5 4v.68C7.63 5.36 6 7.92 6 11v5l-1.99 2h15.98L18 16z"/></svg>
                            </div>
                            <div>
                                <strong id="newTicketTitle">¡Nuevo ticket disponible!</strong>
                                <div id="newTicketCountText" class="f-muted">Hay nuevos tickets abiertos.</div>
                            </div>
                        </div>
                        <div class="alert-right">
                            <button id="btnShowTickets" class="f-btn f-btn--primary f-btn--sm">Ver ahora</button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="f-page-head">
                <div>
                    <span class="f-eyebrow">Atención de casos</span>
                    <h1 class="f-page-title"><?php echo $esSolicitante ? 'Mis tickets' : 'Panel de tickets'; ?></h1>
                    <p class="f-page-subtitle">
                        <?php if ($esSolicitante): ?>
                            Consulta el estado de las solicitudes que has registrado y el técnico que las atiende.
                        <?php else: ?>
                            Acepta tickets abiertos, da seguimiento a los casos y registra el cierre con su solución.
                        <?php endif; ?>
                    </p>
                </div>
                <div class="f-topbar__group">
                    <a href="registro.php" class="f-btn f-btn--primary">
                        <i class="fas fa-plus" aria-hidden="true"></i> Nueva solicitud
                    </a>
                </div>
            </div>

            <div class="f-chipbar f-mb-4">
                <button type="button" class="f-chip is-active" data-estado-filter="todos">
                    <i class="fas fa-layer-group" aria-hidden="true"></i> Todos
                    <span class="f-chip__count"><?php echo (int) $totalTickets; ?></span>
                </button>
                <button type="button" class="f-chip" data-estado-filter="abierto">
                    <span class="f-badge f-badge--abierto" aria-hidden="true" style="padding:0;border:0;background:none"></span> Abiertos
                    <span class="f-chip__count"><?php echo (int) $conteoEstados['abierto']; ?></span>
                </button>
                <button type="button" class="f-chip" data-estado-filter="proceso">
                    <span class="f-badge f-badge--proceso" aria-hidden="true" style="padding:0;border:0;background:none"></span> En proceso
                    <span class="f-chip__count"><?php echo (int) $conteoEstados['proceso']; ?></span>
                </button>
                <button type="button" class="f-chip" data-estado-filter="urgente">
                    <span class="f-badge f-badge--urgente" aria-hidden="true" style="padding:0;border:0;background:none"></span> Urgentes
                    <span class="f-chip__count"><?php echo (int) $conteoEstados['urgente']; ?></span>
                </button>
                <button type="button" class="f-chip" data-estado-filter="cerrado">
                    <span class="f-badge f-badge--cerrado" aria-hidden="true" style="padding:0;border:0;background:none"></span> Cerrados
                    <span class="f-chip__count"><?php echo (int) $conteoEstados['cerrado']; ?></span>
                </button>
            </div>

            <div class="f-toolbar">
                <div class="f-toolbar__group">
                    <label class="f-toolbar__label" for="min_date"><i class="fas fa-calendar" aria-hidden="true"></i> Desde</label>
                    <input type="date" id="min_date" aria-label="Fecha desde">
                    <label class="f-toolbar__label" for="max_date"><i class="fas fa-calendar-check" aria-hidden="true"></i> Hasta</label>
                    <input type="date" id="max_date" aria-label="Fecha hasta">
                    <button type="button" id="clear_dates" class="f-btn f-btn--light f-btn--sm">
                        <i class="fas fa-eraser" aria-hidden="true"></i> Limpiar filtro
                    </button>
                </div>

                <div class="f-toolbar__group">
                    <a href="exportar_tickets.php" id="exportCsv" class="f-btn f-btn--light f-btn--sm">
                        <i class="fas fa-file-csv" aria-hidden="true"></i> Exportar CSV
                    </a>
                    <div id="custom-dt-search"></div>
                    <?php if (!$esSolicitante): ?>
                        <button id="btnSoundToggle" class="f-btn f-btn--light f-btn--sm" type="button"
                                aria-pressed="true" title="Activar o silenciar el sonido de nuevos tickets">
                            <i class="fas fa-volume-high" aria-hidden="true"></i> <span>Sonido</span>
                        </button>
                        <button id="btnEnableNotifications" class="f-btn f-btn--light f-btn--sm" style="display:none;">
                            <i class="fas fa-bell" aria-hidden="true"></i> Activar notificaciones
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="f-table-wrap">
                <table id="tablaTickets" class="f-table">
                    <thead>
                        <tr>
                            <th style="width: 84px;">ID</th>
                            <th>Detalles de la falla</th>
                            <?php if (!$esSolicitante): ?>
                                <th>Solicitante / Ubicación</th>
                            <?php endif; ?>
                            <th>Técnico</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </main>

        <footer class="f-footer">
            <strong>FONDAS</strong> · Fondo para el Desarrollo Agrario Socialista (Venezuela)<br>
            Desarrollado por el Departamento de Tecnología e Información © 2026
        </footer>
    </div>

    <!-- jQuery & DataTables JS -->
    <script src="assets/vendor/jquery/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" charset="utf8" src="assets/vendor/datatables/jquery.dataTables.min.js"></script>
    <script>
        // Filtros del lado del servidor: los chips y fechas se envían al endpoint.
        var estadoFiltro = 'todos';

        function actualizarContadores(counts) {
            if (!counts) return;
            var mapa = {
                todos: counts.total,
                abierto: counts.abierto,
                proceso: counts.proceso,
                urgente: counts.urgente,
                cerrado: counts.cerrado
            };
            Object.keys(mapa).forEach(function (clave) {
                var $chip = $('.f-chip[data-estado-filter="' + clave + '"] .f-chip__count');
                if ($chip.length) $chip.text(mapa[clave] || 0);
            });
        }

        $(document).ready(function() {
            var table = $('#tablaTickets').DataTable({
                "dom": 't<"bottom-controls"ip>',
                "language": {
                    "sProcessing":     "Procesando...",
                    "sLengthMenu":     "Mostrar _MENU_ registros",
                    "sZeroRecords":    "No se encontraron resultados",
                    "sEmptyTable":     "Ningún dato disponible en esta tabla",
                    "sInfo":           "Mostrando del _START_ al _END_ de un total de _TOTAL_ registros",
                    "sInfoEmpty":      "Mostrando registros del 0 al 0 de un total de 0 registros",
                    "sInfoFiltered":   "(filtrado de _MAX_ registros en total)",
                    "sSearch":         "",
                    "searchPlaceholder": "Buscar ticket, falla o técnico...",
                    "oPaginate": {
                        "sFirst":    "Primero",
                        "sLast":     "Último",
                        "sNext":     "Siguiente",
                        "sPrevious": "Anterior"
                    }
                },
                "pageLength": 10,
                "lengthChange": false,
                "ordering": false,
                "processing": true,
                "serverSide": true,
                "searchDelay": 350,
                "ajax": {
                    "url": "ajax/tickets_datatable.php",
                    "type": "GET",
                    "data": function (d) {
                        d.estado = estadoFiltro;
                        d.desde = $('#min_date').val();
                        d.hasta = $('#max_date').val();
                    },
                    "dataSrc": function (json) {
                        actualizarContadores(json.counts);
                        return json.data;
                    }
                },
                "columns": [<?php echo $esSolicitante
                    ? "{ data: 'cells.0' }, { data: 'cells.1' }, { data: 'cells.2' }, { data: 'cells.3' }, { data: 'cells.4' }"
                    : "{ data: 'cells.0' }, { data: 'cells.1' }, { data: 'cells.2' }, { data: 'cells.3' }, { data: 'cells.4' }, { data: 'cells.5' }"; ?>],
                "createdRow": function (tr, data) {
                    tr.setAttribute('data-estado', data.estado);
                    tr.setAttribute('data-ticket-id', data.id);
                }
            });

            // Resaltar únicamente las filas nuevas tras un refresco automático.
            var vistos = {};
            var resaltarPendiente = false;

            table.on('draw', function () {
                $('#tablaTickets tbody tr').each(function () {
                    var id = this.getAttribute('data-ticket-id');
                    if (!id) return;
                    if (resaltarPendiente && !vistos[id]) {
                        $(this).addClass('highlight-row');
                    }
                    vistos[id] = true;
                });
                resaltarPendiente = false;
            });
            var canNotify = <?php echo $esStaff ? 'true' : 'false'; ?>;

            $('#custom-dt-search').html(
                '<div class="f-search">' +
                    '<i class="fas fa-magnifying-glass" aria-hidden="true"></i>' +
                    '<input type="search" id="dt-custom-search" class="f-input" placeholder="Buscar ticket, falla o técnico..." aria-controls="tablaTickets" data-global-search>' +
                    '<span class="f-kbd" style="position:absolute;right:10px;pointer-events:none" title="Atajo de búsqueda">/</span>' +
                '</div>'
            );

            $('#dt-custom-search').on('input', function () {
                table.search(this.value).draw();
            });
            $('#dt-custom-search').on('keypress', function (e) {
                if (e.which == 13) {
                    table.search(this.value).draw();
                }
            });

            // Filtros rápidos por estado (consulta al servidor).
            $('.f-chip[data-estado-filter]').on('click', function () {
                $('.f-chip[data-estado-filter]').removeClass('is-active');
                $(this).addClass('is-active');
                estadoFiltro = $(this).data('estado-filter');
                table.ajax.reload();
            });

            $('#min_date, #max_date').on('change', function () {
                table.ajax.reload();
            });

            $('#clear_dates').on('click', function() {
                $('#min_date').val('');
                $('#max_date').val('');
                $('#dt-custom-search').val('');
                estadoFiltro = 'todos';
                $('.f-chip[data-estado-filter]').removeClass('is-active');
                $('.f-chip[data-estado-filter="todos"]').addClass('is-active');
                table.search('').ajax.reload();
            });

            // Exportar a CSV con los filtros activos (el servidor respeta el rol).
            $('#exportCsv').on('click', function (e) {
                e.preventDefault();
                var params = $.param({
                    estado: estadoFiltro,
                    desde: $('#min_date').val(),
                    hasta: $('#max_date').val()
                });
                window.location.href = 'exportar_tickets.php?' + params;
            });

            function playChime(urgent) {
                if (!sonidoActivo) return;

                var played = false;

                try {
                    var AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (AudioCtx) {
                        var ctx = new AudioCtx();
                        if (ctx.state === 'suspended' && ctx.resume) { ctx.resume(); }

                        var master = ctx.createGain();
                        master.gain.value = urgent ? 0.85 : 0.5;
                        master.connect(ctx.destination);

                        // Normal: campana suave de dos notas. Urgente: alerta insistente.
                        var notas = urgent
                            ? [{ f: 1046, t: 0 }, { f: 784, t: 0.18 }, { f: 1046, t: 0.36 }, { f: 784, t: 0.54 }]
                            : [{ f: 659, t: 0 }, { f: 880, t: 0.16 }];

                        notas.forEach(function (nota) {
                            var osc = ctx.createOscillator();
                            var g = ctx.createGain();
                            var start = ctx.currentTime + nota.t;
                            var dur = urgent ? 0.16 : 0.36;

                            osc.type = urgent ? 'triangle' : 'sine';
                            osc.frequency.setValueAtTime(nota.f, start);
                            g.gain.setValueAtTime(0.0001, start);
                            g.gain.exponentialRampToValueAtTime(urgent ? 0.9 : 0.6, start + 0.015);
                            g.gain.exponentialRampToValueAtTime(0.0001, start + dur);
                            osc.connect(g);
                            g.connect(master);
                            osc.start(start);
                            osc.stop(start + dur + 0.02);
                        });

                        var bell = document.getElementById('bellIcon');
                        if (bell) {
                            bell.classList.add('ring');
                            setTimeout(function () { bell.classList.remove('ring'); }, urgent ? 1600 : 1000);
                        }

                        setTimeout(function () { try { ctx.close(); } catch (err) {} }, urgent ? 1400 : 900);
                        played = true;
                    }
                } catch (e) {
                    console.warn('WebAudio no disponible, usando audio de respaldo', e);
                }

                if (!played) {
                    var fallback = document.getElementById('notifAudio');
                    if (fallback) {
                        try {
                            fallback.currentTime = 0;
                            fallback.volume = urgent ? 1 : 0.7;
                            fallback.play().catch(function (err) { console.warn('Audio fallback play failed', err); });
                        } catch (e) {
                            console.error('Fallback audio error', e);
                        }
                    }
                }
            }

            function requestNotificationPermission() {
                if (!('Notification' in window)) return;
                if (Notification.permission === 'default') {
                    Notification.requestPermission().then(function(permission) {
                        console.log('Permiso de notificaciones:', permission);
                    });
                }
            }

            function showBrowserNotification(diff, urgent) {
                if (!('Notification' in window) || Notification.permission !== 'granted') return;

                var title = urgent
                    ? 'Ticket urgente en FONDAS'
                    : (diff === 1 ? 'Nuevo ticket en FONDAS' : diff + ' nuevos tickets en FONDAS');
                var body = urgent
                    ? (diff === 1 ? 'Hay un ticket urgente que requiere atención.' : 'Hay ' + diff + ' tickets nuevos, al menos uno urgente.')
                    : (diff === 1 ? '1 ticket nuevo abierto. Haz clic para revisar.' : 'Hay ' + diff + ' tickets nuevos. Haz clic para revisar.');

                var options = {
                    body: body,
                    icon: 'img/logo3.png',
                    tag: urgent ? 'fondas-urgent-ticket' : 'fondas-new-ticket',
                    renotify: true,
                    requireInteraction: !!urgent
                };

                try {
                    var notification = new Notification(title, options);
                    notification.onclick = function () {
                        window.focus();
                        try { window.location.href = 'ver_tickets.php'; } catch (e) { console.warn(e); }
                        this.close();
                    };
                } catch (e) {
                    console.warn('Notification show failed', e);
                }

                if (navigator.vibrate) {
                    navigator.vibrate(urgent ? [300, 120, 300, 120, 300] : [200, 100, 200]);
                }
            }

            function showNewTicketAlert(diff, urgent) {
                var alertBox = $('#newTicketAlert');
                var title = urgent
                    ? '¡Ticket urgente disponible!'
                    : (diff === 1 ? '¡Nuevo ticket disponible!' : '¡' + diff + ' nuevos tickets!');
                var canShowDesktop = canNotify && ('Notification' in window) && Notification.permission === 'granted';

                alertBox.toggleClass('is-urgent', !!urgent);
                $('#newTicketTitle').text(title);
                $('#newTicketCountText').text(
                    urgent
                        ? (diff === 1 ? 'Hay 1 ticket urgente que requiere atención inmediata.' : 'Hay ' + diff + ' tickets nuevos, al menos uno urgente.')
                        : (diff === 1 ? 'Hay 1 nuevo ticket abierto.' : 'Hay ' + diff + ' nuevos tickets abiertos.')
                );
                $('#btnShowTickets').text(urgent ? 'Atender ahora' : 'Ver ahora');

                playChime(!!urgent);

                if (canShowDesktop) {
                    showBrowserNotification(diff, urgent);
                    alertBox.removeClass('show');
                } else {
                    alertBox.addClass('show');
                    var timeout = urgent ? 25000 : ((diff >= 5) ? 20000 : 12000);
                    setTimeout(function(){ alertBox.removeClass('show'); }, timeout);
                }

                // Refrescar solo la tabla (sin recargar la página ni perder filtros).
                setTimeout(function() {
                    resaltarPendiente = true;
                    table.ajax.reload(null, false);
                }, 1500);
            }

            function highlightNewRows() {
                $('#tablaTickets tbody tr').each(function() {
                    var statusText = $(this).find('td:nth-child(5) .status-pill').text().toUpperCase();
                    if (statusText.indexOf('ABIERTO') !== -1 || statusText.indexOf('URGENTE') !== -1) {
                        $(this).addClass('highlight-row');
                    }
                });
            }

            $('#btnShowTickets').on('click', function() {
                $('#newTicketAlert').removeClass('show');
                window.scrollTo({ top: 0, behavior: 'smooth' });
                highlightNewRows();
            });

            var lastOpenCount = <?php echo $openCount; ?>;
            var lastUrgentCount = <?php echo $conteoEstados['urgente']; ?>;
            var lastTicketId = <?php echo $ultimoTicketId; ?>;
            var sonidoActivo = localStorage.getItem('fondas.sonido') !== 'off';

            function actualizarBotonSonido() {
                var $btn = $('#btnSoundToggle');
                if (!$btn.length) return;
                $btn.attr('aria-pressed', sonidoActivo ? 'true' : 'false');
                $btn.find('i').attr('class', sonidoActivo ? 'fas fa-volume-high' : 'fas fa-volume-xmark');
                $btn.find('span').text(sonidoActivo ? 'Sonido' : 'Silenciado');
            }

            actualizarBotonSonido();
            $('#btnSoundToggle').on('click', function () {
                sonidoActivo = !sonidoActivo;
                localStorage.setItem('fondas.sonido', sonidoActivo ? 'on' : 'off');
                actualizarBotonSonido();
                if (sonidoActivo) playChime(false);
            });

            if (!canNotify) {
                $('#newTicketAlert').hide();
                $('#btnEnableNotifications').hide();
            }

            if (canNotify) {
                if ('Notification' in window) {
                    requestNotificationPermission();
                }

                var $btnNotify = $('#btnEnableNotifications');
                if (typeof Notification === 'undefined') {
                    $btnNotify.hide();
                } else {
                    if (Notification.permission === 'granted') {
                        $btnNotify.hide();
                    } else {
                        $btnNotify.show();
                    }
                }

                $btnNotify.on('click', function(e){
                    e.preventDefault();
                    requestNotificationPermission();
                    setTimeout(function(){ if (Notification.permission === 'granted') $btnNotify.hide(); }, 800);
                });

                function checkForNewTickets() {
                    fetch('ajax/check_new_tickets.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
                    }).then(function(resp){ return resp.json(); })
                    .then(function(data){
                        if (!data || typeof data.open !== 'number') return;

                        var hayNuevos = typeof data.last === 'number' && data.last > lastTicketId;
                        var hayUrgentesNuevos = typeof data.urgent === 'number' && data.urgent > lastUrgentCount;

                        if (hayNuevos || hayUrgentesNuevos) {
                            var diff = Math.max(1, data.open - lastOpenCount);
                            showNewTicketAlert(diff, hayUrgentesNuevos);
                        }

                        lastOpenCount = data.open;
                        lastUrgentCount = data.urgent || 0;
                        if (typeof data.last === 'number') {
                            lastTicketId = Math.max(lastTicketId, data.last);
                        }
                    }).catch(function(){ /* Ignorar errores temporales */ });
                }

                checkForNewTickets();
                setInterval(checkForNewTickets, 3000);
            }
        });
    </script>
    <script src="assets/theme/fondas-ui.js"></script>
    <audio id="notifAudio" preload="auto">
        <source src="assets/tono1.mp3" type="audio/mpeg">
    </audio>
</body>
</html>
