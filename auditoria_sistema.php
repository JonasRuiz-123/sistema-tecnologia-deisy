<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

require_login();

if (!is_jefatura()) {
    abort(403, 'Solo Gerente o Coordinador puede consultar la auditoría del sistema.');
}

$db = (new Database())->getConnection();
$user = current_user();
$nombre_usuario = (string) ($user['nombre'] ?? 'Usuario');

// Las tablas de auditoría se cargan bajo demanda desde
// ajax/auditoria_datatable.php (procesamiento en servidor), sin traer
// todos los registros a la página.
$totalTicketsAudit = 0;
$totalGeneralAudit = 0;
try {
    $totalTicketsAudit = (int) $db->query('SELECT COUNT(*) FROM auditoria_solicitudes')->fetchColumn();
    $totalGeneralAudit = (int) $db->query('SELECT COUNT(*) FROM auditoria_general')->fetchColumn();
} catch (Throwable $exception) {
    app_log('Error al contar auditoría', ['error' => $exception->getMessage()]);
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auditoría Forense - FONDAS</title>
    <link rel="stylesheet" href="assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 0;
        }

        .wrapper {
            max-width: 100%;
            margin: 0;
        }

        .cintillo-container {
            background: white;
            padding: 0;
            border-radius: 0;
            text-align: center;
        }

        .cintillo {
            width: 100%;
            height: 95px;
            object-fit: fill;
            display: block;
            margin: 0;
        }

        .container {
            background: white;
            padding: 25px 40px;
            border-radius: 0;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        h2 {
            color: #b71c1c;
            margin: 0;
            font-size: 24px;
        }

        .user-info {
            background: #fbe9e7;
            padding: 10px 15px;
            border-radius: 5px;
            border-left: 5px solid #b71c1c;
            font-size: 0.9em;
            margin-top: 10px;
            display: inline-block;
            color: #d84315;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            background: white;
        }

        th {
            background-color: #37474f;
            color: white;
            padding: 12px;
            text-align: left;
            font-size: 0.85em;
            text-transform: uppercase;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
            font-size: 13px;
        }

        .status-pill {
            padding: 4px 12px;
            border-radius: 15px;
            font-weight: bold;
            font-size: 11px;
            text-transform: uppercase;
            border: 1px solid;
            display: inline-block;
            min-width: 80px;
            text-align: center;
        }

        .abierto {
            background: #fffde7;
            color: #fbc02d;
            border-color: #fbc02d;
        }

        .proceso {
            background: #e1f5fe;
            color: #0288d1;
            border-color: #0288d1;
        }

        .cerrado {
            background: #f5f5f5;
            color: #9e9e9e;
            border-color: #bdbdbd;
        }

        .btn-regresar {
            background: #37474f;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 5px;
            font-weight: bold;
        }

        .info-secundaria {
            color: #777;
            font-size: 0.82em;
            display: block;
            margin-top: 3px;
        }

        .ip-address {
            font-family: monospace;
            background: #eceff1;
            padding: 2px 5px;
            border-radius: 3px;
            border: 1px solid #cfd8dc;
            color: #37474f;
        }

        /* Toolbar */
        .table-toolbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            background: #eceff1;
            padding: 15px 20px;
            border-radius: 8px;
            border: 1px solid #cfd8dc;
            margin-bottom: 20px;
            gap: 15px;
        }

        .search-box-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
        }

        .dataTables_wrapper .dataTables_filter {
            display: none;
        }

        .search-box-wrapper input {
            border: 2px solid #546e7a;
            border-radius: 20px;
            padding: 6px 15px;
            outline: none;
            font-family: inherit;
            width: 100%;
        }

        .btn-search {
            background: #455a64;
            color: white;
            border: none;
            padding: 7px 18px;
            border-radius: 20px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-search:hover {
            background: #263238;
        }

        .date-filters {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .date-filters label {
            font-weight: bold;
            color: #2e7d32;
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
        }

        .date-filters input[type="date"] {
            padding: 6px 12px;
            border: 1px solid #a5d6a7;
            border-radius: 6px;
            outline: none;
            color: #333;
            font-family: inherit;
        }

        .date-filters input[type="date"]:focus {
            border-color: #2e7d32;
            box-shadow: 0 0 5px rgba(46, 125, 50, 0.3);
        }

        .btn-clear {
            background: #fff;
            border: 1px solid #ccc;
            padding: 6px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            color: #555;
            transition: 0.2s;
        }

        .btn-clear:hover {
            background: #e0e0e0;
        }

        .btn-tab {
            background: transparent;
            border: none;
            padding: 10px 20px;
            font-size: 1.1em;
            font-weight: bold;
            color: #777;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.2s;
        }

        .btn-tab.active-tab {
            color: #2e7d32;
            border-bottom: 3px solid #2e7d32;
        }

        .btn-tab:hover:not(.active-tab) {
            color: #2e7d32;
            opacity: 0.8;
        }

        .bottom-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            padding: 6px 14px !important;
            margin-left: 4px;
            border: 1px solid #e0e0e0 !important;
            border-radius: 6px;
            cursor: pointer;
            color: #555 !important;
            text-decoration: none;
            background: white !important;
            font-size: 0.9em;
            transition: all 0.2s;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #37474f !important;
            color: white !important;
            border-color: #37474f !important;
            font-weight: bold;
        }

        /* Modal Estilos */
        .modal {
            display: none; 
            position: fixed; 
            z-index: 1000; 
            left: 0;
            top: 0;
            width: 100%; 
            height: 100%; 
            background-color: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: #fff;
            padding: 25px;
            border-radius: 8px;
            width: 800px;
            max-width: 95%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            position: relative;
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .modal-header {
            font-size: 1.2rem;
            font-weight: bold;
            color: #2e7d32;
            margin-bottom: 15px;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }

        .modal-close {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 1.5rem;
            cursor: pointer;
            color: #888;
        }

        .modal-close:hover {
            color: #d32f2f;
        }

        .modal-body p {
            margin: 8px 0;
            font-size: 0.95rem;
            color: #444;
        }

        .modal-body strong {
            color: #222;
        }
        
        .clickable-row {
            cursor: pointer;
            transition: background 0.2s;
        }
        .clickable-row:hover {
            background-color: #e8f5e9 !important;
        }

        @media (max-width: 768px) {
            .header-top {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .btn-regresar {
                width: 100%;
                text-align: center;
            }

            .date-filters {
                flex-direction: column;
                align-items: stretch;
                width: 100%;
            }

            .table-toolbar {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box-wrapper {
                flex-direction: column;
                align-items: stretch;
                width: 100%;
                gap: 10px;
            }

            .search-box-wrapper input {
                width: 100%;
            }

            .container {
                padding: 15px;
            }
        }
    </style>
    <!-- DataTables CSS -->
    <link rel="stylesheet" type="text/css" href="assets/vendor/datatables/jquery.dataTables.min.css">
    <style>
        /* ---- Auditoría forense: capa visual sobre el JS existente ---- */
        .btn-tab { border: 1px solid var(--f-line); background: #fff; color: var(--f-muted); }
        .btn-tab.active-tab {
            background: linear-gradient(135deg, var(--f-green-600), var(--f-green-800));
            border-color: var(--f-green-800);
            color: #fff;
            box-shadow: 0 8px 18px rgba(23, 114, 69, .2);
        }
        .btn-tab:hover:not(.active-tab) { border-color: var(--f-green-200); color: var(--f-green-700); transform: translateY(-1px); }

        .f-toolbar .f-search .f-input { padding-left: 38px; }

        /* Estados: conserva las clases que usa el JS (.abierto/.proceso/.cerrado) */
        .status-pill {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: .68rem;
            font-weight: 800;
            letter-spacing: .03em;
            text-transform: uppercase;
            border: 1px solid transparent;
            min-width: 74px;
            text-align: center;
        }
        .status-pill.abierto { background: #fff8e1; color: #8a6d00; border-color: #ffe08a; }
        .status-pill.proceso { background: var(--f-blue-soft); color: #0b5aa0; border-color: #bfdcfb; }
        .status-pill.cerrado { background: #eef2f0; color: #5c6f67; border-color: #d7e0dc; }

        .info-secundaria { display: block; margin-top: 3px; color: var(--f-muted); font-size: .78rem; }
        .ip-address {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 7px;
            background: #f1f5f3;
            border: 1px solid var(--f-line);
            color: var(--f-green-800);
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: .74rem;
        }

        .clickable-row { cursor: pointer; }
        .clickable-row:hover { background: var(--f-green-50) !important; }
        .clickable-row-gen { cursor: pointer; }

        /* Ajustes de la tabla dentro de su tarjeta */
        .f-table-wrap .dataTables_wrapper { padding-top: 4px; }
        .f-table-wrap .bottom-controls { padding: 0 16px 14px; margin-top: 6px; }
        .f-body .dataTables_wrapper .dataTables_paginate .paginate_button.current,
        .f-body .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: linear-gradient(135deg, var(--f-green-600), var(--f-green-800)) !important;
            border-color: var(--f-green-800) !important;
            color: #fff !important;
        }

        /* Modales: el JS controla display con jQuery */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 1080;
            background: rgba(7, 43, 25, .55);
            align-items: center;
            justify-content: center;
            padding: 18px;
            backdrop-filter: blur(2px);
        }
        .modal-content {
            position: relative;
            width: min(860px, 100%);
            max-height: 90vh;
            overflow-y: auto;
            background: #fff;
            border-radius: 18px;
            padding: 24px;
            box-shadow: var(--f-shadow-lg);
            animation: f-rise .25s ease both;
        }
        .modal-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--f-line);
            color: var(--f-green-800);
            font-size: 1.1rem;
            font-weight: 800;
        }
        .modal-close {
            position: absolute;
            top: 14px;
            right: 18px;
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            border-radius: 999px;
            color: var(--f-muted);
            font-size: 1.4rem;
            line-height: 1;
            cursor: pointer;
            transition: background var(--f-transition), color var(--f-transition);
        }
        .modal-close:hover { background: var(--f-red-soft); color: var(--f-red); }
        .modal-body p { margin: 8px 0; font-size: .92rem; color: var(--f-ink); }
        .modal-body strong { color: var(--f-green-900); }

        @media (max-width: 768px) {
            .f-toolbar .f-toolbar__group { width: 100%; }
            .modal-content { padding: 18px; }
        }
    </style>
</head>

<body class="f-body">
    <a class="f-skip-link" href="#contenido">Saltar al contenido</a>

<div class="f-shell">
    <div class="f-cintillo">
        <img src="img/logo3.png" alt="Banner FONDAS">
    </div>

    <header class="f-topbar">
        <div class="f-topbar__left">
            <a href="views/home_especialista.php" class="f-brand">
                <span class="f-brand__mark"><i class="fas fa-shield-halved" aria-hidden="true"></i></span>
                <span class="f-brand__text">
                    <span class="f-brand__title">Auditoría forense</span>
                    <span class="f-brand__subtitle">Trazabilidad de movimientos</span>
                </span>
            </a>
        </div>

        <div class="f-topbar__right">
            <span class="f-topbar__chip">
                <i class="fas fa-calendar-day" aria-hidden="true"></i>
                <span data-clock></span>
            </span>

            <div class="f-user-menu">
                <button type="button" class="f-user-menu__btn" aria-haspopup="true" aria-expanded="false">
                    <span class="f-avatar" aria-hidden="true"><?php echo e(mb_strtoupper(mb_substr($nombre_usuario, 0, 1, 'UTF-8'), 'UTF-8')); ?></span>
                    <span class="f-user-menu__name">
                        <small><?php echo e((string) ($user['rol'] ?? 'Especialista')); ?></small>
                        <strong><?php echo e($nombre_usuario); ?></strong>
                    </span>
                    <i class="fas fa-chevron-down" aria-hidden="true" style="font-size:.65rem;opacity:.75"></i>
                </button>
                <div class="f-user-menu__panel" role="menu">
                    <a href="views/home_especialista.php" role="menuitem"><i class="fas fa-house" aria-hidden="true"></i> Panel principal</a>
                    <a href="views/dashboard.php" role="menuitem"><i class="fas fa-chart-line" aria-hidden="true"></i> Estadísticas</a>
                    <a href="views/control_personal.php" role="menuitem"><i class="fas fa-users-gear" aria-hidden="true"></i> Control de personal</a>
                    <a href="manual.php" role="menuitem"><i class="fas fa-book-open" aria-hidden="true"></i> Manual de usuario</a>
                    <a href="mi_cuenta.php" role="menuitem"><i class="fas fa-user-shield" aria-hidden="true"></i> Mi cuenta</a>
                    <a href="logout.php" class="is-danger" role="menuitem"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Cerrar sesión</a>
                </div>
            </div>

            <a href="views/home_especialista.php" class="f-btn f-btn--ghost f-btn--sm">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> Volver
            </a>
        </div>
    </header>

    <main id="contenido" class="f-main f-main--wide">
        <div class="f-page-head">
            <div>
                <span class="f-eyebrow">Seguridad del sistema</span>
                <h1 class="f-page-title">Auditoría <span>forense</span></h1>
                <p class="f-page-subtitle">Consulta la trazabilidad de cada cambio de estado, los accesos y las operaciones realizadas sobre la base de datos.</p>
            </div>
            <span class="f-badge f-badge--neutral"><i class="fas fa-lock" aria-hidden="true"></i> Acceso exclusivo Jefatura</span>
        </div>

        <div class="f-stats">
            <div class="f-stat f-stat--blue">
                <div>
                    <p class="f-stat__label">Movimientos de tickets</p>
                    <p class="f-stat__value" data-countup="<?php echo $totalTicketsAudit; ?>"><?php echo $totalTicketsAudit; ?></p>
                    <p class="f-stat__hint">Cambios de estado registrados</p>
                </div>
                <span class="f-stat__icon"><i class="fas fa-ticket" aria-hidden="true"></i></span>
            </div>
            <div class="f-stat">
                <div>
                    <p class="f-stat__label">Eventos globales</p>
                    <p class="f-stat__value" data-countup="<?php echo $totalGeneralAudit; ?>"><?php echo $totalGeneralAudit; ?></p>
                    <p class="f-stat__hint">Accesos y operaciones de BD</p>
                </div>
                <span class="f-stat__icon"><i class="fas fa-database" aria-hidden="true"></i></span>
            </div>
        </div>

        <div class="f-chipbar f-mb-4" role="tablist" aria-label="Secciones de auditoría">
            <button id="btnTabTickets" class="f-chip btn-tab active-tab" type="button">
                <i class="fas fa-ticket" aria-hidden="true"></i> Historial de tickets
            </button>
            <button id="btnTabGeneral" class="f-chip btn-tab" type="button">
                <i class="fas fa-user-shield" aria-hidden="true"></i> Auditoría global
            </button>
        </div>

        <!-- TABLA DE TICKETS -->
        <div id="tabTickets">
            <div class="f-toolbar">
                <div class="f-toolbar__group">
                    <label class="f-toolbar__label" for="min_date"><i class="fas fa-calendar" aria-hidden="true"></i> Desde</label>
                    <input type="date" id="min_date" value="">
                    <label class="f-toolbar__label" for="max_date"><i class="fas fa-calendar-check" aria-hidden="true"></i> Hasta</label>
                    <input type="date" id="max_date" value="">
                    <button id="clear_dates" class="f-btn f-btn--light f-btn--sm" type="button">
                        <i class="fas fa-eraser" aria-hidden="true"></i> Limpiar filtro
                    </button>
                </div>
                <div class="f-toolbar__group">
                    <div class="f-search">
                        <i class="fas fa-search" aria-hidden="true"></i>
                        <input type="search" id="dt-custom-search" class="f-input" placeholder="Buscar por usuario, IP, dispositivo o ticket..." data-global-search>
                    </div>
                    <button id="btn-custom-search" class="f-btn f-btn--primary f-btn--sm" type="button">
                        <i class="fas fa-filter" aria-hidden="true"></i> Buscar
                    </button>
                </div>
            </div>

            <div class="f-table-wrap">
                <table id="tablaAuditoria" class="f-table">
                    <thead>
                        <tr>
                            <th style="width: 150px;">Fecha y hora</th>
                            <th>Acción realizada</th>
                            <th>Usuario (autor)</th>
                            <th>Metadatos de red</th>
                            <th>Ticket asociado</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            </div> <!-- End Tab Tickets -->

            <!-- TABLA GENERAL -->
            <div id="tabGeneral" style="display:none;">
                <div class="f-toolbar">
                    <div class="f-toolbar__group">
                        <label class="f-toolbar__label" for="min_date_gen"><i class="fas fa-calendar" aria-hidden="true"></i> Desde</label>
                        <input type="date" id="min_date_gen" value="">
                        <label class="f-toolbar__label" for="max_date_gen"><i class="fas fa-calendar-check" aria-hidden="true"></i> Hasta</label>
                        <input type="date" id="max_date_gen" value="">
                        <button id="clear_dates_gen" class="f-btn f-btn--light f-btn--sm" type="button">
                            <i class="fas fa-eraser" aria-hidden="true"></i> Limpiar filtro
                        </button>
                    </div>
                    <div class="f-toolbar__group">
                        <div class="f-search">
                            <i class="fas fa-search" aria-hidden="true"></i>
                            <input type="search" id="dt-gen-search" class="f-input" placeholder="Buscar movimientos globales, IPs, usuarios..." data-global-search>
                        </div>
                        <button id="btn-gen-search" class="f-btn f-btn--primary f-btn--sm" type="button">
                            <i class="fas fa-filter" aria-hidden="true"></i> Buscar registros
                        </button>
                    </div>
                </div>
                <div class="f-table-wrap">
                    <table id="tablaGeneral" class="f-table">
                        <thead>
                            <tr>
                                <th style="width: 150px;">Fecha y hora</th>
                                <th>Tipo de movimiento</th>
                                <th>Descripción</th>
                                <th>Usuario</th>
                                <th>IP / Origen</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div> <!-- End Tab General -->
    </main>

    <!-- Modal para Auditoría Global -->
    <div id="globalModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" id="closeGlobalModal">&times;</span>
            <div class="modal-header">
                <i class="fas fa-circle-info" aria-hidden="true"></i> Detalle de movimiento global
            </div>
            <div class="modal-body">
                <div class="info-highlight" style="background-color: #eaf4ff; border-left: 5px solid #0288d1; padding:15px; border-radius:12px; margin-bottom:20px;">
                    <p style="margin:5px 0;"><strong>Tipo de movimiento:</strong> <span id="modGenTipo" class="status-pill" style="background:#0288d1; color:white; border-color:#0288d1; padding:4px 10px;"></span></p>
                    <p style="margin:5px 0;"><strong>Fecha y hora:</strong> <span id="modGenFecha"></span></p>
                    <p style="margin:5px 0;"><strong>Usuario responsable:</strong> <span id="modGenUsuario"></span></p>
                    <p style="margin:5px 0;"><strong>Dirección IP:</strong> <span id="modGenIp"></span></p>
                </div>

                <h4 style="color:var(--f-green-800); font-size:1.05rem; margin-bottom:10px;">Descripción detallada</h4>
                <div style="background: #f6f9f7; padding: 15px; border-radius: 12px; border: 1px solid var(--f-line);">
                    <p id="modGenDesc" style="margin: 0; color: var(--f-ink); word-break: break-word; line-height:1.5;"></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Detalles -->
    <div id="ticketModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" id="closeModal">&times;</span>
            <div class="modal-header">
                <i class="fas fa-history me-2"></i> Historial Completo - Ticket #<span id="modalTicketId"></span>
            </div>
            <div class="modal-body">
                <div style="background:#e3f2fd; padding:15px; border-radius:6px; border-left:4px solid #0288d1; margin-bottom: 15px;">
                    <strong style="color:#0288d1; display:block; margin-bottom:10px; font-size:1.1em;"><i class="fas fa-info-circle me-1"></i> Información del Movimiento Seleccionado:</strong>
                    <div style="display: flex; flex-wrap: wrap; gap: 15px; font-size: 0.95em; color: #333;">
                        <div style="flex: 1 1 45%;"><strong style="color:#0288d1;">Fecha:</strong> <span id="modalFecha"></span></div>
                        <div style="flex: 1 1 45%;"><strong style="color:#0288d1;">Autor:</strong> <span id="modalAutor"></span></div>
                        <div style="flex: 1 1 45%;"><strong style="color:#0288d1;">IP/Dispositivo:</strong> <span id="modalIp"></span></div>
                        <div style="flex: 1 1 45%;"><strong style="color:#0288d1;">Acción Realizada:</strong> <span id="modalAccion"></span></div>
                    </div>
                </div>

                <div style="background:#f9f9f9; padding:15px; border-radius:6px; border-left:4px solid #2e7d32; margin-bottom: 20px;">
                    <strong style="color:#2e7d32; display:block; margin-bottom:5px;">Detalle del Reporte Original:</strong>
                    <span id="modalDetalle" style="color:#444; font-size:0.95em;"></span>
                </div>
                
                <h4 style="color:#1b5e20; margin-bottom: 10px; font-size: 1.1em; border-bottom: 1px solid #ccc; padding-bottom: 5px;">Movimientos Registrados</h4>
                <div id="modalHistoryContainer">
                    <!-- Aquí se inyectará el historial en formato de tabla -->
                </div>
            </div>
        </div>
    </div>

    <footer class="f-footer">
        <strong>FONDAS</strong> · Fondo para el Desarrollo Agrario Socialista (Venezuela)<br>
        Desarrollado por el Departamento de Tecnología e Información © 2026
    </footer>
</div> <!-- /f-shell -->

    <script src="assets/vendor/jquery/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" charset="utf8" src="assets/vendor/datatables/jquery.dataTables.min.js"></script>
    <script>
        // Las tablas se alimentan desde ajax/auditoria_datatable.php.
        function createServerTable(selector, tabla, columns, createdRow) {
            return $(selector).DataTable({
                "dom": 't<"bottom-controls"ip>',
                "language": {
                    "sProcessing": "Cargando registros...",
                    "sInfo": "Mostrando del _START_ al _END_ de _TOTAL_ registros",
                    "sInfoEmpty": "Mostrando 0 registros",
                    "sZeroRecords": "No hay movimientos registrados",
                    "sInfoFiltered": "(filtrado de _MAX_ registros en total)",
                    "oPaginate": { "sNext": "Siguiente", "sPrevious": "Anterior" }
                },
                "pageLength": 15,
                "lengthChange": false,
                "ordering": false,
                "processing": true,
                "serverSide": true,
                "searchDelay": 350,
                "ajax": {
                    "url": "ajax/auditoria_datatable.php",
                    "type": "GET",
                    "data": function (d) {
                        d.tabla = tabla;
                        if (tabla === 'general') {
                            d.desde = $('#min_date_gen').val();
                            d.hasta = $('#max_date_gen').val();
                        } else {
                            d.desde = $('#min_date').val();
                            d.hasta = $('#max_date').val();
                        }
                    }
                },
                "columns": columns,
                "createdRow": createdRow
            });
        }

        $(document).ready(function () {
            var table = createServerTable('#tablaAuditoria', 'tickets', [
                { data: 'cells.0' },
                { data: 'cells.1' },
                { data: 'cells.2' },
                { data: 'cells.3' },
                { data: 'cells.4' }
            ], function (tr, data) {
                tr.classList.add('clickable-row');
                tr.setAttribute('data-ticket', data.ticket);
                tr.setAttribute('data-detalle', data.detalle);
                tr.setAttribute('data-fecha', data.fecha);
                tr.setAttribute('data-autor', data.autor);
                tr.setAttribute('data-ip', data.ip);
            });

            $('#dt-custom-search').on('input', function () {
                table.search(this.value).draw();
            });
            $('#dt-custom-search').on('keypress', function (e) {
                if (e.which == 13) { table.search(this.value).draw(); }
            });

            $('#btn-custom-search').on('click', function (e) {
                e.preventDefault();
                table.search($('#dt-custom-search').val()).draw();
            });

            $('#min_date, #max_date').on('change', function () {
                table.ajax.reload();
            });

            $('#clear_dates').on('click', function () {
                $('#min_date').val('');
                $('#max_date').val('');
                $('#dt-custom-search').val('');
                table.search('').ajax.reload();
            });

            // Lógica del Modal
            $('#tablaAuditoria tbody').on('click', '.clickable-row', function() {
                var ticket = $(this).data('ticket');
                var detalle = $(this).data('detalle');
                var fecha = $(this).data('fecha');
                var autor = $(this).data('autor');
                var ip = $(this).data('ip');
                var accion_ant = $(this).closest('tr').find('.status-pill').eq(0).prop('outerHTML');
                var accion_nue = $(this).closest('tr').find('.status-pill').eq(1).prop('outerHTML');
                var accion = accion_ant + ' ➔ ' + accion_nue;

                $('#modalTicketId').text(ticket);
                $('#modalDetalle').text(detalle);
                $('#modalFecha').text(fecha);
                $('#modalAutor').text(autor);
                $('#modalIp').text(ip);
                $('#modalAccion').html(accion);

                // Historial del ticket cargado bajo demanda (sin incrustar todo en la página).
                $('#modalHistoryContainer').html('<p style="padding:15px; text-align:center; color:#777;">Cargando historial…</p>');

                fetch('ajax/ticket_history.php?id=' + encodeURIComponent(ticket), { headers: { 'Accept': 'application/json' } })
                    .then(function (resp) { return resp.json(); })
                    .then(function (data) {
                        $('#modalHistoryContainer').html(data.html || '<p style="padding:15px; text-align:center; color:#777;">No hay historial disponible para este ticket.</p>');
                    })
                    .catch(function () {
                        $('#modalHistoryContainer').html('<p style="padding:15px; text-align:center; color:#b71c1c;">No se pudo cargar el historial.</p>');
                    });

                $('#ticketModal').css('display', 'flex');
            });

            $('#closeModal').on('click', function() {
                $('#ticketModal').css('display', 'none');
            });

            $(window).on('click', function(e) {
                if ($(e.target).is('#ticketModal')) {
                    $('#ticketModal').css('display', 'none');
                }
            });

            // Lógica de Tabs
            $('#btnTabTickets').on('click', function() {
                $('.btn-tab').removeClass('active-tab');
                $(this).addClass('active-tab');
                $('#tabGeneral').hide();
                $('#tabTickets').fadeIn();
            });

            $('#btnTabGeneral').on('click', function() {
                $('.btn-tab').removeClass('active-tab');
                $(this).addClass('active-tab');
                $('#tabTickets').hide();
                $('#tabGeneral').fadeIn();
                tableGen.columns.adjust(); // Reajustar anchos al mostrar
            });

            // Inicializar DataTable para Auditoría General
            var tableGen = createServerTable('#tablaGeneral', 'general', [
                { data: 'cells.0' },
                { data: 'cells.1' },
                { data: 'cells.2' },
                { data: 'cells.3' },
                { data: 'cells.4' }
            ], function (tr, data) {
                tr.classList.add('clickable-row-gen');
                tr.style.cursor = 'pointer';
                tr.setAttribute('data-fecha', data.fecha);
                tr.setAttribute('data-tipo', data.tipo);
                tr.setAttribute('data-desc', data.desc);
                tr.setAttribute('data-usuario', data.usuario);
                tr.setAttribute('data-ip', data.ip);
            });

            $('#dt-gen-search').on('input', function () {
                tableGen.search(this.value).draw();
            });
            $('#dt-gen-search').on('keypress', function (e) {
                if (e.which == 13) { tableGen.search(this.value).draw(); }
            });

            $('#btn-gen-search').on('click', function (e) {
                e.preventDefault();
                tableGen.search($('#dt-gen-search').val()).draw();
            });

            $('#min_date_gen, #max_date_gen').on('change', function () {
                tableGen.ajax.reload();
            });

            $('#clear_dates_gen').on('click', function () {
                $('#min_date_gen').val('');
                $('#max_date_gen').val('');
                $('#dt-gen-search').val('');
                tableGen.search('').ajax.reload();
            });

            // Lógica Modal Global
            $('#tablaGeneral tbody').on('click', '.clickable-row-gen', function() {
                $('#modGenFecha').text($(this).data('fecha'));
                $('#modGenTipo').text($(this).data('tipo'));
                $('#modGenUsuario').text($(this).data('usuario'));
                $('#modGenIp').text($(this).data('ip'));
                $('#modGenDesc').text($(this).data('desc'));
                $('#globalModal').css('display', 'flex');
            });

            $('#closeGlobalModal').on('click', function() {
                $('#globalModal').css('display', 'none');
            });

            $(window).on('click', function(e) {
                if ($(e.target).is('#globalModal')) {
                    $('#globalModal').css('display', 'none');
                }
            });
        });
    </script>
    <script src="assets/theme/fondas-ui.js"></script>
</body>

</html>