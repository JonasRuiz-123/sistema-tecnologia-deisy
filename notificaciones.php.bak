<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

require_login();

$db = (new Database())->getConnection();
$user = current_user();
$tipo = (string) ($user['user_type'] ?? '');
$destinatario = $tipo === 'especialista' ? (string) ($user['id'] ?? '') : (string) ($user['ci'] ?? '');
$nombre_usuario = (string) ($user['nombre'] ?? 'Usuario');
$inicial_usuario = mb_strtoupper(mb_substr($nombre_usuario, 0, 1, 'UTF-8'), 'UTF-8');

$notificaciones = [];
try {
    // Al abrir la bandeja se marcan como leídas.
    $mark = $db->prepare(
        'UPDATE notificaciones SET leida = 1
         WHERE destinatario_tipo = :tipo AND destinatario_id = :id AND leida = 0'
    );
    $mark->execute([':tipo' => $tipo, ':id' => $destinatario]);

    $stmt = $db->prepare(
        'SELECT id, titulo, mensaje, url, leida, created_at
         FROM notificaciones
         WHERE destinatario_tipo = :tipo AND destinatario_id = :id
         ORDER BY created_at DESC, id DESC LIMIT 50'
    );
    $stmt->execute([':tipo' => $tipo, ':id' => $destinatario]);
    $notificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    app_log('Error al cargar notificaciones', ['error' => $exception->getMessage()]);
    flash('danger', 'No se pudieron cargar las notificaciones.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificaciones - FONDAS</title>
    <link rel="stylesheet" href="assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
</head>
<body class="f-body">
    <a class="f-skip-link" href="#contenido">Saltar al contenido</a>

    <div class="f-shell">
        <header class="f-topbar">
            <div class="f-topbar__left">
                <a href="<?php echo e(home_url()); ?>" class="f-brand">
                    <span class="f-brand__mark"><i class="fas fa-bell" aria-hidden="true"></i></span>
                    <span class="f-brand__text">
                        <span class="f-brand__title">Notificaciones</span>
                        <span class="f-brand__subtitle">Actividad de tus tickets</span>
                    </span>
                </a>
            </div>
            <div class="f-topbar__right">
                <div class="f-user-menu">
                    <button type="button" class="f-user-menu__btn" aria-haspopup="true" aria-expanded="false">
                        <span class="f-avatar" aria-hidden="true"><?php echo e($inicial_usuario); ?></span>
                        <span class="f-user-menu__name">
                            <small><?php echo e((string) ($user['rol'] ?? 'Usuario')); ?></small>
                            <strong><?php echo e($nombre_usuario); ?></strong>
                        </span>
                        <i class="fas fa-chevron-down" aria-hidden="true" style="font-size:.65rem;opacity:.75"></i>
                    </button>
                    <div class="f-user-menu__panel" role="menu">
                        <a href="<?php echo e(home_url()); ?>" role="menuitem"><i class="fas fa-house" aria-hidden="true"></i> Ir al panel</a>
                        <a href="ver_tickets.php" role="menuitem"><i class="fas fa-ticket" aria-hidden="true"></i> Tickets</a>
                        <a href="mi_cuenta.php" role="menuitem"><i class="fas fa-user-shield" aria-hidden="true"></i> Mi cuenta</a>
                        <a href="logout.php" class="is-danger" role="menuitem"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Cerrar sesión</a>
                    </div>
                </div>
                <a href="<?php echo e(home_url()); ?>" class="f-btn f-btn--ghost f-btn--sm">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Volver
                </a>
            </div>
        </header>

        <main id="contenido" class="f-main">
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
                    <span class="f-eyebrow">Bandeja</span>
                    <h1 class="f-page-title">Mis <span>notificaciones</span></h1>
                    <p class="f-page-subtitle">Movimientos recientes de tus tickets y de las cuentas que gestionas.</p>
                </div>
            </div>

            <?php if ($notificaciones === []): ?>
                <div class="f-card">
                    <div class="f-card__body" style="text-align:center; padding:42px 20px;">
                        <i class="fas fa-bell-slash" aria-hidden="true" style="font-size:2rem; color:var(--f-green-300);"></i>
                        <p class="f-hint" style="margin:12px 0 0;">No tienes notificaciones por ahora.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($notificaciones as $n): ?>
                    <div class="f-card" style="margin-bottom:12px;">
                        <div class="f-card__body" style="display:flex; gap:14px; align-items:flex-start;">
                            <span class="f-stat__icon" style="width:40px;height:40px;flex:0 0 40px;font-size:.95rem;">
                                <i class="fas fa-bell" aria-hidden="true"></i>
                            </span>
                            <div style="flex:1 1 auto; min-width:0;">
                                <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:baseline;">
                                    <strong style="color:var(--f-green-950); font-size:.9rem;"><?php echo e($n['titulo']); ?></strong>
                                    <span class="f-hint" style="margin:0; white-space:nowrap;">
                                        <?php echo e(date('d/m/Y h:i A', strtotime((string) $n['created_at']))); ?>
                                    </span>
                                </div>
                                <p style="margin:6px 0 0; color:var(--f-ink); font-size:.84rem; line-height:1.5;">
                                    <?php echo e($n['mensaje']); ?>
                                </p>
                                <?php if (!empty($n['url'])): ?>
                                    <a href="<?php echo e($n['url']); ?>" class="f-btn f-btn--light f-btn--xs" style="margin-top:10px;">
                                        <i class="fas fa-arrow-right" aria-hidden="true"></i> Ver
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>

        <footer class="f-footer">
            <strong>FONDAS</strong> · Fondo para el Desarrollo Agrario Socialista (Venezuela)<br>
            Desarrollado por el Departamento de Tecnología e Información © 2026
        </footer>
    </div>

    <script src="assets/theme/fondas-ui.js"></script>
</body>
</html>
