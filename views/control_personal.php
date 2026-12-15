<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/database.php';

require_login();

if (!is_staff()) {
    abort(403, 'No tiene permisos para acceder al control de personal.');
}

$db = (new Database())->getConnection();

$user = current_user();
$id_logueado = (int) $user['id'];
$rol_logueado = (string) $user['rol'];
$nombre_usuario_logueado = (string) $user['nombre'];
$es_jefatura = is_jefatura();
$raizApp = dirname(__DIR__);

// CONSULTA DE ESPECIALISTAS SEGUN ROL
if ($es_jefatura) {
    $query = "SELECT * FROM especialista ORDER BY rol ASC, especialista ASC";
    $stmt = $db->prepare($query);
} else {
    $query = "SELECT * FROM especialista WHERE id = :id_user LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id_user', $id_logueado, PDO::PARAM_INT);
}
$stmt->execute();
$especialistas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Cuentas de solicitantes (solo visibles para la jefatura).
$solicitantes = [];
if ($es_jefatura) {
    $solicitantes = $db->query(
        'SELECT ci, nombre, ubicacion, extension
         FROM solicitante
         ORDER BY nombre ASC'
    )->fetchAll(PDO::FETCH_ASSOC);
}

// Catalogo de areas de atencion (solo jefatura).
$areas = [];
if ($es_jefatura) {
    try {
        $areas = $db->query(
            'SELECT id, nombre, especialidad, activa FROM area ORDER BY activa DESC, nombre ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $exception) {
        app_log('No se pudo cargar el catálogo de áreas', ['error' => $exception->getMessage()]);
    }
}

// LOGICA PARA ESTADISTICAS Y LISTADO DE MODALES
$conteo_estatus = [];
$lista_activos = [];
$lista_ausentes = [];

foreach ($especialistas as $e) {
    $estatus = $e['disponibilidad'] ?? 'Inactivo';
    $conteo_estatus[$estatus] = ($conteo_estatus[$estatus] ?? 0) + 1;

    $datos_p = [
        'nombre' => $e['especialista'],
        'area' => $e['area_especifica'],
        'estatus' => $estatus,
    ];
    if ($estatus === 'Activo') {
        $lista_activos[] = $datos_p;
    } else {
        $lista_ausentes[] = $datos_p;
    }
}

// CONSULTA DE HISTORIAL (Solo para la jefatura)
$historial_asistencia = [];
if ($es_jefatura) {
    $sql_historial = "SELECT h.*, e.especialista, h.fecha_inicio, h.fecha_fin_permiso
                      FROM asistencia_historico h
                      JOIN especialista e ON h.id_especialista = e.id
                      ORDER BY h.id DESC LIMIT 20";
    $stmt_h = $db->prepare($sql_historial);
    $stmt_h->execute();
    $historial_asistencia = $stmt_h->fetchAll(PDO::FETCH_ASSOC);
}

// Areas sugeridas para el formulario de alta/edicion.
$areasSugeridas = array_values(array_unique(array_merge(
    array_values(area_specialty_map()),
    ['Gerente', 'Coordinadora', 'Analista', 'General', 'Soporte Técnico']
)));

/*Devuelve la ruta web de la fotografía del especialista. Prioriza la columna foto y conserva compatibilidad con img/usuarios/{id}.jpg */
function foto_especialista(array $row, string $raizApp): string
{
    $id = (int) ($row['id'] ?? 0);
    $fotoDb = trim((string) ($row['foto'] ?? ''));

    if ($fotoDb !== '' && preg_match('#^img/usuarios/[A-Za-z0-9._-]+$#', $fotoDb)) {
        $archivo = $raizApp . '/' . $fotoDb;
        if (is_file($archivo)) {
            return '../' . $fotoDb . '?v=' . filemtime($archivo);
        }
    }

    $legacy = $raizApp . '/img/usuarios/' . $id . '.jpg';
    if ($id > 0 && is_file($legacy)) {
        return '../img/usuarios/' . $id . '.jpg?v=' . filemtime($legacy);
    }

    return '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Control de Personal | FONDAS</title>
    <link href="../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
    <style>
        /* ---- Control de personal: estilos propios (sin logica) ---- */
        .cp-summary__body { display: flex; flex-direction: column; gap: 12px; }
        .cp-stat {
            display: flex; align-items: center; gap: 14px; width: 100%;
            padding: 14px 16px; border: 1px solid var(--f-line);
            border-radius: 14px; background: #fff; text-align: left;
            cursor: pointer; font-family: inherit;
            transition: transform var(--f-transition), box-shadow var(--f-transition), border-color var(--f-transition);
        }
        .cp-stat:hover { transform: translateY(-2px); box-shadow: var(--f-shadow-sm); border-color: var(--f-green-200); }
        .cp-stat__icon {
            width: 42px; height: 42px; flex: 0 0 42px; display: grid; place-items: center;
            border-radius: 12px; background: var(--f-green-50); color: var(--f-green-700); font-size: 1.05rem;
        }
        .cp-stat--online .cp-stat__icon { background: #e8f7ee; color: #0f6b3a; }
        .cp-stat--absent .cp-stat__icon { background: var(--f-gold-soft); color: #9a7400; }
        .cp-stat--new .cp-stat__icon { background: var(--f-blue-soft); color: var(--f-blue); }
        .cp-stat--log .cp-stat__icon { background: #f3edff; color: #6f42c1; }
        .cp-stat__text { display: flex; flex-direction: column; line-height: 1.25; min-width: 0; }
        .cp-stat__text small { color: var(--f-muted); font-size: .66rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
        .cp-stat__text strong { color: var(--f-ink); font-size: 1.35rem; font-weight: 800; }
        .cp-stat__text .cp-stat__link { color: var(--f-green-700); font-size: .84rem; font-weight: 800; }

        .cp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 18px; }

        .cp-person {
            display: flex; flex-direction: column; height: 100%;
            padding: 20px; background: #fff; border: 1px solid var(--f-line);
            border-top: 6px solid var(--f-line-strong);
            border-radius: var(--f-radius); box-shadow: var(--f-shadow-xs);
            text-align: center;
            transition: transform var(--f-transition), box-shadow var(--f-transition);
        }
        .cp-person:hover { transform: translateY(-4px); box-shadow: var(--f-shadow); }
        .cp-person.franja-soporte { border-top-color: #28a745; }
        .cp-person.franja-desarrollo { border-top-color: var(--f-blue); }
        .cp-person.franja-infraestructura { border-top-color: #9b51e0; }
        .cp-person.franja-gerencia { border-top-color: var(--f-gold); }

        .cp-person__top { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 12px; }
        .cp-person__tags { display: flex; flex-wrap: wrap; gap: 6px; }
        .cp-person__state { display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; color: var(--f-muted); font-size: .74rem; font-weight: 700; }
        .status-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }

        .cp-person__photo { width: 96px; height: 96px; margin: 4px auto 12px; }
        .user-photo { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; border: 3px solid #fff; box-shadow: 0 2px 10px rgba(7, 43, 25, .12); }
        .no-photo-icon { font-size: 96px; line-height: 96px; color: #dbe7e0; }

        .cp-person__name { margin: 0 0 4px; font-size: 1.02rem; font-weight: 800; color: var(--f-ink); }
        .cp-person__area { display: inline-block; margin: 0 0 8px; padding: 3px 10px; border-radius: 999px; background: var(--f-green-50); color: var(--f-green-700); font-size: .72rem; font-weight: 700; }
        .cp-person__meta { margin: 0 0 8px; color: var(--f-muted); font-size: .75rem; }
        .cp-person__meta strong { color: var(--f-ink); }
        .cp-person__contact { min-height: 42px; margin-bottom: 14px; color: var(--f-muted); font-size: .78rem; }
        .cp-person__contact div { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .cp-person__contact i { color: var(--f-green-600); }
        .cp-person__actions { display: grid; gap: 8px; margin-top: auto; }
        .cp-person__readonly { margin: auto 0 0; color: var(--f-muted); font-size: .8rem; }

        .f-toolbar .f-search .f-input { padding-left: 38px; }
        .f-toolbar select.f-select {
            background-color: #fff;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%23177245' d='M1.4 1.4 6 6l4.6-4.6L12 2.8 6 8.8 0 2.8z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 32px;
            appearance: none;
        }

        .form-section-title { font-size: .75rem; letter-spacing: .06em; text-transform: uppercase; color: var(--f-muted); font-weight: 800; }
        .avatar-preview { width: 84px; height: 84px; border-radius: 50%; object-fit: cover; border: 3px solid var(--f-line); background: #f8faf9; }
        .modal-content { border-radius: 18px; border: 0; }
        .modal-header { border-radius: 18px 18px 0 0; }

        @media (max-width: 991.98px) {
            .cp-summary__body { flex-direction: row; flex-wrap: wrap; }
            .cp-stat { flex: 1 1 200px; }
        }
    </style>
</head>
<body class="f-body">
    <a class="f-skip-link" href="#contenido">Saltar al contenido</a>


<div class="f-shell">
    <div class="f-cintillo">
        <img src="../img/logo3.png" alt="Banner FONDAS">
    </div>

    <header class="f-topbar">
        <div class="f-topbar__left">
            <a href="home_especialista.php" class="f-brand">
                <span class="f-brand__mark"><i class="fas fa-users-gear" aria-hidden="true"></i></span>
                <span class="f-brand__text">
                    <span class="f-brand__title">Control de personal</span>
                    <span class="f-brand__subtitle">Asistencia y disponibilidad</span>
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
                    <span class="f-avatar" aria-hidden="true"><?php echo e(mb_strtoupper(mb_substr($nombre_usuario_logueado, 0, 1, 'UTF-8'), 'UTF-8')); ?></span>
                    <span class="f-user-menu__name">
                        <small><?php echo e($rol_logueado); ?></small>
                        <strong><?php echo e($nombre_usuario_logueado); ?></strong>
                    </span>
                    <i class="fas fa-chevron-down" aria-hidden="true" style="font-size:.65rem;opacity:.75"></i>
                </button>
                <div class="f-user-menu__panel" role="menu">
                    <a href="home_especialista.php" role="menuitem"><i class="fas fa-house" aria-hidden="true"></i> Panel principal</a>
                    <a href="../ver_tickets.php" role="menuitem"><i class="fas fa-ticket" aria-hidden="true"></i> Gestión de tickets</a>
                    <?php if ($es_jefatura): ?>
                        <a href="dashboard.php" role="menuitem"><i class="fas fa-chart-line" aria-hidden="true"></i> Estadísticas</a>
                        <a href="../auditoria_sistema.php" role="menuitem"><i class="fas fa-shield-halved" aria-hidden="true"></i> Auditoría forense</a>
                    <?php endif; ?>
                    <a href="../manual.php" role="menuitem"><i class="fas fa-book-open" aria-hidden="true"></i> Manual de usuario</a>
                    <a href="../mi_cuenta.php" role="menuitem"><i class="fas fa-user-shield" aria-hidden="true"></i> Mi cuenta</a>
                    <a href="../logout.php" class="is-danger" role="menuitem"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Cerrar sesión</a>
                </div>
            </div>

            <a href="home_especialista.php" class="f-btn f-btn--ghost f-btn--sm">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> Volver
            </a>
        </div>
    </header>

<datalist id="areasPersonal">
    <?php foreach ($areasSugeridas as $areaSugerida): ?>
        <option value="<?php echo e($areaSugerida); ?>"></option>
    <?php endforeach; ?>
</datalist>

    <main id="contenido" class="f-main f-main--wide">

        <?php foreach (flashes() as $flash): ?>
            <?php
            $tipoFlash = $flash['type'] ?? 'success';
            $claseFlash = in_array($tipoFlash, ['success', 'warning', 'danger'], true) ? 'f-alert--' . $tipoFlash : 'f-alert--info';
            $iconoFlash = $tipoFlash === 'success' ? 'fa-circle-check' : ($tipoFlash === 'warning' ? 'fa-triangle-exclamation' : 'fa-circle-exclamation');
            ?>
            <div class="f-alert <?php echo $claseFlash; ?>" role="alert">
                <i class="fas <?php echo $iconoFlash; ?>" aria-hidden="true"></i>
                <p><?php echo e($flash['message']); ?></p>
            </div>
        <?php endforeach; ?>

        <div class="f-page-head">
            <div>
                <span class="f-eyebrow">Talento humano</span>
                <h1 class="f-page-title">Control de <span>personal</span></h1>
                <p class="f-page-subtitle">Consulta la disponibilidad del equipo, actualiza el estatus y administra las fichas del personal.</p>
            </div>
            <?php if ($es_jefatura): ?>
                <div class="f-toolbar__group">
                    <a href="#solicitantes" class="f-btn f-btn--light">
                        <i class="fas fa-user-graduate" aria-hidden="true"></i> Solicitantes
                    </a>
                    <button type="button" class="f-btn f-btn--primary" data-bs-toggle="modal" data-bs-target="#modalNuevoEspecialista">
                        <i class="fas fa-user-plus" aria-hidden="true"></i> Añadir especialista
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <div class="row g-4">
            <aside class="col-lg-3">
                <div class="f-card">
                    <div class="f-card__header">
                        <h2 class="f-card__title"><i class="fas fa-chart-simple" aria-hidden="true"></i> Resumen operativo</h2>
                    </div>
                    <div class="f-card__body cp-summary__body">
                        <button type="button" class="cp-stat cp-stat--online" data-bs-toggle="modal" data-bs-target="#modalActivos">
                            <span class="cp-stat__icon"><i class="fas fa-user-check" aria-hidden="true"></i></span>
                            <span class="cp-stat__text">
                                <small>En línea</small>
                                <strong data-countup="<?php echo (int) ($conteo_estatus['Activo'] ?? 0); ?>"><?php echo (int) ($conteo_estatus['Activo'] ?? 0); ?></strong>
                            </span>
                        </button>

                        <button type="button" class="cp-stat cp-stat--absent" data-bs-toggle="modal" data-bs-target="#modalAusentes">
                            <span class="cp-stat__icon"><i class="fas fa-user-clock" aria-hidden="true"></i></span>
                            <span class="cp-stat__text">
                                <small>Ausencias</small>
                                <strong data-countup="<?php echo (int) (count($especialistas) - ($conteo_estatus['Activo'] ?? 0)); ?>"><?php echo (int) (count($especialistas) - ($conteo_estatus['Activo'] ?? 0)); ?></strong>
                            </span>
                        </button>

                        <?php if ($es_jefatura): ?>
                            <button type="button" class="cp-stat cp-stat--new" data-bs-toggle="modal" data-bs-target="#modalNuevoEspecialista">
                                <span class="cp-stat__icon"><i class="fas fa-user-plus" aria-hidden="true"></i></span>
                                <span class="cp-stat__text">
                                    <small>Personal</small>
                                    <span class="cp-stat__link">Añadir especialista</span>
                                </span>
                            </button>

                            <button type="button" class="cp-stat cp-stat--log" data-bs-toggle="modal" data-bs-target="#modalHistorial">
                                <span class="cp-stat__icon"><i class="fas fa-history" aria-hidden="true"></i></span>
                                <span class="cp-stat__text">
                                    <small>Bitácora</small>
                                    <span class="cp-stat__link">Movimientos recientes</span>
                                </span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>

            <div class="col-lg-9">
                <?php if ($es_jefatura): ?>
                <div class="f-toolbar">
                    <div class="f-toolbar__group">
                        <div class="f-search">
                            <i class="fas fa-search" aria-hidden="true"></i>
                            <input type="search" id="filtroTextoPersonal" class="f-input" placeholder="Buscar por nombre, cédula o área..." aria-label="Buscar personal">
                        </div>
                        <select id="filtroRolPersonal" class="f-select" aria-label="Filtrar por rol" style="max-width:170px">
                            <option value="">Todos los roles</option>
                            <option value="Gerente">Gerente</option>
                            <option value="Coordinador">Coordinador</option>
                            <option value="Tecnico">Técnico</option>
                        </select>
                        <select id="filtroEstadoPersonal" class="f-select" aria-label="Filtrar por estatus" style="max-width:210px">
                            <option value="">Todos los estatus</option>
                            <option value="Activo">En línea (Activo)</option>
                            <option value="Ausente">Inactivo / Permiso / Reposo</option>
                        </select>
                    </div>
                    <div class="f-toolbar__group">
                        <span class="f-badge f-badge--success"><i class="fas fa-users" aria-hidden="true"></i> <span id="contadorPersonal"><?php echo count($especialistas); ?></span> especialistas</span>
                    </div>
                </div>
                <?php endif; ?>

            <div id="gridPersonal" class="cp-grid">
                <?php foreach ($especialistas as $row):
                    $id = (int) $row['id'];
                    $estado = $row['disponibilidad'] ?? 'Sin Registro';
                    $estatusCuenta = (string) ($row['estatus_cuenta'] ?? 'Activo');
                    $area_raw = strtoupper($row['area_especifica'] ?? '');
                    $rol_fila = (string) ($row['rol'] ?? 'Tecnico');
                    $esJefaturaFila = in_array($rol_fila, ['Gerente', 'Coordinador'], true);

                    $clase_area = '';
                    if (strpos($area_raw, 'SOPORTE') !== false) $clase_area = 'franja-soporte';
                    elseif (strpos($area_raw, 'DESARROLLO') !== false) $clase_area = 'franja-desarrollo';
                    elseif (strpos($area_raw, 'INFRAESTRUCTURA') !== false) $clase_area = 'franja-infraestructura';
                    elseif ($esJefaturaFila) $clase_area = 'franja-gerencia';

                    $color_estado = ($estado == 'Activo') ? '#28a745' : (($estado == 'Inactivo') ? '#dc3545' : '#ffc107');
                    $ruta_foto = foto_especialista($row, $raizApp);
                    $puede_gestionar = $es_jefatura || $id === $id_logueado;
                    $textoBusqueda = mb_strtolower(trim(($row['especialista'] ?? '') . ' ' . ($row['ci'] ?? '') . ' ' . ($row['area_especifica'] ?? '')), 'UTF-8');
                ?>
                <div class="tarjeta-especialista"
                     data-search="<?php echo e($textoBusqueda); ?>"
                     data-rol="<?php echo e($rol_fila); ?>"
                     data-estado="<?php echo $estado === 'Activo' ? 'Activo' : 'Ausente'; ?>">
                    <article class="cp-person <?php echo $clase_area; ?>">
                        <div class="cp-person__top">
                            <div class="cp-person__tags">
                                <span class="f-badge <?php echo $esJefaturaFila ? 'f-badge--gold' : 'f-badge--neutral'; ?>">
                                    <?php echo e($rol_fila); ?>
                                </span>
                                <?php if ($estatusCuenta !== 'Activo'): ?>
                                    <span class="f-badge <?php echo $estatusCuenta === 'Bloqueado' ? 'f-badge--urgente' : 'f-badge--neutral'; ?>">
                                        Cuenta <?php echo e($estatusCuenta); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <span class="cp-person__state">
                                <span class="status-dot" style="background-color: <?php echo $color_estado; ?>;"></span>
                                <?php echo e($estado); ?>
                            </span>
                        </div>

                        <div class="cp-person__photo">
                            <?php if ($ruta_foto !== ''): ?>
                                <img src="<?php echo e($ruta_foto); ?>" class="user-photo" alt="Foto de <?php echo e($row['especialista']); ?>">
                            <?php else: ?>
                                <i class="fas fa-user-circle no-photo-icon" aria-hidden="true"></i>
                            <?php endif; ?>
                        </div>

                        <h3 class="cp-person__name"><?php echo e($row['especialista']); ?></h3>
                        <div><span class="cp-person__area"><?php echo e($row['area_especifica']); ?></span></div>

                        <?php if ($es_jefatura && !empty($row['ci'])): ?>
                            <p class="cp-person__meta"><strong>CI:</strong> <?php echo e($row['ci']); ?> · <strong>ID:</strong> #<?php echo $id; ?></p>
                        <?php endif; ?>

                        <div class="cp-person__contact">
                            <?php if (!empty($row['celular'])): ?>
                                <div><i class="fas fa-mobile-alt" aria-hidden="true"></i> <?php echo e($row['celular']); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($row['correo'])): ?>
                                <div title="<?php echo e($row['correo']); ?>"><i class="fas fa-envelope" aria-hidden="true"></i> <?php echo e($row['correo']); ?></div>
                            <?php endif; ?>
                            <?php if (empty($row['celular']) && empty($row['correo'])): ?>
                                <div class="fst-italic">Sin datos de contacto</div>
                            <?php endif; ?>
                        </div>

                        <?php if ($puede_gestionar): ?>
                            <div class="cp-person__actions">
                                <button type="button" class="f-btn f-btn--primary f-btn--sm f-btn--block"
                                        data-bs-toggle="modal" data-bs-target="#gestionar<?php echo $id; ?>">
                                    <i class="fas fa-clock" aria-hidden="true"></i> Actualizar estado
                                </button>
                                <?php if ($es_jefatura): ?>
                                    <button type="button" class="f-btn f-btn--light f-btn--sm f-btn--block"
                                            data-bs-toggle="modal" data-bs-target="#editar<?php echo $id; ?>">
                                        <i class="fas fa-user-pen" aria-hidden="true"></i> Editar ficha
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <p class="cp-person__readonly">Solo lectura</p>
                        <?php endif; ?>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>
            </div>
        </div>

        <?php if ($es_jefatura): ?>
        <section class="f-card f-mt-4" id="solicitantes">
            <div class="f-card__header">
                <h2 class="f-card__title"><i class="fas fa-user-graduate" aria-hidden="true"></i> Cuentas de solicitantes</h2>
                <span class="f-badge f-badge--neutral"><i class="fas fa-users" aria-hidden="true"></i> <span id="contadorSolicitantes"><?php echo count($solicitantes); ?></span> cuentas</span>
            </div>
            <div class="f-card__body">
                <div class="f-toolbar">
                    <div class="f-toolbar__group">
                        <div class="f-search">
                            <i class="fas fa-search" aria-hidden="true"></i>
                            <input type="search" id="filtroSolicitantes" class="f-input" placeholder="Buscar por nombre, cédula, ubicación o extensión..." aria-label="Buscar solicitantes">
                        </div>
                    </div>
                    <div class="f-toolbar__group">
                        <span class="f-hint" style="margin:0">Solo Gerente o Coordinador puede administrar estas cuentas.</span>
                    </div>
                </div>

                <div class="f-table-wrap">
                    <table class="f-table" id="tablaSolicitantes">
                        <thead>
                            <tr>
                                <th>Cédula</th>
                                <th>Nombre</th>
                                <th>Ubicación</th>
                                <th>Ext.</th>
                                <th>Estado</th>
                                <th>Último intento</th>
                                <th class="f-table__actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($solicitantes === []): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No hay cuentas de solicitantes registradas.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($solicitantes as $solicitante):
                                $ciSol = (string) ($solicitante['ci'] ?? '');
                                $nombreSol = (string) ($solicitante['nombre'] ?? '');
                                $estadoCuenta = (string) ($solicitante['estatus_cuenta'] ?? 'Pendiente');
                                $intentos = (int) ($solicitante['intentos_fallidos'] ?? 0);
                                $ultimo = $solicitante['ultimo_intento_fallido'] ?? null;
                                $badgeCuenta = match ($estadoCuenta) {
                                    'Activo' => 'f-badge--success',
                                    'Bloqueado' => 'f-badge--urgente',
                                    'Pendiente' => 'f-badge--gold',
                                    default => 'f-badge--neutral',
                                };
                                $busquedaSol = mb_strtolower(trim($ciSol . ' ' . $nombreSol . ' ' . ($solicitante['ubicacion'] ?? '') . ' ' . ($solicitante['extension'] ?? '')), 'UTF-8');
                            ?>
                            <tr data-search="<?php echo e($busquedaSol); ?>">
                                <td><strong><?php echo e($ciSol); ?></strong></td>
                                <td><?php echo e($nombreSol); ?></td>
                                <td><?php echo e($solicitante['ubicacion'] ?? '—'); ?></td>
                                <td><?php echo e($solicitante['extension'] ?? '—'); ?></td>
                                <td><span class="f-badge <?php echo $badgeCuenta; ?>"><?php echo e($estadoCuenta); ?></span></td>
                                <td>
                                    <?php if (!empty($ultimo)): ?>
                                        <?php echo e(date('d/m/Y h:i A', strtotime((string) $ultimo))); ?>
                                        <?php if ($intentos > 0): ?>
                                            <small class="text-muted d-block"><?php echo $intentos; ?> intento(s)</small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="f-table__actions">
                                    <?php if ($estadoCuenta !== 'Activo'): ?>
                                        <form action="gestionar_solicitante.php" method="POST" style="display:inline">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="ci" value="<?php echo e($ciSol); ?>">
                                            <input type="hidden" name="accion" value="activar">
                                            <button type="submit" class="f-btn f-btn--primary f-btn--sm" title="Activar cuenta">
                                                <i class="fas fa-user-check" aria-hidden="true"></i> Activar
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form action="gestionar_solicitante.php" method="POST" style="display:inline" onsubmit="return confirm('¿Desactivar esta cuenta de solicitante?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="ci" value="<?php echo e($ciSol); ?>">
                                            <input type="hidden" name="accion" value="desactivar">
                                            <button type="submit" class="f-btn f-btn--light f-btn--sm" title="Desactivar cuenta">
                                                <i class="fas fa-user-slash" aria-hidden="true"></i> Desactivar
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($estadoCuenta === 'Bloqueado' || $intentos > 0): ?>
                                        <form action="gestionar_solicitante.php" method="POST" style="display:inline">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="ci" value="<?php echo e($ciSol); ?>">
                                            <input type="hidden" name="accion" value="desbloquear">
                                            <button type="submit" class="f-btn f-btn--light f-btn--sm" title="Desbloquear cuenta">
                                                <i class="fas fa-lock-open" aria-hidden="true"></i> Desbloquear
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <form action="gestionar_solicitante.php" method="POST" style="display:inline" onsubmit="return confirm('¿Generar una contraseña temporal para esta cuenta?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="ci" value="<?php echo e($ciSol); ?>">
                                        <input type="hidden" name="accion" value="reset">
                                        <button type="submit" class="f-btn f-btn--light f-btn--sm" title="Restablecer contraseña">
                                            <i class="fas fa-key" aria-hidden="true"></i> Restablecer
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($es_jefatura): ?>
        <section class="f-card f-mt-4" id="areas">
            <div class="f-card__header">
                <h2 class="f-card__title"><i class="fas fa-sitemap" aria-hidden="true"></i> Catálogo de áreas</h2>
                <span class="f-badge f-badge--neutral"><i class="fas fa-tags" aria-hidden="true"></i> <span id="contadorAreas"><?php echo count($areas); ?></span> áreas</span>
            </div>
            <div class="f-card__body">
                <form action="gestionar_area.php" method="POST" class="f-toolbar" style="margin-bottom:16px;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="accion" value="crear">
                    <div class="f-toolbar__group" style="flex:1 1 auto;">
                        <input type="text" name="nombre" class="f-input" placeholder="Nombre del área (ej. Redes)" maxlength="100" required aria-label="Nombre del área">
                        <input type="text" name="especialidad" class="f-input" placeholder="Especialidad (ej. Infraestructura)" maxlength="100" required aria-label="Especialidad del área">
                    </div>
                    <div class="f-toolbar__group">
                        <button type="submit" class="f-btn f-btn--primary f-btn--sm">
                            <i class="fas fa-plus" aria-hidden="true"></i> Añadir área
                        </button>
                    </div>
                </form>

                <div class="f-table-wrap">
                    <table class="f-table">
                        <thead>
                            <tr>
                                <th>Área</th>
                                <th>Especialidad</th>
                                <th>Estado</th>
                                <th class="f-table__actions">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($areas === []): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">No hay áreas registradas.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($areas as $area): ?>
                                <tr>
                                    <td><strong><?php echo e($area['nombre']); ?></strong></td>
                                    <td><?php echo e($area['especialidad']); ?></td>
                                    <td>
                                        <span class="f-badge <?php echo (int) $area['activa'] === 1 ? 'f-badge--success' : 'f-badge--neutral'; ?>">
                                            <?php echo (int) $area['activa'] === 1 ? 'Activa' : 'Inactiva'; ?>
                                        </span>
                                    </td>
                                    <td class="f-table__actions">
                                        <form action="gestionar_area.php" method="POST" style="display:inline">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="id" value="<?php echo (int) $area['id']; ?>">
                                            <input type="hidden" name="accion" value="<?php echo (int) $area['activa'] === 1 ? 'desactivar' : 'activar'; ?>">
                                            <button type="submit" class="f-btn f-btn--light f-btn--sm">
                                                <i class="fas <?php echo (int) $area['activa'] === 1 ? 'fa-toggle-off' : 'fa-toggle-on'; ?>" aria-hidden="true"></i>
                                                <?php echo (int) $area['activa'] === 1 ? 'Desactivar' : 'Activar'; ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
        <?php endif; ?>

    </main>

    <footer class="f-footer">
        <strong>FONDAS</strong> · Fondo para el Desarrollo Agrario Socialista (Venezuela)<br>
        Desarrollado por el Departamento de Tecnología e Información © 2026
    </footer>
</div>

<!-- MODAL: NUEVO ESPECIALISTA (Solo jefatura) -->
<?php if ($es_jefatura): ?>
<div class="modal fade" id="modalNuevoEspecialista" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content shadow-lg">
            <div class="modal-header text-white border-0" style="background: linear-gradient(135deg, #2e7d32, #1b5e20);">
                <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2"></i>Registrar Nuevo Especialista</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="guardar_especialista.php" method="POST" enctype="multipart/form-data" class="form-especialista">
                <div class="modal-body p-4">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="accion" value="crear">

                    <div class="row g-3">
                        <div class="col-md-4 text-center">
                            <img id="previewNuevo" class="avatar-preview mb-2" src="" alt="Vista previa" style="display:none;">
                            <div id="sinPreviewNuevo" class="avatar-preview d-flex align-items-center justify-content-center mx-auto mb-2">
                                <i class="fas fa-user fa-2x text-secondary"></i>
                            </div>
                            <label class="form-label fw-bold small">Fotografía</label>
                            <input type="file" name="foto" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" data-preview="previewNuevo" data-empty="sinPreviewNuevo">
                            <div class="form-text">JPG, PNG o WEBP. Máx. 2 MB.</div>
                        </div>

                        <div class="col-md-8">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Cédula *</label>
                                    <input type="text" name="ci" class="form-control" required inputmode="numeric" maxlength="15" pattern="[0-9]{5,15}" title="Solo números (5 a 15 dígitos)" placeholder="Ej: 12345678">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Nombre completo *</label>
                                    <input type="text" name="especialista" class="form-control" required maxlength="100" minlength="3" placeholder="Ej: María Pérez">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Celular</label>
                                    <input type="text" name="celular" class="form-control" inputmode="numeric" maxlength="15" pattern="[0-9]{7,15}" title="Solo números (7 a 15 dígitos)" placeholder="Ej: 04141234567">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Correo electrónico</label>
                                    <input type="email" name="correo" class="form-control" maxlength="100" placeholder="usuario@fondas.gob.ve">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Área / Cargo *</label>
                                    <input type="text" name="area_especifica" class="form-control" list="areasPersonal" required maxlength="100" placeholder="Seleccione o escriba...">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold small">Rol *</label>
                                    <select name="rol" class="form-select" required>
                                        <option value="Tecnico" selected>Técnico</option>
                                        <option value="Gerente">Gerente</option>
                                        <option value="Coordinador">Coordinador</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold small">Cuenta *</label>
                                    <select name="estatus_cuenta" class="form-select" required>
                                        <option value="Activo" selected>Activa</option>
                                        <option value="Inactivo">Inactiva</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="col-12"><hr class="my-2"></div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Contraseña *</label>
                            <div class="input-group">
                                <input type="password" name="password" class="form-control" required minlength="10" autocomplete="new-password" placeholder="Mínimo 10 caracteres">
                                <button class="btn btn-outline-secondary" type="button" data-toggle-clave title="Mostrar u ocultar contraseña"><i class="fas fa-eye"></i></button>
                                <button class="btn btn-outline-secondary" type="button" data-generar-clave="crear">Generar</button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Confirmar contraseña *</label>
                            <div class="input-group">
                                <input type="password" name="password_conf" class="form-control" required minlength="10" autocomplete="new-password" placeholder="Repita la contraseña">
                                <button class="btn btn-outline-secondary" type="button" data-toggle-clave title="Mostrar u ocultar contraseña"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-light border mt-4 mb-0 small text-muted">
                        <i class="fas fa-info-circle text-success me-1"></i>
                        El nuevo especialista se crea como <strong>Inactivo</strong> hasta que marque su entrada en el control de personal.
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                        <i class="fas fa-save me-2"></i>Guardar Especialista
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- MODAL: PERSONAL ACTIVO -->
<div class="modal fade" id="modalActivos" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg">
            <div class="modal-header bg-success text-white border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-check-circle me-2"></i>Personal Activo</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (!empty($lista_activos)): foreach ($lista_activos as $a): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div><strong><?php echo e($a['nombre']); ?></strong><br><small class="text-muted"><?php echo e($a['area']); ?></small></div>
                            <span class="badge bg-success-subtle text-success rounded-pill px-3">Activo</span>
                        </div>
                    <?php endforeach; else: ?>
                        <div class="p-4 text-center text-muted">No hay personal activo.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: PERSONAL AUSENTE -->
<div class="modal fade" id="modalAusentes" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg">
            <div class="modal-header bg-warning text-dark border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-exclamation-triangle me-2"></i>Personal Ausente / Otros</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (!empty($lista_ausentes)): foreach ($lista_ausentes as $aus): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div><strong><?php echo e($aus['nombre']); ?></strong><br><small class="text-muted"><?php echo e($aus['area']); ?></small></div>
                            <span class="badge bg-warning-subtle text-dark rounded-pill px-3"><?php echo e($aus['estatus']); ?></span>
                        </div>
                    <?php endforeach; else: ?>
                        <div class="p-4 text-center text-muted">No hay ausencias hoy.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($es_jefatura): ?>
<!-- MODAL: BITACORA -->
<div class="modal fade" id="modalHistorial" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content shadow-lg">
            <div class="modal-header bg-primary text-white border-0 p-4">
                <h5 class="modal-title fw-bold"><i class="fas fa-history me-2"></i>Bitácora de Entradas y Salidas</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small text-uppercase fw-bold text-muted">
                                <th class="ps-4">Especialista</th>
                                <th>Fecha / Hora</th>
                                <th>Movimiento</th>
                                <th>Motivo / Observación / Documento</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($historial_asistencia)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">Sin movimientos registrados.</td></tr>
                            <?php else: foreach ($historial_asistencia as $h): ?>
                            <tr>
                                <td class="ps-4"><strong><?php echo e($h['especialista']); ?></strong></td>
                                <td>
                                    <?php if (!empty($h['fecha_inicio']) && $h['fecha_inicio'] != '0000-00-00'): ?>
                                        <div class="small text-primary fw-bold">
                                            <i class="fas fa-calendar-alt me-1"></i>
                                            Desde: <?php echo date('d/m/Y', strtotime($h['fecha_inicio'])); ?>
                                        </div>
                                        <div class="small text-danger fw-bold">
                                            <i class="fas fa-calendar-check me-1"></i>
                                            Hasta: <?php echo date('d/m/Y', strtotime((string) $h['fecha_fin_permiso'])); ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="fw-bold"><?php echo date('d/m/Y', strtotime($h['fecha'])); ?></div>
                                    <?php endif; ?>
                                    <div class="small text-muted"><?php echo date('h:i A', strtotime($h['hora'])); ?></div>
                                </td>
                                <td>
                                    <span class="badge rounded-pill <?php echo ($h['tipo_movimiento'] === 'Activo' ? 'bg-success' : 'bg-danger'); ?> px-3">
                                        <?php echo e($h['tipo_movimiento']); ?>
                                    </span>
                                </td>
                                <td class="small text-secondary">
                                    <?php echo e($h['detalle'] ?: '---'); ?>
                                    <?php if (!empty($h['reposo_archivo'])): ?>
                                        <div class="mt-2">
                                            <a href="../descargar_reposo.php?id=<?php echo (int) $h['id']; ?>" target="_blank" rel="noopener" class="text-decoration-none">
                                                <i class="fas fa-paperclip"></i> Ver reposo médico
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php foreach ($especialistas as $row): $id = (int) $row['id']; $rol_fila = (string) ($row['rol'] ?? 'Tecnico'); ?>
<?php if ($es_jefatura || $id === $id_logueado): ?>
<!-- MODAL: ACTUALIZAR ESTADO -->
<div class="modal fade" id="gestionar<?php echo $id; ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white border-0"><h5 class="modal-title"><?php echo $es_jefatura && $id !== $id_logueado ? 'Actualizar Estatus de ' . e($row['especialista']) : 'Mi Estatus'; ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <div class="modal-body p-4">
                <form action="actualizar_estado.php" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id_especialista" value="<?php echo $id; ?>">
                    <div class="mb-4 text-center">
                        <p class="text-muted small mb-0">Seleccione la disponibilidad actual para el sistema.</p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Estatus:</label>
                        <select class="form-select border-2" name="disponibilidad" id="sel_<?php echo $id; ?>" onchange="toggleCampos(<?php echo $id; ?>)">
                            <option value="Activo" <?php if ($row['disponibilidad'] == 'Activo') echo 'selected'; ?>>Marcar Entrada (Activo)</option>
                            <option value="Inactivo" <?php if ($row['disponibilidad'] == 'Inactivo') echo 'selected'; ?>>Marcar Salida (Inactivo)</option>
                            <option value="Reposo Médico" <?php if ($row['disponibilidad'] == 'Reposo Médico') echo 'selected'; ?>>Reposo Médico</option>
                            <option value="Vacaciones" <?php if ($row['disponibilidad'] == 'Vacaciones') echo 'selected'; ?>>Vacaciones</option>
                            <option value="Permiso Institucional" <?php if ($row['disponibilidad'] == 'Permiso Institucional') echo 'selected'; ?>>Permiso Institucional</option>
                        </select>
                    </div>
                    <div id="extra_fechas_<?php echo $id; ?>" class="row g-2 mb-3" style="display: none;">
                        <div class="col-6"><label class="small fw-bold">Desde:</label><input type="date" class="form-control" name="fecha_desde"></div>
                        <div class="col-6"><label class="small fw-bold">Hasta:</label><input type="date" class="form-control" name="fecha_hasta"></div>
                    </div>
                    <div id="extra_desc_<?php echo $id; ?>" class="mb-4">
                        <label class="form-label fw-bold small">Detalles Adicionales:</label>
                        <textarea class="form-control" name="motivo_permiso" rows="2" placeholder="Ej: Motivo de la salida o reposo..."></textarea>
                    </div>
                    <div id="extra_file_<?php echo $id; ?>" class="mb-4" style="display:none;">
                        <label class="form-label fw-bold small">Adjuntar reposo médico</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="fas fa-paperclip"></i></span>
                            <input type="file" class="form-control border-start-0" name="reposo_medico_file" accept=".jpg,.jpeg,.png">
                        </div>
                        <div class="form-text">Adjuntar archivo en formato JPG o PNG.</div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-3 fw-bold rounded-pill shadow">Confirmar y Guardar</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ($es_jefatura): ?>
<!-- MODAL: EDITAR FICHA -->
<div class="modal fade" id="editar<?php echo $id; ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white border-0" style="background: linear-gradient(135deg, #1d5733, #2e7d32);">
                <h5 class="modal-title fw-bold"><i class="fas fa-user-edit me-2"></i>Editar Ficha de <?php echo e($row['especialista']); ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="guardar_especialista.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" value="<?php echo $id; ?>">

                    <?php $fotoActual = foto_especialista($row, $raizApp); ?>
                    <div class="row g-3">
                        <div class="col-md-4 text-center">
                            <img id="preview<?php echo $id; ?>" class="avatar-preview mb-2" src="<?php echo e($fotoActual); ?>" alt="Vista previa" style="<?php echo $fotoActual === '' ? 'display:none;' : ''; ?>">
                            <div id="sinPreview<?php echo $id; ?>" class="avatar-preview d-flex align-items-center justify-content-center mx-auto mb-2" style="<?php echo $fotoActual === '' ? '' : 'display:none;'; ?>">
                                <i class="fas fa-user fa-2x text-secondary"></i>
                            </div>
                            <label class="form-label fw-bold small">Cambiar fotografía</label>
                            <input type="file" name="foto" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" data-preview="preview<?php echo $id; ?>" data-empty="sinPreview<?php echo $id; ?>">
                            <div class="form-text">Deje vacío para conservar la actual.</div>
                            <?php if ($fotoActual !== ''): ?>
                                <div class="form-check form-check-inline mt-2">
                                    <input class="form-check-input" type="checkbox" name="quitar_foto" value="1" id="quitarFoto<?php echo $id; ?>">
                                    <label class="form-check-label small text-danger" for="quitarFoto<?php echo $id; ?>">Quitar fotografía actual</label>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-8">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Cédula *</label>
                                    <input type="text" name="ci" class="form-control" required inputmode="numeric" maxlength="15" pattern="[0-9]{5,15}" value="<?php echo e($row['ci']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Nombre completo *</label>
                                    <input type="text" name="especialista" class="form-control" required maxlength="100" minlength="3" value="<?php echo e($row['especialista']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Celular</label>
                                    <input type="text" name="celular" class="form-control" inputmode="numeric" maxlength="15" pattern="[0-9]{7,15}" value="<?php echo e($row['celular'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Correo electrónico</label>
                                    <input type="email" name="correo" class="form-control" maxlength="100" value="<?php echo e($row['correo'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Área / Cargo *</label>
                                    <input type="text" name="area_especifica" class="form-control" list="areasPersonal" required maxlength="100" value="<?php echo e($row['area_especifica']); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold small">Rol *</label>
                                    <select name="rol" class="form-select" required>
                                        <option value="Tecnico" <?php echo $rol_fila === 'Tecnico' ? 'selected' : ''; ?>>Técnico</option>
                                        <option value="Gerente" <?php echo $rol_fila === 'Gerente' ? 'selected' : ''; ?>>Gerente</option>
                                        <option value="Coordinador" <?php echo $rol_fila === 'Coordinador' ? 'selected' : ''; ?>>Coordinador</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold small">Cuenta *</label>
                                    <select name="estatus_cuenta" class="form-select" required>
                                        <option value="Activo" <?php echo ($row['estatus_cuenta'] ?? '') === 'Activo' ? 'selected' : ''; ?>>Activa</option>
                                        <option value="Inactivo" <?php echo ($row['estatus_cuenta'] ?? '') === 'Inactivo' ? 'selected' : ''; ?>>Inactiva</option>
                                        <option value="Pendiente" <?php echo ($row['estatus_cuenta'] ?? '') === 'Pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                        <option value="Bloqueado" <?php echo ($row['estatus_cuenta'] ?? '') === 'Bloqueado' ? 'selected' : ''; ?>>Bloqueada</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="col-12"><hr class="my-2"></div>
                        <div class="col-12">
                            <p class="form-section-title mb-1">Seguridad</p>
                            <p class="text-muted small mb-2">Deje las contraseñas vacías para conservar la actual.</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Nueva contraseña</label>
                            <div class="input-group">
                                <input type="password" name="password" class="form-control" minlength="10" autocomplete="new-password" placeholder="Mínimo 10 caracteres">
                                <button class="btn btn-outline-secondary" type="button" data-toggle-clave title="Mostrar u ocultar contraseña"><i class="fas fa-eye"></i></button>
                                <button class="btn btn-outline-secondary" type="button" data-generar-clave="editar<?php echo $id; ?>">Generar</button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Confirmar nueva contraseña</label>
                            <div class="input-group">
                                <input type="password" name="password_conf" class="form-control" minlength="10" autocomplete="new-password" placeholder="Repita la contraseña">
                                <button class="btn btn-outline-secondary" type="button" data-toggle-clave title="Mostrar u ocultar contraseña"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                        <i class="fas fa-save me-2"></i>Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>
<?php endforeach; ?>

<script>
function toggleCampos(id) {
    const sel = document.getElementById('sel_' + id);
    if (!sel) return;
    const val = sel.value;
    const conFechas = ['Reposo Médico', 'Vacaciones', 'Permiso Institucional'];
    const fechas = document.getElementById('extra_fechas_' + id);
    const archivo = document.getElementById('extra_file_' + id);
    if (fechas) fechas.style.display = conFechas.includes(val) ? 'flex' : 'none';
    if (archivo) archivo.style.display = (val === 'Reposo Médico') ? 'block' : 'none';
}

document.addEventListener('DOMContentLoaded', function () {
    // Mostrar la inicial de cada modal de estatus según su valor actual.
    document.querySelectorAll('select[id^="sel_"]').forEach(function (sel) {
        const id = sel.id.replace('sel_', '');
        toggleCampos(id);
    });

    // Vista previa de fotografias.
    document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            const preview = document.getElementById(input.dataset.preview);
            const empty = document.getElementById(input.dataset.empty);
            const file = input.files && input.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function (event) {
                if (preview) {
                    preview.src = event.target.result;
                    preview.style.display = 'block';
                }
                if (empty) empty.style.display = 'none';
            };
            reader.readAsDataURL(file);
        });
    });

    // Mostrar / ocultar contraseña.
    document.querySelectorAll('[data-toggle-clave]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const group = btn.closest('.input-group');
            const input = group ? group.querySelector('input') : null;
            const icon = btn.querySelector('i');
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                if (icon) icon.className = 'fas fa-eye-slash';
            } else {
                input.type = 'password';
                if (icon) icon.className = 'fas fa-eye';
            }
        });
    });

    // Generar contraseña segura y mostrarla a la jefatura para que pueda anotarla o copiarla.
    document.querySelectorAll('[data-generar-clave]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = btn.closest('form');
            if (!form) return;

            const mayus = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
            const minus = 'abcdefghijkmnopqrstuvwxyz';
            const numeros = '23456789';
            const simbolos = '!@#$%&*?';
            const todos = mayus + minus + numeros + simbolos;
            let clave = [
                mayus[Math.floor(Math.random() * mayus.length)],
                minus[Math.floor(Math.random() * minus.length)],
                numeros[Math.floor(Math.random() * numeros.length)],
                simbolos[Math.floor(Math.random() * simbolos.length)],
            ];
            while (clave.length < 12) {
                clave.push(todos[Math.floor(Math.random() * todos.length)]);
            }
            clave = clave.sort(function () { return Math.random() - 0.5; }).join('');

            const p1 = form.querySelector('input[name="password"]');
            const p2 = form.querySelector('input[name="password_conf"]');
            [p1, p2].forEach(function (inp) {
                if (!inp) return;
                inp.value = clave;
                inp.type = 'text';
                const icon = inp.closest('.input-group')?.querySelector('[data-toggle-clave] i');
                if (icon) icon.className = 'fas fa-eye-slash';
            });

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(clave).catch(function () {});
            }

            btn.textContent = 'Copiada';
            setTimeout(function () { btn.textContent = 'Generar'; }, 1800);
        });
    });

    // Filtro en vivo de especialistas (solo jefatura).
    const filtroTexto = document.getElementById('filtroTextoPersonal');
    const filtroRol = document.getElementById('filtroRolPersonal');
    const filtroEstado = document.getElementById('filtroEstadoPersonal');
    const contadorPersonal = document.getElementById('contadorPersonal');

    function aplicarFiltrosPersonal() {
        const q = (filtroTexto ? filtroTexto.value : '').trim().toLowerCase();
        const rol = filtroRol ? filtroRol.value : '';
        const est = filtroEstado ? filtroEstado.value : '';
        let visibles = 0;

        document.querySelectorAll('.tarjeta-especialista').forEach(function (card) {
            const matchQ = !q || (card.dataset.search || '').includes(q);
            const matchRol = !rol || card.dataset.rol === rol;
            const matchEst = !est || card.dataset.estado === est;
            const show = matchQ && matchRol && matchEst;
            card.style.display = show ? '' : 'none';
            if (show) visibles++;
        });

        if (contadorPersonal) contadorPersonal.textContent = String(visibles);
    }

    [filtroTexto, filtroRol, filtroEstado].forEach(function (el) {
        if (el) el.addEventListener('input', aplicarFiltrosPersonal);
        if (el && el.tagName === 'SELECT') el.addEventListener('change', aplicarFiltrosPersonal);
    });

    // Filtro en vivo de cuentas de solicitantes (solo jefatura).
    const filtroSolicitantes = document.getElementById('filtroSolicitantes');
    const contadorSolicitantes = document.getElementById('contadorSolicitantes');
    if (filtroSolicitantes) {
        filtroSolicitantes.addEventListener('input', function () {
            const q = filtroSolicitantes.value.trim().toLowerCase();
            let visibles = 0;
            document.querySelectorAll('#tablaSolicitantes tbody tr').forEach(function (tr) {
                const show = !q || (tr.dataset.search || '').includes(q);
                tr.style.display = show ? '' : 'none';
                if (show) visibles++;
            });
            if (contadorSolicitantes) contadorSolicitantes.textContent = String(visibles);
        });
    }
});
</script>
<script src="../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="../assets/theme/fondas-ui.js"></script>
</body>
</html>
