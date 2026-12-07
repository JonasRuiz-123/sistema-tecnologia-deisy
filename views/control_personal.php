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
$es_jefe = is_jefe();
$raizApp = dirname(__DIR__);

// CONSULTA DE ESPECIALISTAS SEGÚN ROL
if ($es_jefe) {
    $query = "SELECT * FROM especialista ORDER BY rol ASC, especialista ASC";
    $stmt = $db->prepare($query);
} else {
    $query = "SELECT * FROM especialista WHERE id = :id_user LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id_user', $id_logueado, PDO::PARAM_INT);
}
$stmt->execute();
$especialistas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// LÓGICA PARA ESTADÍSTICAS Y LISTADO DE MODALES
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

// CONSULTA DE HISTORIAL (Solo para el Jefe)
$historial_asistencia = [];
if ($es_jefe) {
    $sql_historial = "SELECT h.*, e.especialista, h.fecha_inicio, h.fecha_fin_permiso
                      FROM asistencia_historico h
                      JOIN especialista e ON h.id_especialista = e.id
                      ORDER BY h.created_at DESC LIMIT 20";
    $stmt_h = $db->prepare($sql_historial);
    $stmt_h->execute();
    $historial_asistencia = $stmt_h->fetchAll(PDO::FETCH_ASSOC);
}

// Áreas sugeridas para el formulario de alta/edición.
$areasSugeridas = array_values(array_unique(array_merge(
    array_values(area_specialty_map()),
    ['Gerente', 'Coordinadora', 'Analista', 'General', 'Soporte Técnico']
)));

