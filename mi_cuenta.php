<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

require_login();

$user = current_user();
$esStaff = is_staff();
$db = (new Database())->getConnection();

try {
    if ($esStaff) {
        $stmt = $db->prepare(
            'SELECT id, ci, especialista, correo, celular, rol, area_especifica, estatus_cuenta
             FROM especialista WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => (int) $user['id']]);
    } else {
        $stmt = $db->prepare(
            'SELECT ci, nombre, ubicacion, extension, estatus_cuenta
             FROM solicitante WHERE ci = :ci LIMIT 1'
        );
        $stmt->execute([':ci' => (string) $user['ci']]);
    }

    $perfil = $stmt->fetch();
} catch (Throwable $exception) {
    app_log('Error al cargar Mi cuenta', ['error' => $exception->getMessage()]);
    $perfil = false;
}

if (!$perfil) {
    abort(404, 'No se encontró la información de su cuenta.');
}

$nombre = $esStaff ? (string) $perfil['especialista'] : (string) $perfil['nombre'];
$inicial = mb_strtoupper(mb_substr($nombre, 0, 1, 'UTF-8'), 'UTF-8');
$estatus = (string) ($perfil['estatus_cuenta'] ?? 'Activo');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi cuenta - FONDAS</title>
    <link rel="stylesheet" href="assets/theme/fondas-ui.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <style>
        .account-list { display: grid; gap: 2px; margin: 0; }
        .account-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 16px;
            padding: 11px 0;
            border-bottom: 1px dashed var(--f-line);
        }
        .account-row:last-child { border-bottom: 0; }
        .account-row dt { margin: 0; color: var(--f-muted); font-size: .78rem; font-weight: 700; }
        .account-row dd { margin: 0; font-size: .86rem; font-weight: 700; color: var(--f-green-950); text-align: right; word-break: break-word; }
        .account-note {
            display: flex; gap: 10px; align-items: flex-start;
            margin-top: 16px; padding: 12px 14px; border-radius: 12px;
            background: var(--f-green-50); border: 1px solid var(--f-line);
            color: var(--f-muted); font-size: .76rem; line-height: 1.5;
        }
        .account-note i { color: var(--f-green-600); margin-top: 2px; }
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
                <a href="<?php echo e(home_url()); ?>" class="f-brand">
                    <span class="f-brand__mark"><i class="fas fa-user-shield" aria-hidden="true"></i></span>
                    <span class="f-brand__text">
                        <span class="f-brand__title">Mi cuenta</span>
                        <span class="f-brand__subtitle">Seguridad de acceso</span>
                    </span>
                </a>
            </div>

            <div class="f-topbar__right">
                <span class="f-topbar__chip">
                    <i class="fas fa-calendar-day" aria-hidden="true"></i>
                    <span data-clock></span>
                </span>

                <div class="f-user-menu">
                    <button type="button" class="f-user-menu__btn" aria-haspopup="true" aria-expanded="false">
                        <span class="f-avatar" aria-hidden="true"><?php echo e($inicial); ?></span>
                        <span class="f-user-menu__name">
                            <small><?php echo e($estatus); ?></small>
                            <strong><?php echo e($nombre); ?></strong>
                        </span>
                        <i class="fas fa-chevron-down" aria-hidden="true" style="font-size:.65rem;opacity:.75"></i>
                    </button>
                    <div class="f-user-menu__panel" role="menu">
                        <a href="<?php echo e(home_url()); ?>" role="menuitem"><i class="fas fa-house" aria-hidden="true"></i> Ir al panel</a>
                        <a href="manual.php" role="menuitem"><i class="fas fa-book-open" aria-hidden="true"></i> Manual de usuario</a>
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

            <div class="f-page-head">
                <div>
                    <span class="f-eyebrow">Seguridad</span>
                    <h1 class="f-page-title">Mi <span>cuenta</span></h1>
                    <p class="f-page-subtitle">Consulta tus datos de acceso y actualiza tu contraseña cuando lo necesites.</p>
                </div>
            </div>

            <?php if (!empty($_SESSION['must_change_password'])): ?>
                <div class="f-alert f-alert--warning" role="alert" data-persist>
                    <i class="fas fa-triangle-exclamation" aria-hidden="true"></i>
                    <p>Está usando una contraseña temporal. Cámbiela ahora para continuar usando el sistema.</p>
                </div>
            <?php endif; ?>

            <div class="f-grid-2">
                <section class="f-card">
                    <div class="f-card__header">
                        <h2 class="f-card__title"><i class="fas fa-id-card" aria-hidden="true"></i> Datos de la cuenta</h2>
                        <span class="f-badge <?php echo $estatus === 'Activo' ? 'f-badge--success' : 'f-badge--neutral'; ?>"><?php echo e($estatus); ?></span>
                    </div>
                    <div class="f-card__body">
                        <dl class="account-list">
                            <div class="account-row">
                                <dt>Cédula</dt>
                                <dd><?php echo e($perfil['ci'] ?? ''); ?></dd>
                            </div>
                            <div class="account-row">
                                <dt>Nombre</dt>
                                <dd><?php echo e($nombre); ?></dd>
                            </div>
                            <div class="account-row">
                                <dt>Rol</dt>
                                <dd><?php echo e($esStaff ? ($perfil['rol'] ?? 'Especialista') : 'Solicitante'); ?></dd>
                            </div>
                            <?php if ($esStaff): ?>
                                <div class="account-row">
                                    <dt>Área</dt>
                                    <dd><?php echo e($perfil['area_especifica'] ?? 'Sin registrar'); ?></dd>
                                </div>
                                <div class="account-row">
                                    <dt>Correo</dt>
                                    <dd><?php echo e($perfil['correo'] ?? 'Sin registrar'); ?></dd>
                                </div>
                                <div class="account-row">
                                    <dt>Celular</dt>
                                    <dd><?php echo e($perfil['celular'] ?? 'Sin registrar'); ?></dd>
                                </div>
                            <?php else: ?>
                                <div class="account-row">
                                    <dt>Ubicación</dt>
                                    <dd><?php echo e($perfil['ubicacion'] ?? 'Sin registrar'); ?></dd>
                                </div>
                                <div class="account-row">
                                    <dt>Extensión</dt>
                                    <dd><?php echo e($perfil['extension'] ?? 'Sin registrar'); ?></dd>
                                </div>
                            <?php endif; ?>
                        </dl>

                        <div class="account-note">
                            <i class="fas fa-circle-info" aria-hidden="true"></i>
                            <span>Si algún dato es incorrecto, contacte a la oficina de tecnología. La cédula y el rol no se pueden modificar desde aquí.</span>
                        </div>
                    </div>
                </section>

                <section class="f-card">
                    <div class="f-card__header">
                        <h2 class="f-card__title"><i class="fas fa-key" aria-hidden="true"></i> Cambiar contraseña</h2>
                    </div>
                    <div class="f-card__body">
                        <form action="procesar_mi_cuenta.php" method="POST" autocomplete="off">
                            <?php echo csrf_field(); ?>

                            <div class="f-field">
                                <label class="f-label" for="current_password">Contraseña actual</label>
                                <div class="f-input-wrap">
                                    <input type="password" name="current_password" id="current_password" class="f-input"
                                           placeholder="Ingrese su contraseña actual" required autocomplete="current-password">
                                    <button type="button" class="f-input-wrap__btn" data-password-toggle="#current_password"
                                            aria-label="Mostrar u ocultar contraseña">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="f-field">
                                <label class="f-label" for="password">Contraseña nueva</label>
                                <div class="f-input-wrap">
                                    <input type="password" name="password" id="password" class="f-input"
                                           placeholder="Mínimo 10 caracteres" required minlength="10"
                                           autocomplete="new-password" data-password-strength="#passStrength">
                                    <button type="button" class="f-input-wrap__btn" data-password-toggle="#password"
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
                                <label class="f-label" for="password_conf">Confirmar contraseña nueva</label>
                                <div class="f-input-wrap">
                                    <input type="password" name="password_conf" id="password_conf" class="f-input"
                                           placeholder="Repita la contraseña nueva" required minlength="10"
                                           autocomplete="new-password">
                                    <button type="button" class="f-input-wrap__btn" data-password-toggle="#password_conf"
                                            aria-label="Mostrar u ocultar contraseña">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="f-btn f-btn--primary f-btn--lg f-btn--block">
                                <i class="fas fa-shield-halved" aria-hidden="true"></i>
                                Actualizar contraseña
                            </button>
                        </form>
                    </div>
                </section>
            </div>
        </main>

        <footer class="f-footer">
            <strong>FONDAS</strong> · Fondo para el Desarrollo Agrario Socialista (Venezuela)<br>
            Desarrollado por el Departamento de Tecnología e Información © 2026
        </footer>
    </div>

    <script src="assets/theme/fondas-ui.js"></script>
</body>
</html>
