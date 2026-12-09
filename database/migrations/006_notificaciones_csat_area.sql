-- FONDAS - Fase 3 (parte 2): notificaciones, encuesta de satisfacción y catálogo de áreas
-- Cambios aditivos: no alteran columnas ni flujos existentes.

CREATE TABLE IF NOT EXISTS notificaciones (
    id INT NOT NULL AUTO_INCREMENT,
    destinatario_tipo ENUM('especialista', 'solicitante') NOT NULL,
    destinatario_id VARCHAR(20) NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    mensaje VARCHAR(500) NOT NULL,
    url VARCHAR(255) DEFAULT NULL,
    leida TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notificaciones_destinatario (destinatario_tipo, destinatario_id, leida),
    KEY idx_notificaciones_fecha (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE solicitud
    ADD COLUMN IF NOT EXISTS encuesta_nota TINYINT UNSIGNED DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS encuesta_comentario VARCHAR(500) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS encuesta_fecha DATETIME DEFAULT NULL;

CREATE TABLE IF NOT EXISTS area (
    id INT NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    especialidad VARCHAR(100) NOT NULL,
    activa TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_area_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO area (nombre, especialidad) VALUES
    ('Soporte', 'Soporte Técnico'),
    ('Soporte Técnico', 'Soporte Técnico'),
    ('Infraestructura', 'Infraestructura'),
    ('Desarrollo', 'Desarrollo'),
    ('Impresoras y Toner', 'Impresoras y Toner'),
    ('SIGA', 'Analista Funcional');
