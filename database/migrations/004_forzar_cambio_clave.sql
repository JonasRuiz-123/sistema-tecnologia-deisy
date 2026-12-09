-- FONDAS - Cambio obligatorio de contraseña temporal
-- Se activa cuando el Jefe restablece una clave. El usuario deberá
-- cambiarla en "Mi cuenta" antes de seguir usando el sistema.
-- Columnas aditivas con valor por defecto 0 (sin efecto en datos actuales).

ALTER TABLE especialista
    ADD COLUMN IF NOT EXISTS forzar_cambio_clave TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE solicitante
    ADD COLUMN IF NOT EXISTS forzar_cambio_clave TINYINT(1) NOT NULL DEFAULT 0;
