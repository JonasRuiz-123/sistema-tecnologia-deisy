<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_login();

$user = current_user();
$rol_sesion = (string) ($user['rol'] ?? '');
$nombre_usuario = (string) ($user['nombre'] ?? 'Usuario');
$v_param = is_solicitante() ? 'ext' : 'int';
$inicial_usuario = mb_strtoupper(mb_substr($nombre_usuario, 0, 1, 'UTF-8'), 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manual de Usuario - FONDAS</title>
    <link rel="stylesheet" href="assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <style>
        html, body { height: 100%; }
        .f-shell { height: 100vh; }
        .manual-stage {
            flex: 1 1 auto;
            min-height: 0;
            width: 100%;
            padding: 0;
            margin: 0;
            background: #fff;
            display: flex;
        }
        .manual-stage iframe {
            width: 100%;
            height: 100%;
            border: 0;
            display: block;
            background: #fff;
        }
    </style>
</head>
<body class="f-body">
    <div class="f-shell">
        <div class="f-cintillo">
            <img src="img/logo3.png" alt="Cintillo FONDAS">
        </div>

        <header class="f-topbar">
            <div class="f-topbar__left">
                <a href="<?php echo e(home_url()); ?>" class="f-brand">
                    <span class="f-brand__mark"><i class="fas fa-book-open" aria-hidden="true"></i></span>
                    <span class="f-brand__text">
                        <span class="f-brand__title">Manual de usuario</span>
                        <span class="f-brand__subtitle">Guía del sistema de incidencias</span>
                    </span>
                </a>
            </div>
            <div class="f-topbar__right">
                <span class="f-topbar__chip">
                    <span class="f-avatar" aria-hidden="true" style="width:28px;height:28px;flex-basis:28px;font-size:.7rem;"><?php echo e($inicial_usuario); ?></span>
                    <?php echo e($nombre_usuario); ?>
                </span>
                <a href="<?php echo e(home_url()); ?>" class="f-btn f-btn--ghost f-btn--sm">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Volver
                </a>
            </div>
        </header>

        <main class="manual-stage">
            <iframe src="manual_usuario_fondas.html?v=<?php echo $v_param; ?>&embed=true&t=<?php echo time(); ?>" title="Manual de usuario FONDAS"></iframe>
        </main>
    </div>
</body>
</html>
