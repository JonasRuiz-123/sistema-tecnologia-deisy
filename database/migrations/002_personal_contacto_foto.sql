-- FONDAS - Datos de contacto y fotografía del personal
-- Compatible con MariaDB 10.4+ / MySQL 8+

ALTER TABLE especialista
    ADD COLUMN IF NOT EXISTS celular VARCHAR(20) DEFAULT NULL AFTER correo,
    ADD COLUMN IF NOT EXISTS foto VARCHAR(255) DEFAULT NULL AFTER celular;

ALTER TABLE especialista
    ADD INDEX IF NOT EXISTS idx_especialista_celular (celular);
