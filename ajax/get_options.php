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

// Si el área seleccionada es SIGA, ambas listas usan las mismas opciones.
if ($area === 'SIGA') {
    $sigaOptions = [
        'Seguridad',
        'Contabilidad',
        'Tesorería y Banco',
        'Nómina y Personal',
        'Presupuesto',
        'Viáticos'
    ];

    echo json_encode([
        'types' => getItemsFromDatabase($db, 'tipo', 'tipo', $sigaOptions),
        'brands' => getItemsFromDatabase($db, 'marca', 'marca', $sigaOptions),
    ]);
    exit;
}

// Si el área seleccionada es Soporte, devolver todos los tipos y marcas válidos de TI.
if ($area === 'Soporte') {
    $supportTypes = [
        'CPU',
        'Laptop',
        'Monitor',
        'Teclado',
        'Mause',
        'Cámara Web',
        'Telefono',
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
        'Mantenimiento Preventivo'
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
        'grandstream',
        'VIT',
        'Cisco',
        'Netgear'
    ];

    $types = getItemsFromDatabase($db, 'tipo', 'tipo', $supportTypes);
    $brands = getItemsFromDatabase($db, 'marca', 'marca', $supportBrands);

    echo json_encode(['types' => $types, 'brands' => $brands]);
    exit;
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
        'Integración Continua'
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
        'VIT'
    ];

    $types = getItemsFromDatabase($db, 'tipo', 'tipo', $devTypes);
    $brands = getItemsFromDatabase($db, 'marca', 'marca', $devBrands);

    echo json_encode(['types' => $types, 'brands' => $brands]);
    exit;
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
        'Servicio de Impresora'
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
        'AON',
        'Benq',
        'Compaq'
    ];

    $types = getItemsFromDatabase($db, 'tipo', 'tipo', $printerTypes);
    $brands = getItemsFromDatabase($db, 'marca', 'marca', $printerBrands);

    echo json_encode(['types' => $types, 'brands' => $brands]);
    exit;
}

// Mapeo básico área -> patrones de tipos/marcas. Ajusta según tu BD.
$mapping = [
    'Soporte' => [
        'types' => ['PC','Laptop','Computadora','Workstation','Router','Switch','Estación'],
        'brands' => ['HP','Dell','Lenovo','Acer','Asus']
    ],
    'Infraestructura' => [
        'types' => ['Servidor','Router','Switch','Firewall','NAS'],
        'brands' => ['Cisco','HP','Dell','Netgear']
    ],
    'Desarrollo' => [
        'types' => ['PC','Laptop','Servidor','Estación'],
        'brands' => ['HP','Dell','Lenovo']
    ],
    'Impresoras y Toner' => [
        'types' => ['Impresora','Multifuncional','Plotter'],
        'brands' => ['HP','Brother','Epson','Canon']
    ],
    'SIGA' => [
        'types' => ['Servidor','PC','Software'],
        'brands' => ['HP','Dell','IBM']
    ]
];

$brandPriority = [
    'Soporte' => ['Dell', 'HP', 'Lenovo', 'Compaq', 'Benq', 'AON'],
    'Infraestructura' => ['Cisco', 'Dell', 'HP', 'Netgear', 'Compaq', 'AON', 'Benq'],
    'Desarrollo' => ['Dell', 'HP', 'Lenovo', 'Compaq', 'AON', 'Benq'],
    'Impresoras y Toner' => ['HP', 'Canon', 'Epson', 'Brother', 'Dell', 'AON', 'Benq'],
    'SIGA' => ['IBM', 'Dell', 'HP', 'Compaq', 'AON']
];

function sortByPreference(array $items, array $priority, string $field): array
{
    $order = array_flip(array_map('mb_strtolower', $priority));
    usort($items, function ($a, $b) use ($order, $field) {
        $aKey = mb_strtolower($a[$field]);
        $bKey = mb_strtolower($b[$field]);
        $aPos = $order[$aKey] ?? 999;
        $bPos = $order[$bKey] ?? 999;
        if ($aPos === $bPos) {
            return $a[$field] <=> $b[$field];
        }
        return $aPos <=> $bPos;
    });
    return $items;
}

$types = [];
$brands = [];

