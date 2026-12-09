<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

$token = trim((string) ($_GET['token'] ?? ''));

if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    flash('danger', 'El enlace de recuperación no es válido. Solicite uno nuevo.');
    redirect('gestion_clave.php');
}

try {
    $db = (new Database())->getConnection();
    $stmt = $db->prepare(
        'SELECT id, user_type, ci, expires_at
         FROM password_resets
         WHERE token_hash = :hash AND used_at IS NULL AND expires_at > NOW()
         LIMIT 1'
    );
    $stmt->execute([':hash' => password_reset_hash($token)]);
    $reset = $stmt->fetch();

    if (!$reset) {
        flash('danger', 'El enlace de recuperación expiró o ya fue utilizado. Solicite uno nuevo.');
        redirect('gestion_clave.php');
    }
} catch (Throwable $exception) {
    app_log('Error al validar token de recuperación', ['error' => $exception->getMessage()]);
    flash('danger', 'No se pudo validar el enlace. Intente de nuevo.');
    redirect('gestion_clave.php');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FONDAS - Nueva Contraseña</title>
    <link rel="stylesheet" href="assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
</head>
<body class="f-body">
    <main class="f-auth" style="background-image: url('img/logo5.png');">
        <div class="f-auth__panel">
            <img src="img/logo1.png" alt="FONDAS" class="f-auth__logo">

            <h1 class="f-auth__title">Crear nueva contraseña</h1>
            <p class="f-auth__subtitle">
                Usuario: <strong><?php echo e($reset['ci']); ?></strong><br>
                El enlace vence el <?php echo e(date('d/m/Y h:i A', strtotime((string) $reset['expires_at']))); ?>.
            </p>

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

            <form action="guardar_clave.php" method="POST" onsubmit="return validar();">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="token" value="<?php echo e($token); ?>">

                <div class="f-field">
                    <label class="f-label" for="p1">Contraseña nueva</label>
                    <div class="f-input-wrap">
                        <input type="password" name="p1" id="p1" class="f-input" placeholder="Mínimo 10 caracteres"
                               required minlength="10" autocomplete="new-password" autofocus
                               data-password-strength="#passStrength">
                        <button type="button" class="f-input-wrap__btn" data-password-toggle="#p1"
                                aria-label="Mostrar u ocultar contraseña">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="f-strength" id="passStrength">
                        <div class="f-strength__track"><div class="f-strength__bar"></div></div>
                        <div class="f-strength__text">Use al menos 10 caracteres, con mayúscula, minúscula y número.</div>
                    </div>
                </div>

                <div class="f-field">
                    <label class="f-label" for="p2">Confirmar contraseña</label>
                    <div class="f-input-wrap">
                        <input type="password" name="p2" id="p2" class="f-input" placeholder="Repita la contraseña"
                               required minlength="10" autocomplete="new-password">
                        <button type="button" class="f-input-wrap__btn" data-password-toggle="#p2"
                                aria-label="Mostrar u ocultar contraseña">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="f-btn f-btn--primary f-btn--lg f-btn--block">
                    <i class="fas fa-lock" aria-hidden="true"></i>
                    Guardar contraseña
                </button>
            </form>

            <div class="f-auth__footer">
                <a href="login.php"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al inicio de sesión</a>
            </div>
        </div>
    </main>

    <script src="assets/theme/fondas-ui.js"></script>
    <script>
        function validar() {
            if (document.getElementById('p1').value !== document.getElementById('p2').value) {
                alert('Las contraseñas no coinciden');
                return false;
            }
            return true;
        }
    </script>
</body>
</html>
