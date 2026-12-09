<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(home_url());
}

$errorMessage = '';
if (isset($_GET['error'])) {
    $errorCode = (string) $_GET['error'];
    $errorMessage = match ($errorCode) {
        'no_registrado' => 'Cédula no registrada. Por favor regístrese.',
        'sin_clave' => 'Aún no ha creado su contraseña. Vaya a Registrarse.',
        'clave_incorrecta', '1' => 'Cédula o contraseña incorrecta.',
        'bloqueado' => 'Cuenta bloqueada temporalmente por intentos fallidos. Intente más tarde.',
        'inactivo' => 'La cuenta no está activa. Contacte a la oficina de tecnología.',
        default => '',
    };
}
?>
<!DOCTYPE html>
<html lang="es" translate="no">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso al Sistema - FONDAS</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light">

    <!-- Imagen de fondo anticipada: evita el "salto" al cargar -->
    <link rel="preload" as="image" href="img/logo4.png">

    <link rel="stylesheet" href="assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">

    <style>
        .auth-hint {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin-top: 16px;
            padding: 11px 13px;
            border-radius: 12px;
            background: var(--f-green-50);
            border: 1px solid var(--f-line);
            color: var(--f-muted);
            font-size: .74rem;
            line-height: 1.5;
        }
        .auth-hint i { color: var(--f-green-600); margin-top: 2px; }

        .auth-badge {
            position: absolute;
            left: 22px;
            bottom: 22px;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 9px 14px;
            border-radius: 999px;
            color: #fff;
            background: rgba(7, 43, 25, .62);
            border: 1px solid rgba(255, 255, 255, .22);
            font-size: .72rem;
            font-weight: 600;
            letter-spacing: .03em;
        }
        .auth-badge i { color: #9be8bd; }

        .auth-form .f-field:last-of-type { margin-bottom: 14px; }

        @media (max-width: 900px) { .auth-badge { display: none; } }
    </style>
</head>
<body class="f-body">

    <main class="f-auth" style="background-image: url('img/logo4.png');">
        <div class="auth-badge">
            <i class="fas fa-shield-halved" aria-hidden="true"></i>
            Acceso institucional seguro
        </div>

        <div class="f-auth__panel">
            <img src="img/logo1.png" alt="Logo FONDAS" class="f-auth__logo" width="158" height="60"
                 decoding="async" fetchpriority="high">

            <h1 class="f-auth__title">Sistema de Gestión de Incidencias</h1>
            <p class="f-auth__subtitle">Ingrese con su cédula y contraseña institucional para continuar.</p>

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

            <?php if ($errorMessage !== ''): ?>
                <div class="f-alert f-alert--danger" role="alert" data-persist>
                    <i class="fas fa-triangle-exclamation" aria-hidden="true"></i>
                    <p><?php echo e($errorMessage); ?></p>
                </div>
                <script>
                    // Limpiar la URL para que el error no reaparezca al recargar.
                    if (window.history.replaceState) {
                        window.history.replaceState(null, '', window.location.pathname);
                    }
                </script>
            <?php endif; ?>

            <form action="validar_login.php" method="POST" autocomplete="on" class="auth-form">
                <?php echo csrf_field(); ?>

                <div class="f-field">
                    <label class="f-label" for="ci">Cédula de identidad</label>
                    <div class="f-input-group">
                        <select name="tipo_doc" class="f-select" required translate="no" aria-label="Tipo de documento">
                            <option value="V" selected>V</option>
                            <option value="E">E</option>
                            <option value="J">J</option>
                        </select>
                        <input type="text" id="ci" name="ci" class="f-input" placeholder="Ej: 12345678"
                               inputmode="numeric" maxlength="15" autocomplete="username"
                               pattern="[0-9]{5,15}"
                               title="Ingrese solo números (entre 5 y 15 dígitos)"
                               oninput="this.value = this.value.replace(/\D/g, '').slice(0, 15);"
                               autofocus required>
                    </div>
                </div>

                <div class="f-field">
                    <label class="f-label" for="loginPassword">Contraseña</label>
                    <div class="f-input-wrap">
                        <input type="password" id="loginPassword" name="password" class="f-input"
                               placeholder="Ingrese su contraseña" autocomplete="current-password"
                               enterkeyhint="go" required>
                        <button type="button" class="f-input-wrap__btn"
                                data-password-toggle="#loginPassword"
                                aria-label="Mostrar u ocultar contraseña">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="f-auth__links">
                    <a href="gestion_clave.php"><i class="fas fa-key" aria-hidden="true"></i> ¿Olvidó su contraseña?</a>
                    <a href="registro_usuario.php"><i class="fas fa-user-plus" aria-hidden="true"></i> Crear cuenta</a>
                </div>

                <button type="submit" class="f-btn f-btn--primary f-btn--lg f-btn--block">
                    <i class="fas fa-arrow-right-to-bracket" aria-hidden="true"></i>
                    Ingresar al sistema
                </button>
            </form>

            <div class="auth-hint">
                <i class="fas fa-circle-info" aria-hidden="true"></i>
                <span>Si es su primer acceso, registre su cuenta con la cédula y extensión asignadas antes de iniciar sesión.</span>
            </div>

            <div class="f-auth__footer">
                <strong>FONDAS</strong> · Fondo para el Desarrollo Agrario Socialista<br>
                Departamento de Tecnología e Información © 2026
            </div>
        </div>
    </main>

    <script src="assets/theme/fondas-ui.js"></script>
</body>
</html>
