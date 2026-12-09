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
            json_response(['status' => 'error', 'message' => password_policy_error($password) ?? 'La contraseña no cumple la política de seguridad.'], 422);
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Usuario - FONDAS</title>
    <link rel="stylesheet" href="assets/theme/fondas-ui.css">
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.css">
    <script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <style>
        .registro-auth { justify-content: center; padding: 22px; overflow-y: auto; }
        .registro-box {
            width: min(540px, 100%);
            max-height: none;
            padding: 34px 32px 30px;
        }
        .registro-box .f-auth__logo { width: 142px; margin-bottom: 10px; }
        .registro-box .f-auth__subtitle { margin-bottom: 18px; }
        .registro-box .form-label { color: #fff; }
        .registro-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 14px;
        }
        .registro-box .f-field { margin-bottom: 14px; }
        .registro-box .f-label { color: var(--f-green-900); }
        .registro-box .f-input,
        .registro-box .f-select { background: rgba(255, 255, 255, .94); }
        .registro-box .f-input[readonly] { background: #eef5f1; }
        .registro-box .f-input-group .f-btn { padding: 0 18px; }
        .registro-box .f-strength { margin-top: 7px; }
        .btn-help {
            position: fixed;
            right: 22px;
            bottom: 22px;
            width: 52px;
            height: 52px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, var(--f-green-600), var(--f-green-800));
            color: #fff;
            font-size: 1.2rem;
            text-decoration: none;
            box-shadow: 0 16px 34px rgba(23, 114, 69, .35);
            border: 2px solid rgba(255, 255, 255, .7);
            transition: transform .2s ease, box-shadow .2s ease;
            z-index: 1000;
        }
        .btn-help:hover { transform: translateY(-3px) scale(1.03); color: #fff; box-shadow: 0 20px 40px rgba(23, 114, 69, .45); }
        @media (max-width: 480px) {
            .registro-box { padding: 26px 18px; }
            .registro-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="f-body">

    <main class="f-auth registro-auth" style="background-image: url('img/logo4.png');">
        <div class="f-auth__panel registro-box">
            <img src="img/logo1.png" alt="Logo FONDAS" class="f-auth__logo">

            <h1 class="f-auth__title">Crear cuenta</h1>
            <p class="f-auth__subtitle">Valida tu identidad institucional y define tu contraseña de acceso.</p>

            <form id="formRegistro" onsubmit="registrarUsuario(event)">
                <div class="f-field">
                    <label class="f-label" for="cedula">Cédula de identidad</label>
                    <div class="f-input-group">
                        <input type="text" id="cedula" class="f-input" inputmode="numeric" maxlength="15"
                               pattern="[0-9]{5,15}" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 15);"
                               placeholder="Ej: 12345678" autocomplete="username" required>
                        <button class="f-btn f-btn--primary" type="button" id="btnCNE" onclick="consultarCNE()" title="Verificar datos">
                            <span class="f-spinner" id="spinnerCNE" aria-hidden="true"></span>
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <span>Verificar</span>
                        </button>
                    </div>
                    <p class="f-hint">Usa la cédula registrada en la oficina de tecnología.</p>
                </div>

                <div class="f-field">
                    <label class="f-label" for="extension">Extensión telefónica</label>
                    <input type="text" id="extension" class="f-input" inputmode="numeric" maxlength="10"
                           oninput="this.value = this.value.replace(/\D/g, '').slice(0, 10);"
                           placeholder="Ej: 5006" autocomplete="off" required>
                    <p class="f-hint">Dato de validación asignado por la oficina de tecnología.</p>
                </div>

                <div class="f-field">
                    <label class="f-label" for="nombre">Nombre completo</label>
                    <input type="text" id="nombre" class="f-input" readonly required placeholder="Se autocompletará al verificar">
                </div>

                <div class="f-field">
                    <label class="f-label" for="ubicacion">Gerencia / Ubicación</label>
                    <input type="text" id="ubicacion" class="f-input" required placeholder="Ej: Gerencia de Tecnología">
                </div>

                <div class="registro-grid">
                    <div class="f-field">
                        <label class="f-label" for="password">Contraseña</label>
                        <div class="f-input-wrap">
                            <input type="password" id="password" class="f-input" minlength="10"
                                   placeholder="Mín. 10 caracteres" autocomplete="new-password" required
                                   data-password-strength="#regStrength">
                            <button type="button" class="f-input-wrap__btn" data-password-toggle="#password"
                                    aria-label="Mostrar u ocultar contraseña">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <div class="f-field">
                        <label class="f-label" for="password_conf">Confirmar contraseña</label>
                        <div class="f-input-wrap">
                            <input type="password" id="password_conf" class="f-input" minlength="10"
                                   placeholder="Repita la clave" autocomplete="new-password" required>
                            <button type="button" class="f-input-wrap__btn" data-password-toggle="#password_conf"
                                    aria-label="Mostrar u ocultar contraseña">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="f-strength" id="regStrength">
                    <div class="f-strength__track"><div class="f-strength__bar"></div></div>
                    <div class="f-strength__text">Use al menos 10 caracteres, con mayúscula, minúscula y número.</div>
                </div>

                <button type="submit" class="f-btn f-btn--primary f-btn--lg f-btn--block" id="btnSubmit" disabled>
                    <i class="fas fa-user-plus" aria-hidden="true"></i>
                    Registrarme
                </button>

                <div class="f-auth__links" style="justify-content:center;margin-top:16px;margin-bottom:0;">
                    <a href="login.php" onclick="confirmarVolver(event)">
                        <i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al inicio de sesión
                    </a>
                </div>
            </form>

            <div class="f-auth__footer">
                <strong>FONDAS</strong> · Departamento de Tecnología e Información<br>
                Si sus datos no coinciden, acuda a la oficina de tecnología.
            </div>
        </div>
    </main>

    <a href="manual_usuario_fondas.html?v=ext" class="btn-help" target="_blank" title="¿Necesitas ayuda? Ver manual" aria-label="Abrir manual de ayuda">
        <i class="bi bi-question-lg" aria-hidden="true"></i>
    </a>

    <script src="assets/theme/fondas-ui.js"></script>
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
        btn.classList.add('is-loading');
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
            btn.classList.remove('is-loading');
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
            btn.classList.remove('is-loading');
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
</body>
</html>
