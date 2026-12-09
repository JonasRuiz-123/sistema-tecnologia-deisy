<?php
require_once __DIR__ . '/includes/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FONDAS - Recuperar / Activar Cuenta</title>
    <link rel="stylesheet" href="assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
</head>
<body class="f-body">
    <main class="f-auth" style="background-image: url('img/logo5.png');">
        <div class="f-auth__panel">
            <img src="img/logo1.png" alt="FONDAS" class="f-auth__logo">

            <h1 class="f-auth__title">Recuperar / Activar cuenta</h1>
            <p class="f-auth__subtitle">Verifique sus datos para restablecer el acceso.</p>

            <?php foreach (flashes() as $flash): ?>
                <?php
                $flashType = (string) ($flash['type'] ?? 'info');
                $alertClass = in_array($flashType, ['success', 'warning', 'danger'], true)
                    ? 'f-alert--' . $flashType
                    : 'f-alert--info';
                ?>
                <div class="f-alert <?php echo $alertClass; ?>" role="alert">
                    <i class="fas <?php echo $flashType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>" aria-hidden="true"></i>
                    <p><?php echo e($flash['message']); ?></p>
                </div>
            <?php endforeach; ?>

            <div class="f-alert f-alert--info" role="note">
                <i class="fas fa-circle-info" aria-hidden="true"></i>
                <p>Ingrese su cédula y su dato de validación:<br><strong>correo registrado para especialistas o extensión para solicitantes.</strong><br>
                   Si no tiene correo registrado, contacte a la oficina de tecnología.</p>
            </div>

            <form action="procesar_recuperacion.php" method="POST">
                <?php echo csrf_field(); ?>

                <div class="f-field">
                    <label class="f-label" for="ci">Cédula de identidad</label>
                    <input type="text" id="ci" name="ci" class="f-input" placeholder="Ej: 12345678"
                           inputmode="numeric" pattern="[0-9]+" title="Solo números" autocomplete="username"
                           autofocus required>
                </div>

                <div class="f-field">
                    <label class="f-label" for="verificacion">Dato de validación</label>
                    <input type="text" id="verificacion" name="verificacion" class="f-input"
                           placeholder="Correo o extensión" autocomplete="off" required>
                    <p class="f-hint">Especialistas: correo registrado. Solicitantes: extensión telefónica.</p>
                </div>

                <button type="submit" class="f-btn f-btn--primary f-btn--lg f-btn--block">
                    <i class="fas fa-shield-halved" aria-hidden="true"></i>
                    Verificar datos
                </button>
            </form>

            <div class="f-auth__footer">
                <a href="login.php"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al inicio de sesión</a>
            </div>
        </div>
    </main>

    <script src="assets/theme/fondas-ui.js"></script>
</body>
</html>
