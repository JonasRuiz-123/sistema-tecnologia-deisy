<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

require_login();

$db = (new Database())->getConnection();
$user = current_user();
$solicitante = null;
$esEspecialista = is_staff();

try {
    if ($esEspecialista) {
        $stmt = $db->prepare(
            'SELECT id, ci, especialista AS nombre, area_especifica AS ubicacion
             FROM especialista WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $user['id']]);
        $perfil = $stmt->fetch();

        if ($perfil) {
            $ci = normalize_ci($perfil['ci'] ?? '');
            if ($ci !== '') {
                // La solicitud referencia a un solicitante; si el especialista no
                // tiene ficha de solicitante, se crea sin acceso (sin contraseña).
                $check = $db->prepare('SELECT ci FROM solicitante WHERE ci = :ci LIMIT 1');
                $check->execute([':ci' => $ci]);

                if (!$check->fetchColumn()) {
                    $insert = $db->prepare(
                        'INSERT INTO solicitante (ci, nombre, ubicacion, estatus_cuenta)
                         VALUES (:ci, :nombre, :ubicacion, :estatus)'
                    );
                    $insert->execute([
                        ':ci' => $ci,
                        ':nombre' => $perfil['nombre'],
                        ':ubicacion' => $perfil['ubicacion'],
                        ':estatus' => 'Pendiente',
                    ]);
                }

                $solicitante = [
                    'ci' => $ci,
                    'nombre' => $perfil['nombre'],
                    'ubicacion' => $perfil['ubicacion'],
                ];
            }
        }
    } else {
        $stmt = $db->prepare(
            'SELECT ci, nombre, ubicacion FROM solicitante WHERE ci = :ci LIMIT 1'
        );
        $stmt->execute([':ci' => (string) $user['ci']]);
        $solicitante = $stmt->fetch() ?: null;
    }
} catch (Throwable $exception) {
    app_log('Error al cargar perfil para nueva solicitud', ['error' => $exception->getMessage()]);
}

$types = $db->query('SELECT id, tipo FROM tipo ORDER BY tipo ASC')->fetchAll();
$brands = $db->query('SELECT id, marca FROM marca ORDER BY marca ASC')->fetchAll();

