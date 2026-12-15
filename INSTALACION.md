# FONDAS - Instalación y operación

Sistema de gestión de incidencias y control de personal, en PHP + MySQL.

## Requisitos

- PHP 8.1 o superior (extensiones `pdo_mysql`, `fileinfo`, `mbstring`).
- MySQL 5.7 / MariaDB 10.3 o superior.
- Apache con `mod_rewrite`/`mod_headers` (XAMPP es suficiente).

## Instalación local

1. Copiar `.env.example` a `.env` y ajustar los datos de conexión.
2. Crear la base y las tablas:

   ```bash
   php scripts/migrate.php
   ```

3. Cargar catálogos base (opcional, para desarrollo):

   ```bash
   php scripts/seed.php          # catálogos
   php scripts/seed.php --demo   # catálogos + cuentas de ejemplo
   ```

4. Verificar la instalación:

   ```bash
   php scripts/healthcheck.php
   ```

5. Abrir el proyecto desde el navegador (por ejemplo `http://localhost/sistema_fondas`).

## Credenciales de ejemplo (`--demo`)

Todas las cuentas usan la contraseña `Fondas2026*`.

| Rol | Cédula | Uso |
| --- | --- | --- |
| Gerente | `10000001` | Estadísticas, auditoría, control de personal |
| Técnico | `10000002` | Aceptar y cerrar tickets, control de personal |
| Solicitante | `20000001` | Registrar y consultar sus tickets |

El rol **Coordinador** existe con exactamente los mismos permisos que Gerente y se
asigna desde **Control de personal → Editar ficha**.

> Cambie estas contraseñas antes de publicar el sistema en producción.

## Flujo de tickets

1. El solicitante (o un especialista) registra una solicitud.
2. El ticket nace en estado `ABIERTO`, sin técnico asignado.
3. Cualquier técnico, el Gerente o el Coordinador puede aceptarlo desde `ver_tickets.php`.
   La aceptación es atómica: solo un usuario puede quedarse con el ticket.
4. Al aceptarlo pasa a `EN PROCESO` y queda asignado a quien lo aceptó.
5. Solo el técnico asignado, el Gerente o el Coordinador pueden cerrarlo.
6. El cierre guarda la solución en `solicitud.solucion` y es idempotente.

## Seguridad implementada

- Conexión PDO con consultas preparadas y errores por excepción.
- Sesiones con cookies `HttpOnly`, `SameSite=Lax` y `Secure` cuando hay HTTPS.
- CSRF en todos los formularios que modifican datos.
- Bloqueo temporal de cuentas tras intentos fallidos de login.
- Límite persistente por IP y cédula en login, recuperación y cambio de clave
  (tabla `security_throttle`, migración `003_security_throttle.sql`).
- Política central de contraseñas: mínimo 10 caracteres, mayúscula, minúscula,
  número y rechazo de claves comunes. Se aplica en registro, recuperación,
  alta/edición de personal y cambio desde **Mi cuenta**.
- Recuperación de contraseña mediante token de un solo uso con vencimiento.
  Especialistas validan con su **correo registrado**; solicitantes con su extensión.
- Control de acceso por rol (`Gerente`, `Coordinador`, `Tecnico`, `Solicitante`).
- Descarga de reposos médicos solo para el titular o la jefatura.
- Validación de archivos por MIME real y tamaño máximo.
- Registro de auditoría en las acciones sensibles y log de accesos denegados/CSRF.
- Cabeceras `Content-Security-Policy` y `Permissions-Policy`.
- Carpetas `config/`, `includes/`, `models/`, `scripts/`, `database/`, `logs/`,
  `uploads/` y `backups/` protegidas por `.htaccess`.

## Respaldos

```bash
php scripts/backup.php              # conserva los últimos 14 respaldos
php scripts/backup.php --keep=30    # retención personalizada
```

Los archivos se guardan en `backups/` (denegado por HTTP) y usan `mysqldump`.
Si `mysqldump` no está en el `PATH`, defina `FONDAS_MYSQLDUMP` con la ruta completa.
La contraseña de la base se pasa por la variable de entorno `MYSQL_PWD`.

## Cuentas de solicitantes

