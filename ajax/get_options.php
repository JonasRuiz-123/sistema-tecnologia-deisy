<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/database.php';

require_login();

header('Content-Type: application/json; charset=UTF-8');
ini_set('display_errors', '0');

set_exception_handler(static function (Throwable $exception): void {
    app_log('Error en get_options', ['error' => $exception->getMessage()]);
    json_response(['error' => 'No se pudieron cargar las opciones.'], 500);
});

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Método no permitido.'], 405);
}

if (!verify_csrf(false)) {
    json_response(['error' => 'Sesión expirada. Recargue la página.'], 419);
}

$database = new Database();
$db = $database->getConnection();

$area = (string) ($_POST['area'] ?? '');

if ($area === '' || !array_key_exists($area, area_specialty_map())) {
    json_response(['error' => 'Área no válida.'], 422);
}

function getItemsFromDatabase(PDO $db, string $table, string $column, array $items): array
{
    $allowed = [
        'tipo' => 'tipo',
        'marca' => 'marca',
    ];

    if (!isset($allowed[$table]) || $allowed[$table] !== $column || $items === []) {
        return [];
    }

    $existing = [];
    foreach ($db->query("SELECT id, $column FROM $table")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $existing[mb_strtolower(trim((string) $row[$column]))] = [
            'id' => (int) $row['id'],
            'label' => (string) $row[$column],
        ];
    }

    $results = [];
    // La clave única del catálogo puede ser insensible a mayúsculas y acentos.
    // ON DUPLICATE KEY UPDATE devuelve el ID existente sin lanzar un error fatal.
    $insert = $db->prepare(
        "INSERT INTO $table ($column) VALUES (:value)
         ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)"
    );
    $lookup = $db->prepare("SELECT id, $column FROM $table WHERE LOWER($column) = LOWER(:value) LIMIT 1");

    foreach ($items as $item) {
        $item = trim((string) $item);
        if ($item === '') {
            continue;
        }

        $key = mb_strtolower($item);

        if (!isset($existing[$key])) {
            $insert->execute([':value' => $item]);
            $idInsertado = (int) $db->lastInsertId();

            if ($idInsertado <= 0) {
                $lookup->execute([':value' => $item]);
                $row = $lookup->fetch(PDO::FETCH_ASSOC);
                if (!$row) {
                    continue;
                }
                $existing[$key] = ['id' => (int) $row['id'], 'label' => (string) $row[$column]];
            } else {
                $existing[$key] = ['id' => $idInsertado, 'label' => $item];
            }
        }

        $results[] = ['id' => $existing[$key]['id'], $column => $existing[$key]['label']];
    }

    return $results;
}

// Si el area seleccionada es SIGA, ambas listas usan las mismas opciones.
if ($area === 'SIGA') {
    $sigaOptions = [
        'Seguridad',
        'Contabilidad',
        'Tesorería y Banco',
        'Nómina y Personal',
        'Presupuesto',
        'Viáticos',
    ];

    json_response([
        'types' => getItemsFromDatabase($db, 'tipo', 'tipo', $sigaOptions),
        'brands' => getItemsFromDatabase($db, 'marca', 'marca', $sigaOptions),
    ]);
}

// Soporte / Soporte Tecnico.
if ($area === 'Soporte' || $area === 'Soporte Técnico') {
    $supportTypes = [
        'CPU',
        'Laptop',
        'Monitor',
        'Teclado',
        'Ratón',
        'Cámara Web',
        'Teléfono IP / Analógico',
        'Impresora',
        'Escáner',
        'Router',
        'Switch',
        'Cable de Red (Patch Cord)',
        'Punto de Red / Jack',
        'UPS / Protector de Voltaje',
        'Regulador',
        'Sistema Operativo',
        'Software Administrativo',
        'Correo Electrónico',
        'Ofimática',
        'CCTV / Cámaras',
        'Instalación / Mudanza',
        'Mantenimiento Preventivo',
    ];

    $supportBrands = [
        'HP',
        'Dell',
        'Lenovo',
        'Samsung',
        'Compaq',
        'AON',
        'Benq',
        'Sentey',
        'Grandstream',
        'VIT',
        'Cisco',
        'Netgear',
        'Otro',
    ];

    json_response([
        'types' => getItemsFromDatabase($db, 'tipo', 'tipo', $supportTypes),
        'brands' => getItemsFromDatabase($db, 'marca', 'marca', $supportBrands),
    ]);
}

if ($area === 'Infraestructura') {
    $infraTypes = [
        'Servidor',
        'Router',
        'Switch',
        'Firewall',
        'NAS',
        'Cable de Red (Patch Cord)',
        'Punto de Red / Jack',
        'UPS / Protector de Voltaje',
        'CCTV / Cámaras',
        'Teléfono IP / Analógico',
        'Instalación / Mudanza',
        'Mantenimiento Preventivo',
    ];

    $infraBrands = [
        'Cisco',
        'HP',
        'Dell',
        'Netgear',
        'MikroTik',
        'Ubiquiti',
        'TP-Link',
        'Grandstream',
        'APC',
        'Otro',
    ];

    json_response([
        'types' => getItemsFromDatabase($db, 'tipo', 'tipo', $infraTypes),
        'brands' => getItemsFromDatabase($db, 'marca', 'marca', $infraBrands),
    ]);
}

if ($area === 'Desarrollo') {
    $devTypes = [
        'PC',
        'Laptop',
        'Servidor',
        'Estación',
        'Sistema Operativo',
        'Software Administrativo',
        'Correo Electrónico',
        'Ofimática',
        'Bases de Datos',
        'IDE / Desarrollo',
        'Aplicación Web',
        'Aplicación Móvil',
        'Control de Versiones',
        'Integración Continua',
    ];

    $devBrands = [
        'HP',
        'Dell',
        'Lenovo',
        'Microsoft',
        'IBM',
        'Oracle',
        'Cisco',
        'AON',
        'Compaq',
        'Benq',
        'VIT',
        'Otro',
    ];

    json_response([
        'types' => getItemsFromDatabase($db, 'tipo', 'tipo', $devTypes),
        'brands' => getItemsFromDatabase($db, 'marca', 'marca', $devBrands),
    ]);
}

if ($area === 'Impresoras y Toner') {
    $printerTypes = [
        'Impresora',
        'Multifuncional',
        'Plotter',
        'Escáner',
        'Tóner',
        'Cartucho',
        'Mantenimiento de Impresora',
        'Reparación de Impresora',
        'Servicio de Impresora',
    ];

    $printerBrands = [
        'HP',
        'Canon',
        'Epson',
        'Brother',
        'Samsung',
        'Lexmark',
        'Sharp',
        'Ricoh',
        'Kyocera',
        'Xerox',
        'Konica Minolta',
        'Dell',
        'Otro',
    ];

    json_response([
        'types' => getItemsFromDatabase($db, 'tipo', 'tipo', $printerTypes),
        'brands' => getItemsFromDatabase($db, 'marca', 'marca', $printerBrands),
    ]);
}

$types = $db->query('SELECT id, tipo FROM tipo ORDER BY tipo ASC')->fetchAll(PDO::FETCH_ASSOC);
$brands = $db->query('SELECT id, marca FROM marca ORDER BY marca ASC')->fetchAll(PDO::FETCH_ASSOC);
json_response(['types' => $types, 'brands' => $brands]);
