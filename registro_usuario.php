<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

// Manejo de peticiones AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verify_csrf();

    // 1. Verificar cédula y extensión contra el sistema FONDAS
    if ($_POST['action'] === 'consultar_cne') {
        $cedula = normalize_ci($_POST['cedula'] ?? '');
        $extension = (int) ($_POST['extension'] ?? 0);

        if ($cedula === '' || $extension <= 0) {
            json_response(['status' => 'error', 'message' => 'Debe indicar cédula y extensión.'], 422);
        }

        if (!rate_limit_hit('registro_consulta', 10, 300)) {
            json_response(['status' => 'error', 'message' => 'Demasiadas consultas. Espere unos minutos.'], 429);
        }

        try {
            $db = (new Database())->getConnection();
            $stmt = $db->prepare(
                'SELECT ci, nombre, password, extension, estatus_cuenta
                 FROM solicitante WHERE ci = :ci LIMIT 1'
            );
            $stmt->execute([':ci' => $cedula]);
            $existente = $stmt->fetch();

            if (!$existente || (int) $existente['extension'] !== $extension) {
                json_response([
                    'status' => 'error',
                    'message' => 'Los datos no coinciden con un trabajador registrado. Verifique su cédula y extensión o diríjase a la oficina de tecnología.',
                ], 404);
            }

            if (!empty($existente['password'])) {
                json_response([
                    'status' => 'error',
                    'message' => 'Esta cédula ya posee una cuenta activa. Inicie sesión o recupere su contraseña.',
                ], 409);
            }

            if (($existente['estatus_cuenta'] ?? '') === 'Bloqueado') {
                json_response([
                    'status' => 'error',
                    'message' => 'La cuenta está bloqueada. Contacte a la oficina de tecnología.',
                ], 403);
            }

            json_response([
                'status' => 'success',
                'data' => ['nombre' => $existente['nombre']],
            ]);
        } catch (Throwable $exception) {
            app_log('Error en consulta de registro', ['error' => $exception->getMessage()]);
            json_response(['status' => 'error', 'message' => 'Error de validación en el sistema.'], 500);
        }
    }

    // 2. Activar cuenta existente
    if ($_POST['action'] === 'registrar') {
        $cedula = normalize_ci($_POST['cedula'] ?? '');
        $extension = (int) ($_POST['extension'] ?? 0);
        $ubicacion = trim((string) ($_POST['ubicacion'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConf = (string) ($_POST['password_conf'] ?? '');

        if ($cedula === '' || $extension <= 0 || $ubicacion === '' || $password === '') {
            json_response(['status' => 'error', 'message' => 'Todos los campos son obligatorios.'], 422);
        }

        if (!valid_password($password)) {
            json_response(['status' => 'error', 'message' => 'La contraseña debe tener al menos 8 caracteres.'], 422);
        }

        if ($password !== $passwordConf) {
            json_response(['status' => 'error', 'message' => 'Las contraseñas no coinciden.'], 422);
        }

        try {
            $db = (new Database())->getConnection();
            $stmt = $db->prepare(
                'SELECT ci, nombre, extension, password, estatus_cuenta
                 FROM solicitante WHERE ci = :ci LIMIT 1'
            );
            $stmt->execute([':ci' => $cedula]);
            $solicitante = $stmt->fetch();

            if (!$solicitante || (int) $solicitante['extension'] !== $extension) {
                json_response(['status' => 'error', 'message' => 'Los datos no coinciden con un trabajador registrado.'], 404);
            }

            if (!empty($solicitante['password'])) {
                json_response(['status' => 'error', 'message' => 'Esta cédula ya posee una contraseña activa.'], 409);
            }

            if (($solicitante['estatus_cuenta'] ?? '') === 'Bloqueado') {
                json_response(['status' => 'error', 'message' => 'La cuenta está bloqueada. Contacte a la oficina de tecnología.'], 403);
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $update = $db->prepare(
                'UPDATE solicitante
                 SET nombre = :nombre, ubicacion = :ubicacion, password = :password,
                     estatus_cuenta = :estatus, intentos_fallidos = 0, ultimo_intento_fallido = NULL
                 WHERE ci = :ci'
            );
            $update->execute([
                ':ci' => $cedula,
                ':nombre' => $solicitante['nombre'],
                ':ubicacion' => $ubicacion,
                ':password' => $hash,
                ':estatus' => 'Activo',
            ]);

            audit_log($db, 'Registro de Cuenta', 'El usuario activó su cuenta.', $solicitante['nombre'], client_ip());
            json_response(['status' => 'success']);
        } catch (Throwable $exception) {
            app_log('Error al registrar cuenta', ['error' => $exception->getMessage()]);
            json_response(['status' => 'error', 'message' => 'Error al registrar. Intente de nuevo.'], 500);
        }
    }

    json_response(['status' => 'error', 'message' => 'Acción no reconocida.'], 400);
}
?>
<!DOCTYPE html>
<html lang="es" translate="no">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta name="google" content="notranslate">
    <title>Registro de Usuario - FONDAS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { 
            background-image: url("img/logo4.png");
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Outfit', 'Segoe UI', Tahoma, sans-serif;
            margin: 0;
            overflow: hidden;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .registro-box {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.25), rgba(255, 255, 255, 0.1));
            width: 100%;
            max-width: 500px;
            padding: 45px;
            border-radius: 24px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.5);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.4);
            animation: fadeInUp 0.8s ease-out;
        }

        .logo-top {
            width: 160px;
            margin-bottom: 30px;
            display: block;
            margin-left: auto;
            margin-right: auto;
            filter: drop-shadow(0 0 15px rgba(255, 255, 255, 0.9));
        }

        .form-label {
            color: #ffffff !important;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.3);
            font-size: 13px;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .form-control {
            background: rgba(255, 255, 255, 0.9) !important;
            border: 1px solid transparent;
            border-radius: 10px;
            padding: 12px 15px;
            transition: all 0.3s;
        }

        .form-control:focus {
            background: #ffffff !important;
            border-color: #2e7d32;
            box-shadow: 0 0 15px rgba(46, 125, 50, 0.4);
            transform: scale(1.01);
        }

        .btn-green {
            background: linear-gradient(90deg, #2e7d32, #1b5e20);
            color: white;
            font-weight: 800;
            border: none;
            border-radius: 12px;
            padding: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 10px 20px rgba(46, 125, 50, 0.3);
            transition: 0.3s;
        }

        .btn-green:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 15px 25px rgba(46, 125, 50, 0.5);
            filter: brightness(1.1);
        }

        .btn-green:disabled { opacity: 0.6; cursor: not-allowed; }

        #btnCNE {
            border-radius: 0 10px 10px 0;
            background-color: #2e7d32;
            color: white;
            border: none;
            font-weight: bold;
            padding: 0 20px;
        }

        #btnCNE:hover { background-color: #1b5e20; }
        .spinner-border { width: 1rem; height: 1rem; display: none; }
    </style>
