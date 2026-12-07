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
    <style>
        body, html { height: 100%; margin: 0; font-family: 'Segoe UI', sans-serif; }
        .bg { background-image: url("img/logo5.png"); height: 100%; background-position: center; background-size: cover; display: flex; justify-content: center; align-items: center; }
        .box { background: rgba(255, 255, 255, 0.96); width: 380px; padding: 40px; border-radius: 10px; text-align: center; box-shadow: 0 10px 25px rgba(0,0,0,0.3); }
        .btn-verde { background: #2e7d32; color: white; border: none; padding: 14px; width: 100%; border-radius: 5px; cursor: pointer; font-weight: bold; margin-top: 15px; transition: 0.3s; }
        .btn-verde:hover { background: #1b5e20; }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        h3 { color: #2e7d32; }
        .alerta { padding: 10px; border-radius: 5px; margin-bottom: 12px; font-size: 13px; font-weight: bold; background: #f8d7da; color: #842029; border: 1px solid #f5c2c7; }
        .aviso { font-size: 13px; color: #666; }
    </style>
</head>
<body>
    <div class="bg">
        <div class="box">
            <img src="img/logo1.png" style="width: 140px; margin-bottom: 20px;" alt="FONDAS">
            <h3>Crear Contraseña</h3>

            <?php foreach (flashes() as $flash): ?>
                <div class="alerta"><?php echo e($flash['message']); ?></div>
            <?php endforeach; ?>

            <p class="aviso">
                Usuario: <strong><?php echo e($reset['ci']); ?></strong><br>
                Use al menos 8 caracteres. El enlace vence el
                <?php echo e(date('d/m/Y H:i', strtotime((string) $reset['expires_at']))); ?>.
            </p>

            <form action="guardar_clave.php" method="POST" onsubmit="return validar();">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="token" value="<?php echo e($token); ?>">
                <input type="password" name="p1" id="p1" placeholder="Contraseña nueva" required minlength="8" autocomplete="new-password">
                <input type="password" name="p2" id="p2" placeholder="Confirmar contraseña" required minlength="8" autocomplete="new-password">
                <button type="submit" class="btn-verde">GUARDAR CONTRASEÑA</button>
            </form>

            <a href="login.php" style="display:block; margin-top:20px; color:#2e7d32; font-size:13px; text-decoration:none; font-weight:500;">← Volver al inicio</a>
        </div>
    </div>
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
