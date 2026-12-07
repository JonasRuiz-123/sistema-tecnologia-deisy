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
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Ticket - FONDAS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; margin: 0; padding: 0; }
        .wrapper { width: 100%; margin: 0; }
        .cintillo-container { background: white; padding: 0; text-align: center; }
        .cintillo { width: 100%; height: 95px; object-fit: fill; display: block; margin: 0; }
        .card { border: none; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin-bottom: 40px; }
        .form-label { color: #2c3e50; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="cintillo-container">
        <img src="img/logo3.png" alt="Cintillo FONDAS" class="cintillo">
    </div>

    <nav style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; background-color: #2e7d32; color: white; padding: 12px 30px; box-shadow: 0 4px 10px rgba(0,0,0,0.15);">
        <div style="font-weight: bold; font-size: 1.1rem; display: flex; align-items: center;">
            <span style="margin-right: 8px;">📝</span> REGISTRO DE NUEVA SOLICITUD
        </div>
        <div style="display: flex; align-items: center; font-size: 0.9em; flex-wrap: wrap; gap: 15px;">
            <span style="background: white; color: #333; padding: 6px 15px; border-radius: 50px; font-weight: 500; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                Usuario: <strong><?php echo e($solicitante['nombre'] ?? $user['nombre']); ?></strong>
            </span>
            <a href="<?php echo e(home_url()); ?>" style="color: white; text-decoration: none; border: 1px solid white; padding: 6px 15px; border-radius: 50px; font-weight: bold;">Volver</a>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-9">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-0">
                        <div class="px-4 mt-4">
                            <h4 style="color: #2e7d32; font-weight: bold; border-bottom: 2px solid #2e7d32; padding-bottom: 10px;">
                                Registrar Nueva Solicitud
                            </h4>
                        </div>

                        <div class="p-4">
                            <hr>
                            <?php if ($solicitante): ?>
                                <div class="alert alert-success py-2">
                                    ✓ Trabajador verificado: <?php echo e($solicitante['nombre']); ?>.
                                </div>

                                <form action="procesar_registro.php" method="POST" class="row g-3">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="ci" value="<?php echo e($solicitante['ci']); ?>">

                                    <div class="col-md-6">
                                        <label class="form-label text-muted small">Cédula del Solicitante</label>
                                        <input type="text" class="form-control bg-light" readonly value="<?php echo e($solicitante['ci']); ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-muted small">Nombre</label>
                                        <input type="text" class="form-control bg-light" readonly value="<?php echo e($solicitante['nombre']); ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label text-muted small">Gerencia / Ubicación</label>
                                        <input type="text" class="form-control bg-light" readonly value="<?php echo e($solicitante['ubicacion'] ?? ''); ?>">
                                    </div>

                                    <div class="col-md-12 mt-3">
                                        <label class="form-label fw-bold">Área del Requerimiento</label>
                                        <select id="area_problema" name="area_problema" class="form-select border-primary" required>
                                            <option value="">Seleccione el área del problema...</option>
                                            <option value="Soporte">Soporte Técnico</option>
                                            <option value="Infraestructura">Infraestructura</option>
                                            <option value="Desarrollo">Desarrollo</option>
                                            <option value="Impresoras y Toner">Impresoras y Tóner</option>
                                            <option value="SIGA">SIGA</option>
                                        </select>
                                        <div id="area_info" class="form-text text-muted mt-1">Seleccione el área para ver más detalles sobre el tipo de requerimiento.</div>
                                        <div class="form-text">El ticket quedará disponible para que un técnico del área lo acepte.</div>
                                    </div>

                                    <div class="col-md-6 mt-3">
                                        <label class="form-label fw-bold">Tipo de Equipo</label>
                                        <select id="id_tipo" name="id_tipo" class="form-select" required>
                                            <option value="">Seleccione...</option>
                                            <?php foreach ($types as $type): ?>
                                                <option value="<?php echo (int) $type['id']; ?>"><?php echo e($type['tipo']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-6 mt-3">
                                        <label class="form-label fw-bold">Marca</label>
                                        <select id="id_marca" name="id_marca" class="form-select" required>
                                            <option value="">Seleccione...</option>
                                            <?php foreach ($brands as $brand): ?>
                                                <option value="<?php echo (int) $brand['id']; ?>"><?php echo e($brand['marca']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-12 mt-3">
                                        <label class="form-label fw-bold">Descripción de la Falla</label>
                                        <textarea name="descripcion" class="form-control" rows="4" required maxlength="2000" placeholder="Describa el problema detalladamente..."></textarea>
                                    </div>

                                    <div class="col-12 mt-4">
                                        <button type="submit" class="btn btn-lg w-100 shadow" style="background-color: #2e7d32; color: white; border: none; font-weight: bold;">
                                            REGISTRAR TICKET
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="alert alert-danger">
                                    No se encontró información del solicitante. Verifique que su cuenta tenga cédula registrada o inicie sesión nuevamente.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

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
});
</script>
</body>
</html>
