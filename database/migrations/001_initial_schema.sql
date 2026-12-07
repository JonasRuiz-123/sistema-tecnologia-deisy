-- FONDAS - Esquema canónico inicial
-- Motor: MySQL / MariaDB
-- Este esquema es la referencia para una instalación limpia y para comparar
-- contra el backup de producción antes de migrar datos reales.

SET NAMES utf8mb4;
SET time_zone = '-04:00';

CREATE TABLE IF NOT EXISTS solicitante (
    ci VARCHAR(15) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    ubicacion VARCHAR(150) DEFAULT NULL,
    extension INT DEFAULT NULL,
    password VARCHAR(255) DEFAULT NULL,
    estatus_cuenta ENUM('Activo', 'Inactivo', 'Pendiente', 'Bloqueado') NOT NULL DEFAULT 'Pendiente',
    intentos_fallidos INT NOT NULL DEFAULT 0,
    ultimo_intento_fallido DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ci),
    KEY idx_solicitante_nombre (nombre),
    KEY idx_solicitante_extension (extension)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS especialista (
    id INT NOT NULL AUTO_INCREMENT,
    ci VARCHAR(15) DEFAULT NULL,
    especialista VARCHAR(100) NOT NULL,
    rol ENUM('Jefe', 'Tecnico') NOT NULL DEFAULT 'Tecnico',
    area_especifica VARCHAR(100) NOT NULL DEFAULT 'General',
    correo VARCHAR(100) DEFAULT NULL,
    celular VARCHAR(20) DEFAULT NULL,
    foto VARCHAR(255) DEFAULT NULL,
    disponibilidad VARCHAR(50) NOT NULL DEFAULT 'Activo',
    password VARCHAR(255) DEFAULT NULL,
    estado_asistencia VARCHAR(50) NOT NULL DEFAULT 'Inactivo',
    hora_salida_permiso TIME DEFAULT NULL,
    motivo_permiso VARCHAR(255) DEFAULT NULL,
    estatus_cuenta ENUM('Activo', 'Inactivo', 'Pendiente', 'Bloqueado') NOT NULL DEFAULT 'Activo',
    intentos_fallidos INT NOT NULL DEFAULT 0,
    ultimo_intento_fallido DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_especialista_ci (ci),
    UNIQUE KEY uq_especialista_correo (correo),
    KEY idx_especialista_area (area_especifica),
    KEY idx_especialista_celular (celular),
    KEY idx_especialista_rol (rol),
    KEY idx_especialista_disponibilidad (disponibilidad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tipo (
    id INT NOT NULL AUTO_INCREMENT,
    tipo VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tipo_nombre (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS marca (
    id INT NOT NULL AUTO_INCREMENT,
    marca VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_marca_nombre (marca)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS solicitud (
    id INT NOT NULL AUTO_INCREMENT,
    ci VARCHAR(15) NOT NULL,
    area_problema VARCHAR(100) NOT NULL,
    tsolicitud INT DEFAULT NULL,
    marca_id INT DEFAULT NULL,
    descripcion TEXT NOT NULL,
    solucion TEXT DEFAULT NULL,
    estatus ENUM('ABIERTO', 'EN PROCESO', 'CERRADO', 'CANCELADO') NOT NULL DEFAULT 'ABIERTO',
    fechainicial DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fechafinal DATETIME DEFAULT NULL,
    especialista_id INT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_solicitud_estatus_fecha (estatus, fechainicial),
    KEY idx_solicitud_ci (ci),
    KEY idx_solicitud_especialista (especialista_id, estatus),
    KEY idx_solicitud_tipo (tsolicitud),
    KEY idx_solicitud_marca (marca_id),
    CONSTRAINT fk_solicitud_solicitante FOREIGN KEY (ci) REFERENCES solicitante (ci)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_solicitud_tipo FOREIGN KEY (tsolicitud) REFERENCES tipo (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_solicitud_marca FOREIGN KEY (marca_id) REFERENCES marca (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_solicitud_especialista FOREIGN KEY (especialista_id) REFERENCES especialista (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asistencia_historico (
    id INT NOT NULL AUTO_INCREMENT,
    id_especialista INT NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    fecha_inicio DATE DEFAULT NULL,
    fecha_fin_permiso DATE DEFAULT NULL,
    hora_regreso_estimada TIME DEFAULT NULL,
    fecha_fin DATE DEFAULT NULL,
    tipo_movimiento VARCHAR(50) NOT NULL,
    detalle TEXT DEFAULT NULL,
    reposo_archivo VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_usuario_new INT DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_asistencia_especialista (id_especialista, created_at),
    CONSTRAINT fk_asistencia_especialista FOREIGN KEY (id_especialista) REFERENCES especialista (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auditoria_general (
    id INT NOT NULL AUTO_INCREMENT,
    tipo_movimiento VARCHAR(100) NOT NULL,
    descripcion TEXT DEFAULT NULL,
    usuario VARCHAR(150) DEFAULT NULL,
    direccion_ip VARCHAR(50) DEFAULT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_auditoria_general_fecha (fecha),
    KEY idx_auditoria_general_tipo (tipo_movimiento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auditoria_solicitudes (
    id_auditoria INT NOT NULL AUTO_INCREMENT,
    id_solicitud INT DEFAULT NULL,
    estatus_anterior VARCHAR(50) DEFAULT NULL,
    estatus_nuevo VARCHAR(50) DEFAULT NULL,
    usuario_que_cambio VARCHAR(100) DEFAULT NULL,
    cedula_usuario VARCHAR(20) DEFAULT NULL,
    rol_usuario VARCHAR(50) DEFAULT NULL,
    direccion_ip VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    fecha_movimiento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_auditoria),
    KEY idx_auditoria_solicitud (id_solicitud),
    KEY idx_auditoria_solicitud_fecha (fecha_movimiento),
    CONSTRAINT fk_auditoria_solicitud FOREIGN KEY (id_solicitud) REFERENCES solicitud (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sistema_metadata (
    id INT NOT NULL AUTO_INCREMENT,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT DEFAULT NULL,
    meta_key VARCHAR(100) NOT NULL,
    meta_value TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_metadata (entity_type, entity_id, meta_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
    id INT NOT NULL AUTO_INCREMENT,
    user_type ENUM('especialista', 'solicitante') NOT NULL,
    ci VARCHAR(15) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_reset_token (token_hash),
    KEY idx_password_reset_user (user_type, ci),
    KEY idx_password_reset_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schema_migrations (
    filename VARCHAR(255) NOT NULL,
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (filename)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
