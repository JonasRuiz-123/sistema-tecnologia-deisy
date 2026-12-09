-- FONDAS - Colaboración en tickets: prioridad, comentarios y adjuntos
-- Cambios aditivos: no modifican columnas ni flujos existentes.

ALTER TABLE solicitud
    ADD COLUMN IF NOT EXISTS prioridad ENUM('Baja', 'Media', 'Alta', 'Urgente') NOT NULL DEFAULT 'Media';

CREATE TABLE IF NOT EXISTS solicitud_comentarios (
    id INT NOT NULL AUTO_INCREMENT,
    id_solicitud INT NOT NULL,
    autor_nombre VARCHAR(150) NOT NULL,
    autor_ci VARCHAR(20) DEFAULT NULL,
    autor_rol VARCHAR(50) DEFAULT NULL,
    comentario TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_comentarios_solicitud (id_solicitud),
    CONSTRAINT fk_comentarios_solicitud FOREIGN KEY (id_solicitud)
        REFERENCES solicitud (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS solicitud_adjuntos (
    id INT NOT NULL AUTO_INCREMENT,
    id_solicitud INT NOT NULL,
    archivo VARCHAR(255) NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    mime VARCHAR(100) NOT NULL,
    tamano INT UNSIGNED NOT NULL DEFAULT 0,
    subido_por VARCHAR(150) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_adjuntos_solicitud (id_solicitud),
    CONSTRAINT fk_adjuntos_solicitud FOREIGN KEY (id_solicitud)
        REFERENCES solicitud (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
