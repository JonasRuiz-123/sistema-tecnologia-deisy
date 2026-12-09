-- FONDAS - Límite de intentos persistente por IP/cédula
-- Complementa el rate limit de sesión (rate_limit_hit) para frenar
-- intentos de fuerza bruta desde sesiones nuevas o cookies limpiadas.
-- Tabla aditiva: no modifica el esquema existente.

CREATE TABLE IF NOT EXISTS security_throttle (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    bucket_key CHAR(64) NOT NULL,
    scope VARCHAR(40) NOT NULL,
    ip VARCHAR(45) NOT NULL DEFAULT '',
    identifier VARCHAR(190) NOT NULL DEFAULT '',
    hits INT UNSIGNED NOT NULL DEFAULT 0,
    window_start DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_security_throttle_bucket (bucket_key),
    KEY idx_security_throttle_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
