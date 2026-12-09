<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_login();

if (is_staff()) {
    redirect('views/home_especialista.php');
}

$user = current_user();
$nombre_usuario = (string) ($user['nombre'] ?? 'Usuario');
$inicial_usuario = mb_strtoupper(mb_substr($nombre_usuario, 0, 1, 'UTF-8'), 'UTF-8');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Solicitante - FONDAS</title>
    <link rel="stylesheet" href="assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <style>
        .steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 16px;
            margin-top: 20px;
        }
        .step {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 16px;
            border-radius: 14px;
            border: 1px solid var(--f-line);
            background: linear-gradient(180deg, #fff, #fbfdfc);
        }
        .step__num {
            width: 32px;
            height: 32px;
            flex: 0 0 32px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: var(--f-green-100);
            color: var(--f-green-800);
            font-weight: 800;
            font-size: .82rem;
        }
        .step h4 { margin: 2px 0 4px; font-size: .84rem; font-weight: 800; color: var(--f-green-950); }
        .step p { margin: 0; color: var(--f-muted); font-size: .76rem; line-height: 1.45; }
    </style>
</head>
<body class="f-body">
    <a class="f-skip-link" href="#contenido">Saltar al contenido</a>


    <div class="f-shell">
        <div class="f-cintillo">
            <img src="img/logo3.png" alt="Cintillo FONDAS">
        </div>

        <header class="f-topbar">
            <div class="f-topbar__left">
                <a href="index_solicitante.php" class="f-brand">
                    <span class="f-brand__mark"><i class="fas fa-headset" aria-hidden="true"></i></span>
                    <span class="f-brand__text">
                        <span class="f-brand__title">Sistema de Incidencias</span>
                        <span class="f-brand__subtitle">Portal del trabajador</span>
                    </span>
                </a>
            </div>

            <div class="f-topbar__right">
                <span class="f-topbar__chip">
                    <i class="fas fa-calendar-day" aria-hidden="true"></i>
                    <span data-clock></span>
                </span>

                <?php include __DIR__ . '/includes/notificaciones_bell.php'; ?>

                <div class="f-user-menu">
                    <button type="button" class="f-user-menu__btn" aria-haspopup="true" aria-expanded="false">
                        <span class="f-avatar" aria-hidden="true"><?php echo e($inicial_usuario); ?></span>
                        <span class="f-user-menu__name">
                            <small>Bienvenido(a)</small>
                            <strong><?php echo e($nombre_usuario); ?></strong>
                        </span>
                        <i class="fas fa-chevron-down" aria-hidden="true" style="font-size:.65rem;opacity:.75"></i>
                    </button>
                    <div class="f-user-menu__panel" role="menu">
                        <a href="registro.php" role="menuitem"><i class="fas fa-plus-circle" aria-hidden="true"></i> Nueva solicitud</a>
                        <a href="ver_tickets.php" role="menuitem"><i class="fas fa-ticket" aria-hidden="true"></i> Mis tickets</a>
                        <a href="manual.php" role="menuitem"><i class="fas fa-book-open" aria-hidden="true"></i> Manual de usuario</a>
                        <a href="mi_cuenta.php" role="menuitem"><i class="fas fa-user-shield" aria-hidden="true"></i> Mi cuenta</a>
                        <a href="logout.php" class="is-danger" role="menuitem"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Cerrar sesión</a>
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
                    Portal del trabajador
                </span>
                <h1 class="f-hero__title">Hola, <span><?php echo e($nombre_usuario); ?></span>.</h1>
                <p class="f-hero__text">
                    Reporta fallas de equipos, software o servicios de tecnología y da seguimiento
                    a cada caso desde un solo lugar. Nuestro equipo atenderá tu solicitud lo antes posible.
                </p>

                <div class="f-hero__actions">
                    <a href="registro.php" class="f-btn f-btn--gold">
                        <i class="fas fa-plus" aria-hidden="true"></i>
                        Nueva solicitud
                    </a>
                    <a href="ver_tickets.php" class="f-btn f-btn--ghost">
                        <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                        Consultar mis tickets
                    </a>
                </div>

                <div class="f-hero__meta">
                    <span><i class="fas fa-calendar-day" aria-hidden="true"></i> <span data-clock></span></span>
                    <span><i class="fas fa-shield-halved" aria-hidden="true"></i> Acceso seguro</span>
                </div>
            </section>

            <div class="f-page-head">
                <div>
                    <span class="f-eyebrow">Accesos rápidos</span>
                    <h2 class="f-page-title">¿Qué deseas hacer hoy?</h2>
                    <p class="f-page-subtitle">Elige una opción para comenzar. Todos tus movimientos quedan registrados.</p>
                </div>
            </div>

            <section class="f-module-grid">
                <a href="registro.php" class="f-module-card f-reveal" style="animation-delay:.05s">
                    <span class="f-module-card__icon">
                        <img src="img/tickets1.png" alt="Crear nueva solicitud">
                    </span>
                    <h3 class="f-module-card__title">Crear nueva solicitud</h3>
                    <p class="f-module-card__desc">Describe tu incidencia y envíala al área de tecnología correspondiente.</p>
                    <span class="f-module-card__cta">Comenzar <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
                </a>

                <a href="ver_tickets.php" class="f-module-card f-reveal" style="animation-delay:.12s">
                    <span class="f-module-card__icon">
                        <img src="img/auditoria2.png" alt="Consultar mis tickets">
                    </span>
                    <h3 class="f-module-card__title">Consultar mis tickets</h3>
                    <p class="f-module-card__desc">Revisa el estado, el técnico asignado y el historial de tus solicitudes.</p>
                    <span class="f-module-card__cta">Ver tickets <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
                </a>

                <a href="manual.php" class="f-module-card f-reveal" style="animation-delay:.19s">
                    <span class="f-module-card__icon">
                        <img src="img/manual_icon.png" alt="Manual de usuario">
                    </span>
                    <h3 class="f-module-card__title">Manual de usuario</h3>
                    <p class="f-module-card__desc">Aprende paso a paso cómo registrar y dar seguimiento a tus casos.</p>
                    <span class="f-module-card__cta">Abrir manual <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
                </a>
            </section>

            <section class="f-card f-mt-4">
                <div class="f-card__header">
                    <h3 class="f-card__title"><i class="fas fa-route" aria-hidden="true"></i> ¿Cómo funciona?</h3>
                </div>
                <div class="f-card__body">
                    <div class="steps">
                        <div class="step">
                            <span class="step__num">1</span>
                            <div>
                                <h4>Reporta la falla</h4>
                                <p>Completa el formulario con el área, el equipo y una descripción clara.</p>
                            </div>
                        </div>
                        <div class="step">
                            <span class="step__num">2</span>
                            <div>
                                <h4>Seguimiento en línea</h4>
                                <p>Consulta el avance y el técnico asignado desde “Mis tickets”.</p>
                            </div>
                        </div>
                        <div class="step">
                            <span class="step__num">3</span>
                            <div>
                                <h4>Cierre y solución</h4>
                                <p>Al finalizar, el técnico registra la solución aplicada al ticket.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="f-footer">
            <strong>FONDAS</strong> · Fondo para el Desarrollo Agrario Socialista (Venezuela)<br>
            Desarrollado por el Departamento de Tecnología e Información © 2026
        </footer>
    </div>

    <script src="assets/theme/fondas-ui.js"></script>
</body>
</html>
