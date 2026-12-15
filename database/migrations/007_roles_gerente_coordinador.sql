-- FONDAS - Renombrado del rol Jefe a Gerente y alta del rol Coordinador.
-- Coordinador comparte exactamente los mismos permisos que Gerente.

-- 1) Permitir ambos valores durante la conversión de datos.
ALTER TABLE especialista
    MODIFY rol ENUM('Jefe', 'Gerente', 'Coordinador', 'Tecnico') NOT NULL DEFAULT 'Tecnico';

-- 2) Renombrar el rol existente.
UPDATE especialista SET rol = 'Gerente' WHERE rol = 'Jefe';

-- 3) Dejar el enum final sin el valor antiguo.
ALTER TABLE especialista
    MODIFY rol ENUM('Gerente', 'Coordinador', 'Tecnico') NOT NULL DEFAULT 'Tecnico';