El Gerente o el Coordinador puede activar, desactivar, desbloquear y restablecer la contraseña de
las cuentas de solicitantes desde **Control de personal → Cuentas de solicitantes**.
Al restablecer se genera una clave temporal que debe entregarse personalmente;
el sistema obliga a cambiarla al iniciar sesión (columna `forzar_cambio_clave`).

## Detalle y colaboración en tickets

Desde la lista de tickets el ID enlaza a `ticket_detalle.php`, donde el solicitante
dueño y el personal pueden:

- Ver el historial de estados (desde `auditoria_solicitudes`).
- Comentar el caso (`solicitud_comentarios`).
- Adjuntar y descargar archivos PDF, JPG, PNG o TXT (`solicitud_adjuntos`,
  guardados en `uploads/adjuntos/` y servidos solo por `descargar_adjunto.php`).
- Cambiar prioridad, reasignar técnico (Gerente/Coordinador) o cancelar el ticket.
- Exportar la lista filtrada a CSV (`exportar_tickets.php`).

## Migración desde producción

El esquema de `database/migrations/001_initial_schema.sql` es la referencia
canónica local. Antes de cargar datos reales:

1. Solicitar un respaldo de la base de producción.
2. Comparar tablas y columnas contra el esquema canónico.
3. Crear una migración nueva (`002_...sql`) con los ajustes necesarios.
4. Probar la migración sobre una copia, nunca directamente en producción.

## Recursos de interfaz (modo intranet)

Todas las librerías del frontend están vendorizadas en `assets/vendor/`:
jQuery, DataTables, Bootstrap, Bootstrap Icons, Chart.js, jsPDF, html2canvas,
SweetAlert2 y Font Awesome (con sus webfonts). El sistema **no necesita Internet**
para funcionar; solo el manual HTML referencia Google Fonts, con fuentes de
respaldo si no hay conexión.

## Logs

`logs/app.log` registra errores, accesos denegados y CSRF inválidos. Se rota
automáticamente al superar 5 MB (`app-YYYYmmdd-HHMMSS.log`). Limpieza manual:

```bash
php scripts/rotate_logs.php --keep-days=30
```

## Accesibilidad

- Enlace “Saltar al contenido” en las páginas principales.
- Foco visible por teclado y soporte de `prefers-reduced-motion`.
- Etiquetas asociadas a los campos, alertas con `role="alert"` y regiones `aria-live`.
- Tablas con desplazamiento horizontal en pantallas pequeñas.

## Archivos legados neutralizados

Los antiguos accesos `dashboard.php`, `gestionar_tickets.php`, `asignar_ticket.php`
y las herramientas de depuración en `views/` redirigen o responden 404. El flujo
válido está en `ver_tickets.php`, `cerrar_ticket_detalle.php` y `views/dashboard.php`.

## Sincronización con GitHub y Source Control (equipo)

El proyecto incluye configuración compartida en `.vscode/settings.json` y
`.agents/hooks.json` para trabajar desde **Source Control** (`Ctrl+Shift+G`)
o mediante sincronización automática en segundo plano:

1. **Acceso en GitHub**: el propietario del repositorio debe agregar a cada
   colaborador en **GitHub → Settings → Collaborators** con permiso de escritura.
2. **Clonar y sincronizar desde Source Control**:
   - Clonar `https://github.com/JonasRuiz-123/sistema-tecnologia-deisy.git`
     e iniciar sesión con su cuenta de GitHub cuando el IDE lo solicite.
   - El repositorio ya trae activados `git.autofetch`, `git.enableSmartCommit`,
     `git.postCommitCommand: "push"` y `git.rebaseWhenSync`, por lo que al
     confirmar un cambio en **Source Control** se guarda y se envía a GitHub.
3. **Sincronización automática en tiempo real (opcional, Windows)**:
   - Ejecutar `scripts\git-sync\instalar_autosync.bat` (o
     `powershell -ExecutionPolicy Bypass -File scripts\git-sync\control.ps1 -Action install-startup`)
     para iniciar el monitor que guarda y sube cambios automáticamente a `main`
     (incluida la estructura MySQL en `database/schema.sql`) y descarga cambios
     remotos cada 60 segundos.
   - Comandos de control: `control.ps1 -Action status | pause | resume | stop | sync-now`.