try {
    if ($db) {
        // Si existe una propuesta generada previamente, usar IDs desde el archivo
        $suggestPath = __DIR__ . '/../scripts/mapping_suggested.json';
        if (file_exists($suggestPath)) {
            $json = json_decode(file_get_contents($suggestPath), true);
            if (isset($json[$area])) {
                $areaData = $json[$area];
                $typeIds = array_column($areaData['types'], 'id');
                $brandIds = array_column($areaData['brands'], 'id');

                if (!empty($typeIds)) {
                    $in = implode(',', array_map('intval', $typeIds));
                    $stmt = $db->query("SELECT id, tipo FROM tipo WHERE id IN ($in) ORDER BY tipo ASC");
                    $types = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                if (!empty($brandIds)) {
                    $in2 = implode(',', array_map('intval', $brandIds));
                    $stmt = $db->query("SELECT id, marca FROM marca WHERE id IN ($in2) ORDER BY marca ASC");
                    $brands = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                // limpiar duplicados por nombre (case-insensitive)
                $cleanTypes = [];
                $seen = [];
                foreach ($types as $t) {
                    $key = mb_strtolower($t['tipo']);
                    if (!isset($seen[$key])) { $cleanTypes[] = $t; $seen[$key] = true; }
                }
                $cleanBrands = [];
                $seen = [];
                foreach ($brands as $b) {
                    $key = mb_strtolower($b['marca']);
                    if (!isset($seen[$key])) { $cleanBrands[] = $b; $seen[$key] = true; }
                }
                $cleanBrands = sortByPreference($cleanBrands, $brandPriority[$area] ?? [], 'marca');
                echo json_encode(['types' => $cleanTypes, 'brands' => $cleanBrands]);
                exit;
            }
        }
        // Buscar tipos basados en patrones si existen
        if (isset($mapping[$area]) && !empty($mapping[$area]['types'])) {
            $patterns = $mapping[$area]['types'];
            $where = [];
            $params = [];
            foreach ($patterns as $i => $p) {
                $where[] = "tipo LIKE :p$i";
                $params[":p$i"] = "%$p%";
            }
            $sql = 'SELECT id, tipo FROM tipo WHERE ' . implode(' OR ', $where) . ' ORDER BY tipo ASC';
            $stmt = $db->prepare($sql);
            foreach ($params as $k => $v) $stmt->bindValue($k, $v);
            $stmt->execute();
            $types = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // Si no se encontraron tipos filtrados, devolver todos como fallback
        if (empty($types)) {
            $stmt = $db->query('SELECT id, tipo FROM tipo ORDER BY tipo ASC');
            $types = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // Buscar marcas basadas en mapping
        if (isset($mapping[$area]) && !empty($mapping[$area]['brands'])) {
            $patterns = $mapping[$area]['brands'];
            $where = [];
            $params = [];
            foreach ($patterns as $i => $p) {
                $where[] = "marca LIKE :m$i";
                $params[":m$i"] = "%$p%";
            }
            $sql = 'SELECT id, marca FROM marca WHERE ' . implode(' OR ', $where) . ' ORDER BY marca ASC';
            $stmt = $db->prepare($sql);
            foreach ($params as $k => $v) $stmt->bindValue($k, $v);
            $stmt->execute();
            $brands = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // Fallback: todas las marcas
        if (empty($brands)) {
            $stmt = $db->query('SELECT id, marca FROM marca ORDER BY marca ASC');
            $brands = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}

// limpiar duplicados por nombre (case-insensitive) antes de devolver
$cleanTypes = [];
$seen = [];
foreach ($types as $t) {
    $key = mb_strtolower($t['tipo']);
    if (!isset($seen[$key])) { $cleanTypes[] = $t; $seen[$key] = true; }
}
$cleanBrands = [];
$seen = [];
foreach ($brands as $b) {
    $key = mb_strtolower($b['marca']);
    if (!isset($seen[$key])) { $cleanBrands[] = $b; $seen[$key] = true; }
}
$cleanBrands = sortByPreference($cleanBrands, $brandPriority[$area] ?? [], 'marca');

echo json_encode(['types' => $cleanTypes, 'brands' => $cleanBrands]);
