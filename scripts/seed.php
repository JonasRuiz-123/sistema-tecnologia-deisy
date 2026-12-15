<?php
/**
 * Datos mínimos de desarrollo.
 * Uso: php scripts/seed.php [--demo]
 *
 * Sin --demo solo carga catálogos (tipos de equipo y marcas).
 * Con --demo crea además cuentas de ejemplo de personal y solicitantes.
 *
 * ADVERTENCIA: el modo --demo reinicia las contraseñas de los usuarios semilla.
 * No ejecutar en producción con datos reales.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

try {
    $db = (new Database())->getConnection();
    $db->beginTransaction();

    $types = [
        'CPU', 'Laptop', 'Monitor', 'Teclado', 'Ratón', 'Impresora', 'Multifuncional',
        'Escáner', 'Router', 'Switch', 'Servidor', 'Software administrativo',
        'Sistema operativo', 'Tóner', 'Cartucho', 'Cable de red', 'UPS',
    ];
    $brands = [
        'HP', 'Dell', 'Lenovo', 'Canon', 'Epson', 'Brother', 'Cisco', 'Samsung',
        'Xerox', 'Kyocera', 'Otro',
    ];

    $insertType = $db->prepare('INSERT IGNORE INTO tipo (tipo) VALUES (:tipo)');
    foreach ($types as $type) {
        $insertType->execute([':tipo' => $type]);
    }

    $insertBrand = $db->prepare('INSERT IGNORE INTO marca (marca) VALUES (:marca)');
    foreach ($brands as $brand) {
        $insertBrand->execute([':marca' => $brand]);
    }

    $demo = in_array('--demo', $argv ?? [], true);
    $hash = password_hash('Fondas2026*', PASSWORD_DEFAULT);

    if ($demo) {
        $staff = [
            ['10000001', 'Gerente de Tecnología', 'Gerente', 'Gerencia', 'gerente@fondas.local'],
            ['10000002', 'Técnico de Soporte', 'Tecnico', 'Soporte Técnico', 'soporte@fondas.local'],
            ['10000003', 'Técnico de Infraestructura', 'Tecnico', 'Infraestructura', 'infraestructura@fondas.local'],
            ['10000004', 'Técnico de Desarrollo', 'Tecnico', 'Desarrollo', 'desarrollo@fondas.local'],
            ['10000005', 'Técnico de Impresoras', 'Tecnico', 'Impresoras y Toner', 'impresoras@fondas.local'],
            ['10000006', 'Analista SIGA', 'Tecnico', 'Analista Funcional', 'siga@fondas.local'],
        ];

        $upsertStaff = $db->prepare(
            'INSERT INTO especialista (ci, especialista, rol, area_especifica, correo, disponibilidad, password, estatus_cuenta)
             VALUES (:ci, :nombre, :rol, :area, :correo, :disponibilidad, :password, :estatus)
             ON DUPLICATE KEY UPDATE
                especialista = VALUES(especialista),
                rol = VALUES(rol),
                area_especifica = VALUES(area_especifica),
                correo = VALUES(correo),
                disponibilidad = VALUES(disponibilidad),
                password = VALUES(password),
                estatus_cuenta = VALUES(estatus_cuenta)'
        );

        foreach ($staff as [$ci, $name, $role, $area, $email]) {
            $upsertStaff->execute([
                ':ci' => $ci,
                ':nombre' => $name,
                ':rol' => $role,
                ':area' => $area,
                ':correo' => $email,
                ':disponibilidad' => 'Activo',
                ':password' => $hash,
                ':estatus' => 'Activo',
            ]);
        }
    }

    $requesters = [
        ['20000001', 'Usuario Solicitante', 'Gerencia de Tecnología', 5006],
        ['20000002', 'María Pérez', 'Gerencia de Administración', 5010],
    ];

    $upsertRequester = $db->prepare(
        'INSERT INTO solicitante (ci, nombre, ubicacion, extension, password, estatus_cuenta)
         VALUES (:ci, :nombre, :ubicacion, :extension, :password, :estatus)
         ON DUPLICATE KEY UPDATE
            nombre = VALUES(nombre),
            ubicacion = VALUES(ubicacion),
            extension = VALUES(extension),
            password = VALUES(password),
            estatus_cuenta = VALUES(estatus_cuenta)'
    );

    foreach ($requesters as [$ci, $name, $location, $extension]) {
        $upsertRequester->execute([
            ':ci' => $ci,
            ':nombre' => $name,
            ':ubicacion' => $location,
            ':extension' => $extension,
            ':password' => $hash,
            ':estatus' => 'Activo',
        ]);
    }

    $db->commit();

    fwrite(STDOUT, "Datos semilla cargados correctamente." . PHP_EOL . PHP_EOL);

    if ($demo) {
        fwrite(STDOUT, "Contraseña para todos los usuarios: Fondas2026*" . PHP_EOL);
        fwrite(STDOUT, "Gerente:      10000001" . PHP_EOL);
        fwrite(STDOUT, "Técnico:      10000002" . PHP_EOL);
        fwrite(STDOUT, "Solicitante:  20000001" . PHP_EOL);
    } else {
        fwrite(STDOUT, "Solo catálogos. Use --demo para crear cuentas de ejemplo." . PHP_EOL);
    }
} catch (Throwable $exception) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, 'Error: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
