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

3. Cargar datos mínimos de desarrollo:

   ```bash
   php scripts/seed.php
   ```

4. Verificar la instalación:

   ```bash
   php scripts/healthcheck.php
   ```

5. Abrir el proyecto desde el navegador (por ejemplo `http://localhost/sistema_fondas`).

## Credenciales semilla

Todas las cuentas usan la contraseña `Fondas2026*`.

| Rol | Cédula | Uso |
| --- | --- | --- |
| Jefe | `10000001` | Estadísticas, auditoría, control de personal |
| Técnico | `10000002` | Aceptar y cerrar tickets, control de personal |
| Solicitante | `20000001` | Registrar y consultar sus tickets |

> Cambie estas contraseñas antes de publicar el sistema en producción.

## Flujo de tickets

1. El solicitante (o un especialista) registra una solicitud.
2. El ticket nace en estado `ABIERTO`, sin técnico asignado.
3. Cualquier técnico o el Jefe puede aceptarlo desde `ver_tickets.php`.
   La aceptación es atómica: solo un usuario puede quedarse con el ticket.
4. Al aceptarlo pasa a `EN PROCESO` y queda asignado a quien lo aceptó.
5. Solo el técnico asignado o el Jefe pueden cerrarlo.
6. El cierre guarda la solución en `solicitud.solucion` y es idempotente.

## Seguridad implementada

- Conexión PDO con consultas preparadas y errores por excepción.
- Sesiones con cookies `HttpOnly`, `SameSite=Lax` y `Secure` cuando hay HTTPS.
- CSRF en todos los formularios que modifican datos.
- Bloqueo temporal de cuentas tras intentos fallidos de login.
- Recuperación de contraseña mediante token de un solo uso con vencimiento.
- Control de acceso por rol (`Jefe`, `Tecnico`, `Solicitante`).
- Descarga de reposos médicos solo para el titular o el Jefe.
- Validación de archivos por MIME real y tamaño máximo.
- Registro de auditoría en las acciones sensibles.
- Carpetas `config/`, `includes/`, `models/`, `scripts/`, `database/`, `logs/` y `uploads/` protegidas por `.htaccess`.

## Migración desde producción

El esquema de `database/migrations/001_initial_schema.sql` es la referencia
canónica local. Antes de cargar datos reales:

1. Solicitar un respaldo de la base de producción.
2. Comparar tablas y columnas contra el esquema canónico.
3. Crear una migración nueva (`002_...sql`) con los ajustes necesarios.
4. Probar la migración sobre una copia, nunca directamente en producción.

## Archivos legados neutralizados

Los antiguos accesos `dashboard.php`, `gestionar_tickets.php`, `asignar_ticket.php`
y las herramientas de depuración en `views/` redirigen o responden 404. El flujo
válido está en `ver_tickets.php`, `cerrar_ticket_detalle.php` y `views/dashboard.php`.