</head>
<body>

<div class="registro-box">
    <img src="img/logo1.png" alt="Logo FONDAS" class="logo-top">
    <h4 class="text-center mb-4" style="color: #2e7d32; font-weight: bold;">Crear Cuenta</h4>

    <form id="formRegistro" onsubmit="registrarUsuario(event)">
        <label class="form-label fw-bold">Cédula de Identidad</label>
        <div class="input-group mb-3">
            <input type="text" id="cedula" class="form-control" inputmode="numeric" maxlength="15" pattern="[0-9]{5,15}" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 15);" placeholder="Ej: 12345678" required>
            <button class="btn btn-outline-secondary" type="button" id="btnCNE" onclick="consultarCNE()" title="Verificar datos">
                <span class="spinner-border spinner-border-sm me-1" id="spinnerCNE"></span>
                <i class="bi bi-search"></i>
            </button>
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold">Extensión Telefónica</label>
            <input type="text" id="extension" class="form-control" inputmode="numeric" maxlength="10" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 10);" placeholder="Ej: 5006" required>
            <div class="form-text text-white small">Dato de validación asignado por la oficina de tecnología.</div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold">Nombre</label>
            <input type="text" id="nombre" class="form-control bg-light" readonly required placeholder="Se autocompletará">
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold">Gerencia / Ubicación</label>
            <input type="text" id="ubicacion" class="form-control" required placeholder="Ej: Gerencia de Tecnología">
        </div>

        <div class="row">
            <div class="col-6 mb-3">
                <label class="form-label fw-bold">Contraseña</label>
                <input type="password" id="password" class="form-control" minlength="8" placeholder="Mín. 8 caracteres" required>
            </div>
            <div class="col-6 mb-3">
                <label class="form-label fw-bold">Confirmar</label>
                <input type="password" id="password_conf" class="form-control" minlength="8" placeholder="Repita la clave" required>
            </div>
        </div>

        <button type="submit" class="btn btn-green w-100 py-2 mt-2" id="btnSubmit" disabled>REGISTRARME</button>
        
        <div class="text-center mt-3">
            <a href="login.php" onclick="confirmarVolver(event)" class="text-decoration-none" style="color: #ffffff; font-size: 14px; text-shadow: 1px 1px 2px rgba(0,0,0,0.5);">← Volver al Login</a>
        </div>
    </form>
