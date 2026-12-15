-- FONDAS - Corrección de texto de ubicación importado con codificación incorrecta.
-- "Tecnolog??a de la Informaci??n" (bytes 3F 3F) -> "Tecnología de la Información" (UTF-8).
-- Idempotente: solo actúa mientras el valor corrupto siga presente.

UPDATE solicitante
SET ubicacion = CONVERT(0x5465636E6F6C6F67C3AD61206465206C6120496E666F726D616369C3B36E USING utf8mb4)
WHERE HEX(ubicacion) = '5465636E6F6C6F673F3F61206465206C6120496E666F726D6163693F3F6E';
