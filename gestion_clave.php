<?php
require_once __DIR__ . '/includes/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>FONDAS - Recuperar / Activar Cuenta</title>
    <style>
        body, html { height: 100%; margin: 0; font-family: 'Segoe UI', sans-serif; overflow: hidden; }
        .bg { background-image: url("img/logo5.png"); height: 100%; background-position: center; background-size: cover; display: flex; justify-content: center; align-items: center; }
        .box { background: rgba(255, 255, 255, 0.95); width: 400px; padding: 40px; border-radius: 10px; text-align: center; box-shadow: 0 15px 35px rgba(0,0,0,0.4); }
        h3 { color: #2e7d32; text-transform: uppercase; margin-bottom: 15px; }
        .instrucciones { font-size: 13px; color: #666; margin-bottom: 25px; line-height: 1.4; }
        .instrucciones strong { color: #2e7d32; }
        input { width: 100%; padding: 12px; margin: 8px 0; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        .btn-verde { background: #2e7d32; color: white; border: none; padding: 14px; width: 100%; border-radius: 5px; cursor: pointer; font-weight: bold; margin-top: 15px; transition: 0.3s; }
        .btn-verde:hover { background: #1b5e20; }
        .alerta { padding: 10px; border-radius: 5px; margin-bottom: 12px; font-size: 13px; font-weight: bold; }
        .alerta-danger { background: #f8d7da; color: #842029; border: 1px solid #f5c2c7; }
        .alerta-success { background: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; }
    </style>
</head>
<body>
    <div class="bg">
        <div class="box">
            <img src="img/logo1.png" style="width: 150px; margin-bottom: 20px;" alt="FONDAS">

            <h3>Recuperar / Activar</h3>

            <?php foreach (flashes() as $flash): ?>
                <div class="alerta <?php echo $flash['type'] === 'success' ? 'alerta-success' : 'alerta-danger'; ?>">
                    <?php echo e($flash['message']); ?>
                </div>
            <?php endforeach; ?>

            <div class="instrucciones">
                Ingrese su Cédula y su dato de validación:<br>
                <strong>(ID para Especialistas o Extensión para Solicitantes)</strong>
            </div>

            <form action="procesar_recuperacion.php" method="POST">
                <?php echo csrf_field(); ?>
                <input type="text" name="ci" placeholder="Cédula de Identidad" pattern="[0-9]+" title="Solo números" required>
                <input type="text" name="verificacion" placeholder="ID o Extensión (Ej: 32 o 5006)" required>
                <button type="submit" class="btn-verde">VERIFICAR DATOS</button>
            </form>

            <a href="login.php" style="display:block; margin-top:20px; color:#2e7d32; font-size:13px; text-decoration:none; font-weight:500;">← Volver al inicio</a>
        </div>
    </div>
</body>
</html>