$nombre_usuario = (string) ($solicitante['nombre'] ?? $user['nombre'] ?? 'Usuario');
$inicial_usuario = mb_strtoupper(mb_substr($nombre_usuario, 0, 1, 'UTF-8'), 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Ticket - FONDAS</title>
    <link rel="stylesheet" href="assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <style>
        .worker-card {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            padding: 16px 18px;
            margin-bottom: 22px;
            border: 1px solid var(--f-green-200);
            border-radius: 15px;
            background: linear-gradient(135deg, var(--f-green-50), #fff);
        }
        .worker-card__icon {
            width: 44px;
            height: 44px;
            flex: 0 0 44px;
            display: grid;
            place-items: center;
            border-radius: 13px;
            background: var(--f-green-100);
            color: var(--f-green-700);
            font-size: 1.1rem;
        }
        .worker-card__info { flex: 1 1 220px; min-width: 0; }
        .worker-card__info strong { display: block; color: var(--f-green-950); font-size: .92rem; }
        .worker-card__info span { display: block; color: var(--f-muted); font-size: .76rem; margin-top: 2px; }
        .worker-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
            margin-top: 16px;
        }
        .worker-grid .f-field { margin: 0; }
        .form-section {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 26px 0 16px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--f-line);
            color: var(--f-green-950);
            font-weight: 800;
            font-size: .86rem;
            letter-spacing: .02em;
        }
        .form-section .num {
            width: 24px;
            height: 24px;
            display: grid;
            place-items: center;
            border-radius: 8px;
            background: var(--f-green-100);
            color: var(--f-green-800);
            font-size: .72rem;
        }
        .area-info {
            margin-top: 8px;
            padding: 11px 13px;
            border-radius: 11px;
            border: 1px solid var(--f-line);
            background: var(--f-green-50);
            color: var(--f-muted);
            font-size: .78rem;
            line-height: 1.5;
        }
        .char-count { float: right; margin-top: 6px; color: var(--f-muted); font-size: .72rem; font-variant-numeric: tabular-nums; }
        .char-count.is-near { color: #9a7400; font-weight: 700; }
        .char-count.is-over { color: var(--f-red); font-weight: 700; }
        .form-aside { display: grid; gap: 16px; align-content: start; }
        .check-list { margin: 0; padding: 0; list-style: none; display: grid; gap: 12px; }
        .check-list li { display: flex; gap: 10px; align-items: flex-start; color: var(--f-muted); font-size: .8rem; line-height: 1.45; }
        .check-list i { color: var(--f-green-600); margin-top: 2px; }
        .form-layout { display: grid; grid-template-columns: minmax(0, 1.65fr) minmax(260px, .85fr); gap: 22px; align-items: start; }
        @media (max-width: 980px) { .form-layout { grid-template-columns: 1fr; } }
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
                    <span class="f-brand__mark"><i class="fas fa-file-circle-plus" aria-hidden="true"></i></span>
                    <span class="f-brand__text">
                        <span class="f-brand__title">Nueva solicitud</span>
                        <span class="f-brand__subtitle">Registro de incidencias</span>
                    </span>
                </a>
            </div>
            <div class="f-topbar__right">
                <span class="f-topbar__chip">
                    <i class="fas fa-user" aria-hidden="true"></i>
                    <?php echo e($nombre_usuario); ?>
                </span>
                <a href="<?php echo e(home_url()); ?>" class="f-btn f-btn--ghost f-btn--sm">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al panel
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
                    <span class="f-eyebrow">Mesa de ayuda</span>
                    <h1 class="f-page-title">Registrar una nueva solicitud</h1>
                    <p class="f-page-subtitle">Describe la incidencia con el mayor detalle posible para que el equipo técnico pueda atenderla rápido.</p>
                </div>
            </div>

            <div class="form-layout">
                <div class="f-card f-reveal">
                    <div class="f-card__body">
                        <?php if ($solicitante): ?>
                            <div class="worker-card">
                                <span class="worker-card__icon"><i class="fas fa-user-check" aria-hidden="true"></i></span>
                                <div class="worker-card__info">
                                    <strong>Trabajador verificado</strong>
                                    <span>Los datos del solicitante se toman automáticamente de tu cuenta.</span>
                                </div>
                                <span class="f-badge f-badge--success"><i class="fas fa-shield-halved" aria-hidden="true"></i> Identidad validada</span>
                            </div>

                            <form action="procesar_registro.php" method="POST" data-draft="nuevo-ticket-<?php echo (int) ($user['id'] ?? 0); ?>">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="ci" value="<?php echo e($solicitante['ci']); ?>">

                                <div class="worker-grid">
                                    <div class="f-field">
                                        <label class="f-label" for="solicitante_ci">Cédula</label>
                                        <input type="text" id="solicitante_ci" class="f-input" readonly value="<?php echo e($solicitante['ci']); ?>">
                                    </div>
                                    <div class="f-field">
                                        <label class="f-label" for="solicitante_nombre">Nombre</label>
                                        <input type="text" id="solicitante_nombre" class="f-input" readonly value="<?php echo e($solicitante['nombre']); ?>">
                                    </div>
                                    <div class="f-field">
                                        <label class="f-label" for="solicitante_ubicacion">Gerencia / Ubicación</label>
                                        <input type="text" id="solicitante_ubicacion" class="f-input" readonly value="<?php echo e($solicitante['ubicacion'] ?? ''); ?>">
                                    </div>
                                </div>

                                <div class="form-section">
                                    <span class="num">1</span> Clasificación del requerimiento
                                </div>

                                <div class="f-field">
                                    <label class="f-label" for="area_problema">Área del requerimiento <span class="f-required">*</span></label>
                                    <select id="area_problema" name="area_problema" class="f-select" required>
                                        <option value="">Seleccione el área del problema...</option>
                                        <option value="Soporte">Soporte Técnico</option>
                                        <option value="Infraestructura">Infraestructura</option>
                                        <option value="Desarrollo">Desarrollo</option>
                                        <option value="Impresoras y Toner">Impresoras y Tóner</option>
                                        <option value="SIGA">SIGA</option>
                                    </select>
                                    <div id="area_info" class="area-info">Seleccione el área para ver más detalles sobre el tipo de requerimiento.</div>
                                </div>

                                <div class="form-section">
                                    <span class="num">2</span> Equipo o servicio afectado
                                </div>

                                <div class="f-grid-2">
                                    <div class="f-field">
                                        <label class="f-label" for="id_tipo">Tipo de equipo <span class="f-required">*</span></label>
                                        <select id="id_tipo" name="id_tipo" class="f-select" required>
                                            <option value="">Seleccione...</option>
                                            <?php foreach ($types as $type): ?>
                                                <option value="<?php echo (int) $type['id']; ?>"><?php echo e($type['tipo']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="f-field">
                                        <label class="f-label" for="id_marca">Marca <span class="f-required">*</span></label>
                                        <select id="id_marca" name="id_marca" class="f-select" required>
                                            <option value="">Seleccione...</option>
                                            <?php foreach ($brands as $brand): ?>
                                                <option value="<?php echo (int) $brand['id']; ?>"><?php echo e($brand['marca']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <span class="num">3</span> Detalle de la falla
                                </div>

                                <div class="f-field">
                                    <label class="f-label" for="descripcion">Descripción de la falla <span class="f-required">*</span></label>
                                    <textarea id="descripcion" name="descripcion" class="f-textarea" rows="6" required maxlength="2000"
                                              placeholder="Ej: La computadora no enciende desde esta mañana. Se revisó el cable de energía y el tomacorriente funciona correctamente..."></textarea>
                                    <span id="descCount" class="char-count">0 / 2000</span>
                                    <p class="f-hint">Incluye qué equipo falla, desde cuándo ocurre y qué mensajes o síntomas observas.</p>
                                </div>

                                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                                    <div class="f-hint" data-draft-status style="margin:0;"></div>
                                    <button type="submit" class="f-btn f-btn--primary f-btn--lg">
                                        <i class="fas fa-paper-plane" aria-hidden="true"></i>
                                        Registrar ticket
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="f-alert f-alert--danger" role="alert" data-persist>
                                <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
                                <p>No se encontró información del solicitante. Verifique que su cuenta tenga cédula registrada o inicie sesión nuevamente.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <aside class="form-aside">
                    <div class="f-card">
                        <div class="f-card__header">
                            <h2 class="f-card__title"><i class="fas fa-circle-info" aria-hidden="true"></i> Antes de enviar</h2>
                        </div>
                        <div class="f-card__body">
                            <ul class="check-list">
                                <li><i class="fas fa-check-circle" aria-hidden="true"></i> Selecciona el área correcta: así el ticket llega al equipo indicado.</li>
                                <li><i class="fas fa-check-circle" aria-hidden="true"></i> Describe el problema con palabras claras y sin datos sensibles.</li>
                                <li><i class="fas fa-check-circle" aria-hidden="true"></i> Si el equipo no enciende, indica si tiene carga o conexión eléctrica.</li>
                                <li><i class="fas fa-check-circle" aria-hidden="true"></i> Tu borrador se guarda automáticamente mientras escribes.</li>
                            </ul>
                        </div>
                    </div>

                    <div class="f-card">
                        <div class="f-card__body">
                            <div class="f-eyebrow" style="margin-bottom:6px;">Importante</div>
                            <p style="margin:0;color:var(--f-muted);font-size:.8rem;line-height:1.55;">
                                El ticket quedará disponible para que un técnico del área lo acepte.
                                Podrás seguir su avance desde <strong>Mis tickets</strong>.
                            </p>
                            <a href="ver_tickets.php" class="f-btn f-btn--light f-btn--sm f-btn--block f-mt-4">
                                <i class="fas fa-list-check" aria-hidden="true"></i> Ver mis tickets
                            </a>
                        </div>
                    </div>
                </aside>
            </div>
        </main>

        <footer class="f-footer">
            <strong>FONDAS</strong> · Fondo para el Desarrollo Agrario Socialista (Venezuela)<br>
            Desarrollado por el Departamento de Tecnología e Información © 2026
        </footer>
    </div>

    <script src="assets/theme/fondas-ui.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const area = document.getElementById('area_problema');
        const tipo = document.getElementById('id_tipo');
        const marca = document.getElementById('id_marca');
        const areaInfo = document.getElementById('area_info');
        const csrf = document.querySelector('meta[name="csrf-token"]').content;

        const areaDescriptions = {
            'Soporte': 'Soporte Técnico: para problemas con computadoras, impresoras, redes y equipo de escritorio.',
            'Infraestructura': 'Infraestructura: para cableado, servidores, switches, routers, firewall y equipos de red.',
            'Desarrollo': 'Desarrollo: para aplicaciones, software administrativo, sistemas y servicios de programación.',
            'Impresoras y Toner': 'Impresoras y Tóner: para impresoras, multifuncionales, plotters y consumo de tóner/cartuchos.',
            'SIGA': 'SIGA: para solicitudes relacionadas con el sistema SIGA y funciones administrativas especializadas.'
        };

        function showAreaInfo(value) {
            if (areaInfo) {
                areaInfo.textContent = areaDescriptions[value] || 'Seleccione el área para ver más detalles sobre el tipo de requerimiento.';
            }
        }

        function loadOptions(areaVal) {
            if (!areaVal) return;
            const body = new URLSearchParams({ area: areaVal, _csrf: csrf });
            fetch('ajax/get_options.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            })
            .then(function (resp) { return resp.json(); })
            .then(function (data) {
                if (data.types) {
                    tipo.innerHTML = '<option value="">Seleccione...</option>';
                    data.types.forEach(function (item) {
                        const option = document.createElement('option');
                        option.value = item.id;
                        option.textContent = item.tipo;
                        tipo.appendChild(option);
                    });
                }
                if (data.brands) {
                    marca.innerHTML = '<option value="">Seleccione...</option>';
                    data.brands.forEach(function (item) {
                        const option = document.createElement('option');
                        option.value = item.id;
                        option.textContent = item.marca;
                        marca.appendChild(option);
                    });
                }
            })
            .catch(function (error) { console.error('Error cargando opciones:', error); });
        }

        if (area) {
            area.addEventListener('change', function (event) {
                showAreaInfo(event.target.value);
                loadOptions(event.target.value);
            });
            if (area.value) {
                showAreaInfo(area.value);
                loadOptions(area.value);
            }
        }

        // Contador de caracteres para la descripción.
        const descripcion = document.getElementById('descripcion');
        const descCount = document.getElementById('descCount');
        if (descripcion && descCount) {
            function updateCount() {
                const length = descripcion.value.length;
                descCount.textContent = length + ' / 2000';
                descCount.classList.toggle('is-near', length >= 1600 && length < 2000);
                descCount.classList.toggle('is-over', length >= 2000);
            }
            descripcion.addEventListener('input', updateCount);
            updateCount();
        }
    });
    </script>
</body>
</html>