/**
 * Devuelve la ruta web de la fotografía del especialista.
 * Prioriza la columna foto y conserva compatibilidad con img/usuarios/{id}.jpg.
 */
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --verde-fondas: #1d5733;
            --azul-fondas: #0d6efd;
            --morado-fondas: #a779f1;
            --amarillo-fondas: #ffc107;
            --bg-gris: #eceef1;
        }
        body { background-color: var(--bg-gris); font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; }

        .cintillo-fondas { background-color: #2e7d32; color: white; padding: 12px 30px; box-shadow: 0 4px 10px rgba(0,0,0,0.15); }
        .sidebar-stats { background: white; border-right: 1px solid #dee2e6; min-height: calc(100vh - 70px); padding: 25px; }

        .stat-card {
            background: white; border-radius: 15px; padding: 18px; margin-bottom: 20px;
            border: 1px solid #d5e5f5; border-left: 6px solid var(--verde-fondas);
            cursor: pointer; transition: all 0.3s ease;
        }
        .stat-card:hover { transform: translateX(8px); box-shadow: 0 5px 15px rgba(0,0,0,0.08); background-color: #fafafa; }
        .card-ausente { border-left-color: #ffc107; }
        .card-historial { border-left-color: var(--azul-fondas); }
        .card-nuevo { border-left-color: #6f42c1; }

        .user-card { border-radius: 20px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); transition: 0.3s; border-top: 8px solid #e0e0e0; }
        .user-card:hover { transform: translateY(-5px); box-shadow: 0 12px 24px rgba(0,0,0,0.1); }

        .franja-soporte { border-top-color: #28a745 !important; }
        .franja-desarrollo { border-top-color: var(--azul-fondas) !important; }
        .franja-infraestructura { border-top-color: var(--morado-fondas) !important; }
        .franja-gerencia { border-top-color: var(--amarillo-fondas) !important; }

        .photo-wrapper { width: 100px; height: 100px; margin: 0 auto 15px; position: relative; }
        .user-photo { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; border: 3px solid #fff; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .no-photo-icon { font-size: 80px; color: #e9ecef; }

        .status-dot { width: 12px; height: 12px; border-radius: 50%; display: inline-block; margin-right: 6px; }
        .modal-content { border-radius: 20px; border: none; }
        .modal-header { border-radius: 20px 20px 0 0; }
        .form-section-title { font-size: .75rem; letter-spacing: .06em; text-transform: uppercase; color: #6c757d; font-weight: 700; }
        .avatar-preview { width: 84px; height: 84px; border-radius: 50%; object-fit: cover; border: 3px solid #dee2e6; background: #f8f9fa; }
    </style>
</head>
<body>

<div class="bg-white text-center shadow-sm" style="padding:0; overflow:hidden;">
    <img src="../img/logo3.png" style="width:100%; height:95px; object-fit:fill; display:block; margin:0;" alt="FONDAS">
</div>

<nav class="cintillo-fondas d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="fw-bold"><i class="fas fa-users-cog me-2"></i>SISTEMA DE CONTROL DE ASISTENCIA</div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="small me-2">Usuario: <strong><?php echo e($nombre_usuario_logueado); ?></strong></span>
        <?php if ($es_jefe): ?>
            <button class="btn btn-light btn-sm rounded-pill fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalNuevoEspecialista">
                <i class="fas fa-user-plus me-2 text-success"></i>Añadir Especialista
            </button>
        <?php endif; ?>
        <a href="home_especialista.php" class="text-white text-decoration-none border px-3 py-1 rounded-pill">
            <i class="fas fa-arrow-left me-1"></i> Volver
        </a>
    </div>
</nav>

<datalist id="areasPersonal">
    <?php foreach ($areasSugeridas as $areaSugerida): ?>
        <option value="<?php echo e($areaSugerida); ?>"></option>
    <?php endforeach; ?>
</datalist>

<div class="container-fluid">
    <?php foreach (flashes() as $flash): ?>
        <?php
        $tipoFlash = $flash['type'] ?? 'success';
        $colores = [
            'success' => ['#d1e7dd', '#0f5132', '#badbcc'],
            'warning' => ['#fff3cd', '#664d03', '#ffecb5'],
            'danger'  => ['#f8d7da', '#842029', '#f5c2c7'],
        ];
        [$bgFlash, $textoFlash, $bordeFlash] = $colores[$tipoFlash] ?? $colores['danger'];
        ?>
        <div style="margin: 15px 20px 0; padding: 12px 16px; border-radius: 8px; font-weight: bold; background: <?php echo $bgFlash; ?>; color: <?php echo $textoFlash; ?>; border: 1px solid <?php echo $bordeFlash; ?>;">
            <?php echo e($flash['message']); ?>
        </div>
    <?php endforeach; ?>
    <div class="row">
        <aside class="col-md-3 sidebar-stats shadow-sm">
            <h6 class="text-muted fw-bold mb-4 px-2">RESUMEN OPERATIVO</h6>

            <div class="stat-card" data-bs-toggle="modal" data-bs-target="#modalActivos">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold uppercase">EN LÍNEA</div>
                        <div class="h2 fw-bold text-success mb-0"><?php echo $conteo_estatus['Activo'] ?? 0; ?></div>
                    </div>
                    <i class="fas fa-user-check fa-2x text-success opacity-50"></i>
                </div>
            </div>

            <div class="stat-card card-ausente" data-bs-toggle="modal" data-bs-target="#modalAusentes">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold uppercase">AUSENCIAS</div>
                        <div class="h2 fw-bold text-warning mb-0"><?php echo (count($especialistas) - ($conteo_estatus['Activo'] ?? 0)); ?></div>
                    </div>
                    <i class="fas fa-user-clock fa-2x text-warning opacity-50"></i>
                </div>
            </div>

            <?php if ($es_jefe): ?>
                <div class="stat-card card-nuevo" data-bs-toggle="modal" data-bs-target="#modalNuevoEspecialista">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-bold uppercase">PERSONAL</div>
                            <div class="fw-bold text-purple" style="color:#6f42c1;">Añadir especialista</div>
                            <small class="d-block mt-1" style="color:#6f42c1;">Registrar nuevo usuario <i class="fas fa-chevron-right ms-1"></i></small>
                        </div>
                        <i class="fas fa-user-plus fa-2x opacity-50" style="color:#6f42c1;"></i>
                    </div>
                </div>

                <div class="stat-card card-historial mt-4" data-bs-toggle="modal" data-bs-target="#modalHistorial">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-bold uppercase">BITÁCORA</div>
                            <div class="fw-bold text-primary">Movimientos Recientes</div>
                            <small class="text-primary d-block mt-1">Ver detalles <i class="fas fa-chevron-right ms-1"></i></small>
                        </div>
                        <i class="fas fa-history fa-2x text-primary opacity-50"></i>
                    </div>
                </div>
            <?php endif; ?>
        </aside>

        <main class="col-md-9 p-4 p-lg-5">
            <?php if ($es_jefe): ?>
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
                <div class="card-body py-3 px-4">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-success"></i></span>
                                <input type="search" id="filtroTextoPersonal" class="form-control border-start-0" placeholder="Buscar por nombre, cédula o área...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select id="filtroRolPersonal" class="form-select form-select-sm">
                                <option value="">Todos los roles</option>
                                <option value="Jefe">Jefe</option>
                                <option value="Tecnico">Técnico</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select id="filtroEstadoPersonal" class="form-select form-select-sm">
                                <option value="">Todos los estatus</option>
                                <option value="Activo">En línea (Activo)</option>
                                <option value="Ausente">Inactivo / Permiso / Reposo</option>
                            </select>
                        </div>
                        <div class="col-md-1 text-end">
                            <span class="badge bg-success-subtle text-success rounded-pill" id="contadorPersonal"><?php echo count($especialistas); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4" id="gridPersonal">
                <?php foreach ($especialistas as $row):
                    $id = (int) $row['id'];
                    $estado = $row['disponibilidad'] ?? 'Sin Registro';
                    $estatusCuenta = (string) ($row['estatus_cuenta'] ?? 'Activo');
                    $area_raw = strtoupper($row['area_especifica'] ?? '');
                    $rol_fila = (string) ($row['rol'] ?? 'Tecnico');

                    $clase_area = '';
                    if (strpos($area_raw, 'SOPORTE') !== false) $clase_area = 'franja-soporte';
                    elseif (strpos($area_raw, 'DESARROLLO') !== false) $clase_area = 'franja-desarrollo';
                    elseif (strpos($area_raw, 'INFRAESTRUCTURA') !== false) $clase_area = 'franja-infraestructura';
                    elseif ($rol_fila !== 'Tecnico') $clase_area = 'franja-gerencia';

                    $color_estado = ($estado == 'Activo') ? '#28a745' : (($estado == 'Inactivo') ? '#dc3545' : '#ffc107');
                    $ruta_foto = foto_especialista($row, $raizApp);
                    $puede_gestionar = $es_jefe || $id === $id_logueado;
                    $textoBusqueda = mb_strtolower(trim(($row['especialista'] ?? '') . ' ' . ($row['ci'] ?? '') . ' ' . ($row['area_especifica'] ?? '')), 'UTF-8');
                ?>
                <div class="col tarjeta-especialista"
                     data-search="<?php echo e($textoBusqueda); ?>"
                     data-rol="<?php echo e($rol_fila); ?>"
                     data-estado="<?php echo $estado === 'Activo' ? 'Activo' : 'Ausente'; ?>">
                    <div class="card h-100 user-card shadow-sm <?php echo $clase_area; ?>">
                        <div class="card-body text-center p-4">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex flex-wrap gap-1">
                                    <span class="badge <?php echo $rol_fila === 'Jefe' ? 'bg-warning text-dark' : 'bg-light text-secondary border'; ?>">
                                        <?php echo e($rol_fila); ?>
                                    </span>
                                    <?php if ($estatusCuenta !== 'Activo'): ?>
                                        <span class="badge <?php echo $estatusCuenta === 'Bloqueado' ? 'bg-danger' : 'bg-secondary'; ?>">
                                            Cuenta <?php echo e($estatusCuenta); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <span class="text-end">
                                    <span class="status-dot" style="background-color: <?php echo $color_estado; ?>;"></span>
                                    <small class="fw-bold text-muted"><?php echo e($estado); ?></small>
                                </span>
                            </div>

                            <div class="photo-wrapper">
                                <?php if ($ruta_foto !== ''): ?>
                                    <img src="<?php echo e($ruta_foto); ?>" class="user-photo" alt="Foto de <?php echo e($row['especialista']); ?>">
                                <?php else: ?>
                                    <i class="fas fa-user-circle no-photo-icon"></i>
                                <?php endif; ?>
                            </div>

                            <h5 class="fw-bold text-dark mb-1"><?php echo e($row['especialista']); ?></h5>
                            <p class="badge bg-light text-secondary border mb-2"><?php echo e($row['area_especifica']); ?></p>
                            <?php if ($es_jefe && !empty($row['ci'])): ?>
                                <div class="small text-muted mb-2">
                                    <span class="me-2"><strong>CI:</strong> <?php echo e($row['ci']); ?></span>
                                    <span><strong>ID:</strong> #<?php echo $id; ?></span>
                                </div>
                            <?php endif; ?>

                            <div class="small text-muted mb-3" style="min-height: 42px;">
                                <?php if (!empty($row['celular'])): ?>
                                    <div><i class="fas fa-mobile-alt me-1 text-success"></i><?php echo e($row['celular']); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($row['correo'])): ?>
                                    <div class="text-truncate" title="<?php echo e($row['correo']); ?>"><i class="fas fa-envelope me-1 text-success"></i><?php echo e($row['correo']); ?></div>
                                <?php endif; ?>
                                <?php if (empty($row['celular']) && empty($row['correo'])): ?>
                                    <span class="fst-italic">Sin datos de contacto</span>
                                <?php endif; ?>
                            </div>

                            <?php if ($puede_gestionar): ?>
                                <div class="d-grid gap-2">
                                    <button class="btn btn-dark rounded-pill fw-bold shadow-sm py-2"
                                            data-bs-toggle="modal" data-bs-target="#gestionar<?php echo $id; ?>">
                                        <i class="fas fa-clock me-2"></i>Actualizar Estado
                                    </button>
                                    <?php if ($es_jefe): ?>
                                        <button class="btn btn-outline-success rounded-pill fw-bold py-2"
                                                data-bs-toggle="modal" data-bs-target="#editar<?php echo $id; ?>">
                                            <i class="fas fa-user-edit me-2"></i>Editar Ficha
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <span class="text-muted small">Solo lectura</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</div>

<!-- MODAL: NUEVO ESPECIALISTA (Solo Jefe) -->
<?php if ($es_jefe): ?>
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
                                        <option value="Jefe">Jefe</option>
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
                                <input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password" placeholder="Mínimo 8 caracteres">
                                <button class="btn btn-outline-secondary" type="button" data-toggle-clave title="Mostrar u ocultar contraseña"><i class="fas fa-eye"></i></button>
                                <button class="btn btn-outline-secondary" type="button" data-generar-clave="crear">Generar</button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Confirmar contraseña *</label>
                            <div class="input-group">
                                <input type="password" name="password_conf" class="form-control" required minlength="8" autocomplete="new-password" placeholder="Repita la contraseña">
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

<?php if ($es_jefe): ?>
<!-- MODAL: BITÁCORA -->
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
<?php if ($es_jefe || $id === $id_logueado): ?>
<!-- MODAL: ACTUALIZAR ESTADO -->
<div class="modal fade" id="gestionar<?php echo $id; ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white border-0"><h5 class="modal-title"><?php echo $es_jefe && $id !== $id_logueado ? 'Actualizar Estatus de ' . e($row['especialista']) : 'Mi Estatus'; ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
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

<?php if ($es_jefe): ?>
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
                                        <option value="Jefe" <?php echo $rol_fila === 'Jefe' ? 'selected' : ''; ?>>Jefe</option>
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
                                <input type="password" name="password" class="form-control" minlength="8" autocomplete="new-password" placeholder="Mínimo 8 caracteres">
                                <button class="btn btn-outline-secondary" type="button" data-toggle-clave title="Mostrar u ocultar contraseña"><i class="fas fa-eye"></i></button>
                                <button class="btn btn-outline-secondary" type="button" data-generar-clave="editar<?php echo $id; ?>">Generar</button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Confirmar nueva contraseña</label>
                            <div class="input-group">
                                <input type="password" name="password_conf" class="form-control" minlength="8" autocomplete="new-password" placeholder="Repita la contraseña">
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

    // Vista previa de fotografías.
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

    // Generar contraseña segura y mostrarla al Jefe para que pueda anotarla o copiarla.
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

    // Filtro en vivo de especialistas (solo Jefe).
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
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