</div>

<script>
let statePushed = false;

document.getElementById('formRegistro').addEventListener('input', function() {
    if (!statePushed) {
        window.history.pushState({preventBack: true}, null, window.location.href);
        statePushed = true;
    }
});

window.onpopstate = function(e) {
    if (statePushed) {
        window.history.pushState({preventBack: true}, null, window.location.href);
        Swal.fire({
            title: '¿Está seguro de volver?',
            text: "Hay datos sin guardar.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, salir'
        }).then((result) => {
            if (result.isConfirmed) {
                statePushed = false;
                window.history.back();
            }
        });
    }
};

function confirmarVolver(e) {
    const ci = document.getElementById('cedula').value.trim();
    if (ci) {
        e.preventDefault();
        Swal.fire({
            title: '¿Está seguro?',
            text: "Perderá su progreso.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sí, volver'
        }).then((result) => {
            if (result.isConfirmed) {
                window.onpopstate = null;
                window.location.href = 'login.php';
            }
        });
    }
}

function consultarCNE() {
    const ci = document.getElementById('cedula').value.trim();
    const extension = document.getElementById('extension').value.trim();
    if (!ci) {
        Swal.fire('Atención', 'Ingrese una cédula primero.', 'warning');
        return;
    }
    if (!extension) {
        Swal.fire('Atención', 'Ingrese su extensión telefónica.', 'warning');
        document.getElementById('extension').focus();
        return;
    }

    const btn = document.getElementById('btnCNE');
    const spinner = document.getElementById('spinnerCNE');
    btn.disabled = true;
    spinner.style.display = 'inline-block';

    const fd = new FormData();
    fd.append('_csrf', document.querySelector('meta[name="csrf-token"]').content);
    fd.append('action', 'consultar_cne');
    fd.append('cedula', ci);
    fd.append('extension', extension);

    fetch('registro_usuario.php', {
        method: 'POST',
        body: fd
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        spinner.style.display = 'none';

        if (data.status === 'success') {
            document.getElementById('nombre').value = data.data.nombre;
            document.getElementById('nombre').readOnly = true;
            document.getElementById('nombre').classList.add('bg-light');
            document.getElementById('btnSubmit').disabled = false;
            Swal.fire({ icon: 'success', title: 'Verificado', text: 'Identidad validada.', timer: 1500, showConfirmButton: false });
            document.getElementById('ubicacion').focus();
        } else {
            document.getElementById('nombre').value = '';
            document.getElementById('btnSubmit').disabled = true;
            Swal.fire({ icon: 'warning', title: 'No se pudo verificar', text: data.message || 'Verifique sus datos.', confirmButtonColor: '#2e7d32' });
        }
    })
    .catch(err => {
        btn.disabled = false;
        spinner.style.display = 'none';
        document.getElementById('btnSubmit').disabled = true;
        Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo validar la identidad. Intente de nuevo.', confirmButtonColor: '#2e7d32' });
    });
}

function registrarUsuario(e) {
    e.preventDefault();
    if (document.getElementById('btnSubmit').disabled) {
        return;
    }

    const fd = new FormData();
    fd.append('_csrf', document.querySelector('meta[name="csrf-token"]').content);
    fd.append('action', 'registrar');
    fd.append('cedula', document.getElementById('cedula').value.trim());
    fd.append('extension', document.getElementById('extension').value.trim());
    fd.append('nombre', document.getElementById('nombre').value.trim());
    fd.append('ubicacion', document.getElementById('ubicacion').value.trim());
    fd.append('password', document.getElementById('password').value);
    fd.append('password_conf', document.getElementById('password_conf').value);

    document.getElementById('btnSubmit').disabled = true;
    fetch('registro_usuario.php', { method: 'POST', body: fd })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({ icon: 'success', title: 'Registro Exitoso', confirmButtonColor: '#2e7d32' }).then(() => { window.location.href = 'login.php'; });
        } else {
            document.getElementById('btnSubmit').disabled = false;
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(err => {
        document.getElementById('btnSubmit').disabled = false;
        Swal.fire('Error', 'Error al procesar.', 'error');
    });
}
</script>

<!-- Botón flotante de ayuda -->
<a href="manual_usuario_fondas.html?v=ext" style="position: fixed; bottom: 25px; right: 25px; background-color: #2e7d32; color: white; width: 55px; height: 55px; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 26px; text-decoration: none; box-shadow: 0 4px 15px rgba(46, 125, 50, 0.4); z-index: 1000;" target="_blank" title="¿Necesitas ayuda? Ver Manual">
    <i class="bi bi-question-lg"></i>
</a>

</body>
</html>
