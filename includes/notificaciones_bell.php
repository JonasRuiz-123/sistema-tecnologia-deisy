<?php
/* Campana de notificaciones. Requiere sesion iniciada. Usa $db si el llamador ya tiene una conexion PDO. */
$notifUser = current_user();
$notifCount = 0;

if ($notifUser) {
    try {
        if (isset($db) && $db instanceof PDO) {
            $notifDb = $db;
        } else {
            require_once __DIR__ . '/../config/database.php';
            $notifDb = (new Database())->getConnection();
        }
        $notifCount = notificaciones_sin_leer($notifDb, $notifUser);
    } catch (Throwable $exception) {
        $notifCount = 0;
    }
}
?>
<a href="<?php echo e(app_url('notificaciones.php')); ?>" class="f-icon-btn"
   style="position:relative" title="Notificaciones"
   aria-label="Notificaciones<?php echo $notifCount > 0 ? ' (' . (int) $notifCount . ' sin leer)' : ''; ?>">
    <i class="fas fa-bell" aria-hidden="true"></i>
    <?php if ($notifCount > 0): ?>
        <span style="position:absolute;top:-5px;right:-5px;min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:var(--f-red);color:#fff;font-size:.62rem;font-weight:800;display:grid;place-items:center;">
            <?php echo $notifCount > 99 ? '99+' : (int) $notifCount; ?>
        </span>
    <?php endif; ?>
</a>
