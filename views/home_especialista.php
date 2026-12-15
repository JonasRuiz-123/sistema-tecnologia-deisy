<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/database.php';

require_login();

if (!is_staff()) {
    redirect('../index_solicitante.php');
}

$user = current_user();
$db = (new Database())->getConnection();

$nombre_usuario = (string) ($user['nombre'] ?? 'Especialista');
$rol_usuario = (string) ($user['rol'] ?? 'Especialista');
$titulo_dinamico = 'ESPECIALISTA';

$stmt = $db->prepare('SELECT area_especifica FROM especialista WHERE id = :id LIMIT 1');
$stmt->execute([':id' => (int) $user['id']]);
$row = $stmt->fetch();

if ($row && !empty($row['area_especifica'])) {
    $titulo_dinamico = (string) $row['area_especifica'];
}

$esJefaturaSesion = is_jefatura();
$inicial_usuario = mb_strtoupper(mb_substr($nombre_usuario, 0, 1, 'UTF-8'), 'UTF-8');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Especialista - FONDAS</title>
    <link rel="stylesheet" href="../assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
    <style>
        /* Notificación de nuevos tickets */
        .specialist-notification {
            position: fixed;
            top: 16px;
            left: 16px;
            right: 16px;
            z-index: 1200;
            display: none;
            justify-content: center;
            pointer-events: none;
        }
        .specialist-notification.show { display: flex; }
        .specialist-notification-content {
            width: 100%;
            max-width: 1100px;
            pointer-events: auto;
            background: rgba(255, 255, 255, .98);
            border: 1px solid #ffcf6b;
            border-radius: 18px;
            padding: 16px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            box-shadow: 0 22px 50px rgba(7, 43, 25, .18);
            color: var(--f-ink);
            animation: f-rise .35s ease both;
        }
        .specialist-notification-content strong {
            display: block;
            margin-bottom: 4px;
            font-size: 1rem;
            color: var(--f-green-950);
        }
        .specialist-notification-content div > div { color: var(--f-muted); font-size: .84rem; }
        .specialist-notification-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-notif,
        .btn-notif-secondary {
            border: none;
            padding: 10px 16px;
            border-radius: 10px;
            font-weight: 700;
            font-size: .82rem;
            cursor: pointer;
            transition: background .2s ease, transform .2s ease;
        }
        .btn-notif { background: var(--f-green-700); color: #fff; }
        .btn-notif:hover { background: var(--f-green-800); transform: translateY(-1px); }
        .btn-notif-secondary { background: #f0b429; color: #3b2c00; }
        .btn-notif-secondary:hover { background: #d9a514; transform: translateY(-1px); }
        @media (max-width: 720px) {
            .specialist-notification-content { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body class="f-body">
    <a class="f-skip-link" href="#contenido">Saltar al contenido</a>


    <div class="f-shell">
        <div class="f-cintillo">
            <img src="../img/logo3.png" alt="Banner FONDAS">
        </div>

        <header class="f-topbar">
            <div class="f-topbar__left">
                <a href="home_especialista.php" class="f-brand">
                    <span class="f-brand__mark"><i class="fas fa-screwdriver-wrench" aria-hidden="true"></i></span>
                    <span class="f-brand__text">
                        <span class="f-brand__title">Panel de Especialista</span>
                        <span class="f-brand__subtitle"><?php echo e($titulo_dinamico); ?></span>
                    </span>
                </a>
            </div>

            <div class="f-topbar__right">
                <span class="f-topbar__chip">
                    <i class="fas fa-calendar-day" aria-hidden="true"></i>
                    <span data-clock></span>
                </span>

                <?php include __DIR__ . '/../includes/notificaciones_bell.php'; ?>

                <div class="f-user-menu">
                    <button type="button" class="f-user-menu__btn" aria-haspopup="true" aria-expanded="false">
                        <span class="f-avatar" aria-hidden="true"><?php echo e($inicial_usuario); ?></span>
                        <span class="f-user-menu__name">
                            <small><?php echo e($rol_usuario); ?></small>
                            <strong><?php echo e($nombre_usuario); ?></strong>
                        </span>
                        <i class="fas fa-chevron-down" aria-hidden="true" style="font-size:.65rem;opacity:.75"></i>
                    </button>
                    <div class="f-user-menu__panel" role="menu">
                        <a href="../ver_tickets.php" role="menuitem"><i class="fas fa-ticket" aria-hidden="true"></i> Gestión de tickets</a>
                        <a href="control_personal.php" role="menuitem"><i class="fas fa-users-gear" aria-hidden="true"></i> Control de personal</a>
                        <?php if ($esJefaturaSesion): ?>
                            <a href="dashboard.php" role="menuitem"><i class="fas fa-chart-line" aria-hidden="true"></i> Estadísticas</a>
                            <a href="../auditoria_sistema.php" role="menuitem"><i class="fas fa-shield-halved" aria-hidden="true"></i> Auditoría forense</a>
                        <?php endif; ?>
                        <a href="../manual.php" role="menuitem"><i class="fas fa-book-open" aria-hidden="true"></i> Manual de usuario</a>
                        <a href="../mi_cuenta.php" role="menuitem"><i class="fas fa-user-shield" aria-hidden="true"></i> Mi cuenta</a>
                        <a href="../logout.php" class="is-danger" role="menuitem"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Cerrar sesión</a>
                    </div>
                </div>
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

            <section class="f-hero f-reveal">
                <span class="f-hero__kicker">
                    <i class="fas fa-circle-check" aria-hidden="true"></i>
                    Sesión de especialista
                </span>
                <h1 class="f-hero__title">Bienvenido(a), <span><?php echo e($nombre_usuario); ?></span>.</h1>
                <p class="f-hero__text">
                    Este es tu centro de trabajo. Desde aquí puedes atender tickets, revisar la disponibilidad
                    del personal y consultar los indicadores del área.
                </p>

                <div class="f-hero__actions">
                    <a href="../ver_tickets.php" class="f-btn f-btn--gold">
                        <i class="fas fa-ticket" aria-hidden="true"></i>
                        Ver tickets
                    </a>
                    <a href="control_personal.php" class="f-btn f-btn--ghost">
                        <i class="fas fa-users" aria-hidden="true"></i>
                        Control de personal
                    </a>
                </div>

                <div class="f-hero__meta">
                    <span><i class="fas fa-user-tag" aria-hidden="true"></i> Rol: <?php echo e($rol_usuario); ?></span>
                    <span><i class="fas fa-sitemap" aria-hidden="true"></i> Área: <?php echo e($titulo_dinamico); ?></span>
                    <span><i class="fas fa-calendar-day" aria-hidden="true"></i> <span data-clock></span></span>
                </div>
            </section>

            <div class="f-page-head">
                <div>
                    <span class="f-eyebrow">Módulos del sistema</span>
                    <h2 class="f-page-title">Herramientas de trabajo</h2>
                    <p class="f-page-subtitle">Accede a los módulos disponibles según tu rol y área de especialidad.</p>
                </div>
            </div>

            <section class="f-module-grid">
                <a href="../ver_tickets.php" class="f-module-card f-reveal" style="animation-delay:.05s">
                    <span class="f-module-card__icon">
                        <img src="../img/tickets1.png" alt="Gestión de tickets">
                    </span>
                    <h3 class="f-module-card__title">Gestión de tickets</h3>
                    <p class="f-module-card__desc">Acepta, atiende y cierra los tickets asignados a tu área.</p>
                    <span class="f-module-card__cta">Abrir <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
                </a>

                <a href="control_personal.php" class="f-module-card f-reveal" style="animation-delay:.11s">
                    <span class="f-module-card__icon">
                        <img src="../img/personal1.png" alt="Control de personal">
                    </span>
                    <h3 class="f-module-card__title">Control de personal</h3>
                    <p class="f-module-card__desc">Consulta la disponibilidad, ausencias y datos del equipo.</p>
                    <span class="f-module-card__cta">Ver personal <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
                </a>

                <?php if ($esJefaturaSesion): ?>
                    <a href="dashboard.php" class="f-module-card f-reveal" style="animation-delay:.17s">
                        <span class="f-module-card__icon">
                            <img src="../img/estadisticas2.png" alt="Estadísticas">
                        </span>
                        <h3 class="f-module-card__title">Estadísticas</h3>
                        <p class="f-module-card__desc">Analiza el flujo de incidencias y el rendimiento del equipo.</p>
                        <span class="f-module-card__cta">Ver reportes <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
                    </a>

                    <a href="../auditoria_sistema.php" class="f-module-card f-reveal" style="animation-delay:.23s">
                        <span class="f-module-card__icon">
                            <img src="../img/auditoria2.png" alt="Auditoría forense">
                        </span>
                        <h3 class="f-module-card__title">Auditoría forense</h3>
                        <p class="f-module-card__desc">Revisa la trazabilidad de cambios y los accesos al sistema.</p>
                        <span class="f-module-card__cta">Consultar <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
                    </a>
                <?php endif; ?>

                <a href="../manual.php" class="f-module-card f-reveal" style="animation-delay:.29s">
                    <span class="f-module-card__icon">
                        <img src="../img/manual_icon.png" alt="Manual de usuario">
                    </span>
                    <h3 class="f-module-card__title">Manual de usuario</h3>
                    <p class="f-module-card__desc">Guía de uso del sistema y buenas prácticas de atención.</p>
                    <span class="f-module-card__cta">Abrir manual <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
                </a>
            </section>
        </main>

        <footer class="f-footer">
            <strong>FONDAS</strong> · Fondo para el Desarrollo Agrario Socialista (Venezuela)<br>
            Desarrollado por el Departamento de Tecnología e Información © 2026
        </footer>
    </div>

    <?php if (is_staff()): ?>
    <div id="specialistNotification" class="specialist-notification" role="status" aria-live="polite">
        <div class="specialist-notification-content">
            <div>
                <strong id="notifTitle">¡Nuevo ticket disponible!</strong>
                <div id="notifMessage">Hay nuevos tickets abiertos. Haz clic para revisar.</div>
            </div>
            <div class="specialist-notification-actions">
                <button id="btnOpenTickets" class="btn-notif">Ir a Tickets</button>
                <button id="btnEnableNotifications" class="btn-notif-secondary" style="display:none;">Activar notificaciones</button>
            </div>
        </div>
    </div>
    <audio id="audioNotify" preload="auto">
        <source src="../assets/tono1.mp3" type="audio/mpeg">
    </audio>
    <?php endif; ?>

    <?php if (is_staff()): ?>
    <script>
        (function() {
            var notificationBar = document.getElementById('specialistNotification');
            var notifTitle = document.getElementById('notifTitle');
            var notifMessage = document.getElementById('notifMessage');
            var btnOpenTickets = document.getElementById('btnOpenTickets');
            var btnEnableNotifications = document.getElementById('btnEnableNotifications');
            var audioNotify = document.getElementById('audioNotify');
            var lastOpenCount = null;

            function hasNotificationSupport() {
                return typeof Notification !== 'undefined' && 'Notification' in window;
            }

            function updateNotificationButton() {
                if (!btnEnableNotifications) return;
                if (!hasNotificationSupport()) {
                    btnEnableNotifications.style.display = 'none';
                    return;
                }
                if (Notification.permission === 'granted') {
                    btnEnableNotifications.style.display = 'none';
                } else {
                    btnEnableNotifications.style.display = 'inline-flex';
                }
            }

            function requestNotificationPermission() {
                if (!hasNotificationSupport()) return;
                if (Notification.permission === 'default') {
                    Notification.requestPermission().then(function(permission) {
                        updateNotificationButton();
                    });
                }
            }

            function playBeep() {
                try {
                    var AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (AudioCtx) {
                        var ctx = new AudioCtx();
                        var master = ctx.createGain();
                        master.gain.setValueAtTime(0.7, ctx.currentTime);
                        master.connect(ctx.destination);
                        [880, 660, 990].forEach(function(freq, i) {
                            var osc = ctx.createOscillator();
                            var gain = ctx.createGain();
                            osc.type = (i === 1) ? 'triangle' : 'sine';
                            osc.frequency.setValueAtTime(freq, ctx.currentTime);
                            gain.gain.setValueAtTime(0.001, ctx.currentTime);
                            gain.gain.linearRampToValueAtTime(0.9, ctx.currentTime + 0.008);
                            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.28 + i * 0.04);
                            osc.connect(gain);
                            gain.connect(master);
                            osc.start(ctx.currentTime + i * 0.03);
                            osc.stop(ctx.currentTime + 0.28 + i * 0.03);
                        });
                        setTimeout(function() {
                            if (ctx && ctx.close) ctx.close();
                        }, 1400);
                        return;
                    }
                } catch (e) {
                    console.warn('WebAudio fallback:', e);
                }
                if (audioNotify) {
                    try {
                        audioNotify.currentTime = 0;
                        audioNotify.volume = 0.9;
                        audioNotify.play().catch(function(err) {
                            console.warn('Audio fallback play blocked:', err);
                        });
                    } catch (e) {
                        console.error('Audio fallback error:', e);
                    }
                }
            }

            function showDesktopNotification(diff) {
                if (!hasNotificationSupport() || Notification.permission !== 'granted') return;
                var title = diff === 1 ? 'Nuevo ticket en FONDAS' : diff + ' nuevos tickets en FONDAS';
                var body = diff === 1 ? '1 ticket nuevo abierto. Haz clic para revisar.' : 'Hay ' + diff + ' tickets nuevos. Haz clic para revisar.';
                var options = {
                    body: body,
                    icon: '../img/logo3.png',
                    tag: 'fondas-new-ticket',
                    renotify: true,
                    requireInteraction: false
                };
                try {
                    var notification = new Notification(title, options);
                    notification.onclick = function() {
                        window.focus();
                        window.location.href = '../ver_tickets.php';
                        this.close();
                    };
                } catch (e) {
                    console.warn('Notification show failed', e);
                }
            }

            function showAlert(diff) {
                if (!notificationBar) return;
                var title = diff === 1 ? '¡Nuevo ticket disponible!' : '¡' + diff + ' nuevos tickets!';
                notifTitle.textContent = title;
                notifMessage.textContent = diff === 1 ? 'Hay 1 nuevo ticket abierto.' : 'Hay ' + diff + ' nuevos tickets abiertos.';
                playBeep();

                var canDesktop = hasNotificationSupport() && Notification.permission === 'granted';
                if (canDesktop) {
                    showDesktopNotification(diff);
                    notificationBar.classList.remove('show');
                } else {
                    notificationBar.classList.add('show');
                    setTimeout(function() {
                        notificationBar.classList.remove('show');
                    }, diff >= 5 ? 20000 : 12000);
                }
            }

            function fetchOpenCount() {
                fetch('../ajax/check_new_tickets.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
                })
                .then(function(resp) { return resp.json(); })
                .then(function(data) {
                    if (data && typeof data.open === 'number') {
                        var currentOpen = data.open;
                        if (lastOpenCount === null) {
                            lastOpenCount = currentOpen;
                            return;
                        }
                        if (currentOpen > lastOpenCount) {
                            showAlert(currentOpen - lastOpenCount);
                        }
                        lastOpenCount = currentOpen;
                    }
                })
                .catch(function(err) {
                    console.warn('Error comprobando tickets:', err);
                });
            }

            btnOpenTickets.addEventListener('click', function() {
                window.location.href = '../ver_tickets.php';
            });

            btnEnableNotifications.addEventListener('click', function(event) {
                event.preventDefault();
                requestNotificationPermission();
            });

            if (hasNotificationSupport()) {
                requestNotificationPermission();
            }
            updateNotificationButton();
            fetchOpenCount();
            setInterval(fetchOpenCount, 3000);
        })();
    </script>
    <?php endif; ?>

    <script src="../assets/theme/fondas-ui.js"></script>
</body>
</html>
