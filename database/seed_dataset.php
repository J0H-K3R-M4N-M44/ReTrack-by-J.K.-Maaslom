<?php
/**
 * RepairTrack Whole-Dataset Deterministic Seeder
 *
 * Populates all 31 tables with realistic Philippine repair-shop data
 * (2025-2026 PHP pricing, 90-day time-series analytics, full supply ledger,
 * multi-version quotes, mismatches, chats, QR logs, and audit trails)
 * while preserving canonical demo accounts (password123) and flagship
 * ticket codes so README walkthroughs and `tests/run_all.php` pass 100%.
 *
 * Usage:
 *   php database/seed_dataset.php --fresh
 *   php database/seed_dataset.php --fresh --scale=medium --seed=20261212 --days=90
 *   php database/seed_dataset.php --fresh --scale=demo
 *   php database/seed_dataset.php --fresh --scale=large
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';

use App\Core\Database;
use App\Core\Helpers;

// Parse CLI arguments
$opts = [
    'fresh' => false,
    'force' => false,
    'scale' => 'medium',
    'seed'  => 20261212,
    'days'  => 90,
];
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--fresh') {
        $opts['fresh'] = true;
    } elseif ($arg === '--force') {
        $opts['force'] = true;
    } elseif (str_starts_with($arg, '--scale=')) {
        $val = strtolower(trim(substr($arg, 8)));
        if (in_array($val, ['demo', 'medium', 'large'], true)) {
            $opts['scale'] = $val;
        }
    } elseif (str_starts_with($arg, '--seed=')) {
        $opts['seed'] = max(1, (int) substr($arg, 7));
    } elseif (str_starts_with($arg, '--days=')) {
        $opts['days'] = max(14, min(365, (int) substr($arg, 7)));
    } elseif (preg_match('/^--env=(online|offline)$/i', $arg, $m)) {
        putenv('APP_ENV=' . strtolower($m[1]));
        $_SERVER['APP_ENV'] = strtolower($m[1]);
    }
}

if (Helpers::isOnline() && !$opts['force']) {
    fwrite(STDERR, "Refusing to seed in online/production mode without --force.\n");
    exit(1);
}

date_default_timezone_set((string) Helpers::config('app.timezone', 'Asia/Manila'));
$pdo = Database::getConnection();

if (!$opts['fresh']) {
    $existingTickets = (int) $pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn();
    if ($existingTickets > 0) {
        fwrite(STDERR, "Database already contains {$existingTickets} ticket(s). Re-run with --fresh to truncate and re-seed.\n");
        exit(1);
    }
}

/**
 * Deterministic RNG wrapper (PHP 8.1+ compatible).
 */
final class SeedRng
{
    private ?\Random\Randomizer $randomizer = null;

    public function __construct(int $seed)
    {
        if (class_exists(\Random\Randomizer::class) && class_exists(\Random\Engine\Mt19937::class)) {
            $this->randomizer = new \Random\Randomizer(new \Random\Engine\Mt19937($seed));
        } else {
            mt_srand($seed);
        }
    }

    public function int(int $min, int $max): int
    {
        if ($min >= $max) {
            return $min;
        }
        return $this->randomizer ? $this->randomizer->getInt($min, $max) : mt_rand($min, $max);
    }

    public function chance(int $percent): bool
    {
        return $this->int(1, 100) <= $percent;
    }

    /** @template T @param array<int, T> $items @return T */
    public function pick(array $items)
    {
        return $items[$this->int(0, count($items) - 1)];
    }

    /** @param array<string, int> $weights */
    public function weightedPick(array $weights): string
    {
        $total = array_sum($weights);
        $roll = $this->int(1, max(1, $total));
        $acc = 0;
        foreach ($weights as $key => $w) {
            $acc += $w;
            if ($roll <= $acc) {
                return (string) $key;
            }
        }
        return (string) array_key_first($weights);
    }

    public function hex(int $len): string
    {
        $chars = '0123456789ABCDEF';
        $out = '';
        for ($i = 0; $i < $len; $i++) {
            $out .= $chars[$this->int(0, 15)];
        }
        return $out;
    }
}

$rng = new SeedRng($opts['seed']);
$scaleCfg = match ($opts['scale']) {
    'demo'  => ['customers' => 28, 'tickets' => 36, 'supply_invoices' => 8, 'supply_requests' => 6],
    'large' => ['customers' => 180, 'tickets' => 300, 'supply_invoices' => 24, 'supply_requests' => 20],
    default => ['customers' => 85, 'tickets' => 120, 'supply_invoices' => 14, 'supply_requests' => 12],
};

// Default bcrypt hash for 'password123'
$defaultPwHash = '$2y$10$3QOV6rm5eMd23mAwliTTE.h8yj8tDkY/234D96E43vnTk78Zwa.mO';
$nowTs = time();
$fmt = static fn (int $ts): string => date('Y-m-d H:i:s', $ts);
$fmtDate = static fn (int $ts): string => date('Y-m-d', $ts);

// Helper: check if base table exists (excludes views like rt_messages)
$baseTables = [];
foreach ($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM) as $row) {
    $baseTables[(string) $row[0]] = true;
}
$hasTable = static fn (string $t): bool => isset($baseTables[$t]);

echo "RepairTrack Dataset Seeder | scale={$opts['scale']} | seed={$opts['seed']} | days={$opts['days']}\n";

// ---------------------------------------------------------------------------
// 1. TRUNCATE TRANSACTIONAL TABLES SAFELY (--fresh)
// ---------------------------------------------------------------------------
if ($opts['fresh']) {
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $truncateOrder = [
        'audit_logs', 'login_attempts', 'password_reset_tokens', 'contact_verifications',
        'qr_rate_limits', 'operational_logs', 'ticket_events',
        'qr_scan_logs', 'sms_logs', 'notifications_log',
        'progress_notes', 'messages', 'payments', 'invoices',
        'receipt_items', 'receipts', 'quote_items', 'quotes',
        'ticket_part_allocations', 'supply_movements', 'supply_invoice_items',
        'supply_requests', 'supply_invoices', 'supplies',
        'ticket_status_history', 'tickets', 'customers', 'users', 'branches',
    ];
    foreach ($truncateOrder as $tbl) {
        if ($hasTable($tbl)) {
            $pdo->exec("TRUNCATE TABLE `{$tbl}`");
        }
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}

// ---------------------------------------------------------------------------
// 2. ENSURE DEVICE & ISSUE CATALOG
// ---------------------------------------------------------------------------
if ($hasTable('device_types')) {
    $types = [
        [1, 'iOS (iPhone / iPad)'],
        [2, 'Android'],
        [3, 'MacBook'],
        [4, 'Windows Laptop'],
        [5, 'Desktop PC'],
        [6, 'Gaming Console'],
    ];
    $st = $pdo->prepare('INSERT IGNORE INTO device_types (id, name, is_active) VALUES (?, ?, 1)');
    foreach ($types as $t) {
        $st->execute($t);
    }

    $brands = [
        [1, 1, 'Apple'], [2, 2, 'Samsung'], [3, 2, 'Xiaomi'], [4, 2, 'OPPO'], [5, 2, 'Vivo'],
        [6, 2, 'Google'], [7, 2, 'OnePlus'], [8, 3, 'Apple'], [9, 4, 'Lenovo'], [10, 4, 'Dell'],
        [11, 4, 'HP'], [12, 4, 'ASUS'], [13, 4, 'Acer'], [14, 5, 'Custom Build'], [15, 5, 'Dell'],
        [16, 6, 'Sony'], [17, 6, 'Nintendo'], [18, 6, 'Microsoft'],
    ];
    $st = $pdo->prepare('INSERT IGNORE INTO device_brands (id, device_type_id, name, is_active) VALUES (?, ?, ?, 1)');
    foreach ($brands as $b) {
        $st->execute($b);
    }

    $models = [
        [1, 'iPhone 13 Pro'], [1, 'iPhone 14'], [1, 'iPhone 14 Pro Max'], [1, 'iPhone 15 Pro'],
        [1, 'iPhone 16 Pro Max'], [1, 'iPad Air 5th Gen'], [1, 'iPad Pro 11" M2'],
        [2, 'Galaxy S23 Ultra'], [2, 'Galaxy S24 Ultra'], [2, 'Galaxy Z Flip 4'], [2, 'Galaxy A55 5G'],
        [3, 'Xiaomi 13T Pro'], [3, 'Redmi Note 13 Pro'], [3, 'POCO F6'],
        [4, 'OPPO Reno 11'], [5, 'Vivo V30'], [6, 'Pixel 8 Pro'], [7, 'OnePlus 11 5G'],
        [8, 'MacBook Air M1'], [8, 'MacBook Air M2'], [8, 'MacBook Air M3'], [8, 'MacBook Pro 14" M1'], [8, 'MacBook Pro 14" M3'],
        [9, 'ThinkPad X1 Carbon'], [9, 'Legion 5 Pro'], [9, 'IdeaPad Slim 5'],
        [10, 'XPS 13 9310'], [10, 'Inspiron 15'], [11, 'Pavilion 15'], [11, 'Victus 16'],
        [12, 'ROG Zephyrus G14'], [12, 'Zenbook 14'], [12, 'TUF Gaming A15'],
        [13, 'Nitro 5'], [13, 'Swift Go 14'],
        [14, 'Mini-ITX Gaming PC'], [14, 'ATX Workstation'], [15, 'OptiPlex 7010'],
        [16, 'PlayStation 5'], [16, 'PlayStation 5 Slim'], [17, 'Nintendo Switch OLED'], [18, 'Xbox Series X'],
    ];
    $st = $pdo->prepare('INSERT IGNORE INTO device_models (brand_id, name, is_active) VALUES (?, ?, 1)');
    foreach ($models as $m) {
        $st->execute($m);
    }

    $issues = [
        [1, null, 'Cracked / Broken Screen', 'Display'],
        [2, null, 'Ghost Touch / Unresponsive Touchscreen', 'Display'],
        [3, null, 'Battery Draining Fast / Swollen Battery', 'Power'],
        [4, null, 'Not Charging / Loose Charging Port', 'Power'],
        [5, null, 'No Power / Won\'t Turn On', 'Motherboard'],
        [6, null, 'Water / Liquid Damage', 'Motherboard'],
        [7, null, 'Overheating / Loud Fan Noise', 'Thermal'],
        [8, null, 'Speaker / Microphone Not Working', 'Audio'],
        [9, null, 'Camera Blurry / Cracked Lens', 'Camera'],
        [10, null, 'Software Bootloop / OS Reinstall', 'Software'],
        [11, 3, 'Sticky / Non-Working Keyboard Keys', 'Input'],
        [12, 4, 'Broken Hinge / Chassis Crack', 'Chassis'],
        [13, 6, 'HDMI Port No Display Output', 'Display'],
    ];
    $st = $pdo->prepare('INSERT IGNORE INTO common_issues (id, device_type_id, title, category, is_active) VALUES (?, ?, ?, ?, 1)');
    foreach ($issues as $iss) {
        $st->execute($iss);
    }
}

// ---------------------------------------------------------------------------
// 3. BRANCHES (4 Realistic Philippine Branches; preserves IDs 1 & 2)
// ---------------------------------------------------------------------------
$branches = [
    [1, 'Manila Main Branch',    'MNL-01', '128 Espana Blvd, Sampaloc, Manila',            '02-8555-0101', 'manila@repairtrack.local'],
    [2, 'Cebu City Branch',      'CEB-02', '45 Osmena Blvd, Cebu City, Cebu',              '032-412-0202', 'cebu@repairtrack.local'],
    [3, 'Davao South Branch',    'DVO-03', '88 J.P. Laurel Ave, Bajada, Davao City',       '082-224-0303', 'davao@repairtrack.local'],
    [4, 'Quezon City Hub',       'QC-04',  '215 Katipunan Ave, Loyola Heights, Quezon City','02-8772-0404', 'qc@repairtrack.local'],
];
$brSt = $pdo->prepare(
    'INSERT INTO branches (id, name, code, address, contact_number, email, is_active, created_at)
     VALUES (?, ?, ?, ?, ?, ?, 1, ?)'
);
$branchCreated = $fmt($nowTs - (180 * 86400));
foreach ($branches as $b) {
    $brSt->execute([$b[0], $b[1], $b[2], $b[3], $b[4], $b[5], $branchCreated]);
}

// ---------------------------------------------------------------------------
// 4. STAFF USERS (14 Staff; preserves IDs 1-6 & password123)
// ---------------------------------------------------------------------------
$userCols = array_flip($pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN));
$hasContactCol = isset($userCols['contact_number']);
$hasPrefsCol = isset($userCols['preferences_json']);

$staffRows = [
    // Canonical IDs 1-6
    [1, null, 'Alex Rivera (Admin)', 'admin@repairtrack.local',       'admin',      '09170001001'],
    [2, 1,    'Maria Santos',        'cashier.mnl@repairtrack.local', 'cashier',    '09170001002'],
    [3, 2,    'Carlo Mendoza',       'cashier.ceb@repairtrack.local', 'cashier',    '09170001003'],
    [4, 1,    'Juan Dela Cruz',      'tech1.mnl@repairtrack.local',   'technician', '09170001004'],
    [5, 1,    'Paolo Reyes',         'tech2.mnl@repairtrack.local',   'technician', '09170001005'],
    [6, 2,    'Liza Bautista',       'tech1.ceb@repairtrack.local',   'technician', '09170001006'],
    // Expanded multi-branch team (IDs 7-14)
    [7, null, 'Elena Ramos (Admin)', 'admin2@repairtrack.local',      'admin',      '09170001007'],
    [8, 3,    'Jessa Navarro',       'cashier.dvo@repairtrack.local', 'cashier',    '09170001008'],
    [9, 4,    'Kenji Tan',           'cashier.qc@repairtrack.local',  'cashier',    '09170001009'],
    [10, 2,   'Marco Villanueva',    'tech2.ceb@repairtrack.local',   'technician', '09170001010'],
    [11, 3,   'Ramon Soriano',       'tech1.dvo@repairtrack.local',   'technician', '09170001011'],
    [12, 3,   'Tricia Lim',          'tech2.dvo@repairtrack.local',   'technician', '09170001012'],
    [13, 4,   'Dennis Aquino',       'tech1.qc@repairtrack.local',    'technician', '09170001013'],
    [14, 4,   'Celine Pascual',      'tech2.qc@repairtrack.local',    'technician', '09170001014'],
];

$branchCashiers = [1 => [2], 2 => [3], 3 => [8], 4 => [9]];
$branchTechs = [1 => [4, 5], 2 => [6, 10], 3 => [11, 12], 4 => [13, 14]];
$adminIds = [1, 7];
$staffById = [];

foreach ($staffRows as $u) {
    $staffById[$u[0]] = [
        'id' => $u[0], 'branch_id' => $u[1], 'full_name' => $u[2],
        'email' => $u[3], 'role' => $u[4], 'contact_number' => $u[5],
    ];
    $cols = ['id', 'branch_id', 'full_name', 'email', 'password_hash', 'role', 'is_active', 'created_at'];
    $vals = [$u[0], $u[1], $u[2], $u[3], $defaultPwHash, $u[4], 1, $branchCreated];
    if ($hasContactCol) {
        $cols[] = 'contact_number';
        $vals[] = $u[5];
        $cols[] = 'email_verified_at';
        $vals[] = $branchCreated;
    }
    if ($hasPrefsCol) {
        $cols[] = 'preferences_json';
        $vals[] = json_encode(['theme' => 'light', 'density' => 'comfortable', 'default_view' => 'kanban']);
    }
    $ph = implode(',', array_fill(0, count($cols), '?'));
    $pdo->prepare('INSERT INTO users (' . implode(',', $cols) . ') VALUES (' . $ph . ')')->execute($vals);
}

// ---------------------------------------------------------------------------
// 5. SUPPLIES INVENTORY ACROSS ALL 4 BRANCHES (Model-Compatible PH Pricing)
// ---------------------------------------------------------------------------
$supplyTemplates = [
    // [sku, name, category, compatible_device, supplier, cost, sell, baseStock, reorder]
    ['SCR-IP13P-OLED', 'iPhone 13 Pro OLED Display Assembly',       'Screen',            'Apple iPhone 13 Pro',        'MetroParts PH',     4200, 6800, 12, 3],
    ['SCR-IP14-OLED',  'iPhone 14 Super Retina OLED Display',       'Screen',            'Apple iPhone 14',            'MetroParts PH',     4600, 7400, 10, 3],
    ['SCR-IP14P-OLED', 'iPhone 14 Pro Max Soft-OLED Assembly',      'Screen',            'Apple iPhone 14 Pro Max',    'MetroParts PH',     5900, 9500,  3, 3], // Low stock trigger
    ['SCR-IP15P-OLED', 'iPhone 15 Pro LTPO OLED Assembly',          'Screen',            'Apple iPhone 15 Pro',        'MetroParts PH',     7400, 11800, 6, 2],
    ['BAT-IP13-OEM',   'iPhone 13 / 13 Pro OEM Battery Pack',       'Battery',           'Apple iPhone 13 Pro',        'PowerCell Supply',   950, 1850, 18, 4],
    ['BAT-IP14-OEM',   'iPhone 14 / 14 Pro High-Cycle Battery',     'Battery',           'Apple iPhone 14',            'PowerCell Supply',  1100, 2150, 15, 4],
    ['BAT-IP15-OEM',   'iPhone 15 Pro Original Grade Battery',      'Battery',           'Apple iPhone 15 Pro',        'PowerCell Supply',  1450, 2800, 11, 3],
    ['SCR-S23U-AMOL',  'Samsung Galaxy S23 Ultra Dynamic AMOLED',   'Screen',            'Samsung Galaxy S23 Ultra',   'KoreaTech Parts',   6900, 10800, 7, 2],
    ['SCR-S24U-AMOL',  'Samsung Galaxy S24 Ultra AMOLED Assembly',  'Screen',            'Samsung Galaxy S24 Ultra',   'KoreaTech Parts',   7800, 12200, 5, 2],
    ['SCR-A55-AMOL',   'Samsung Galaxy A55 5G Super AMOLED Panel',  'Screen',            'Samsung Galaxy A55 5G',      'KoreaTech Parts',   2200, 3800, 12, 3],
    ['BAT-SAM-S23',    'Samsung Galaxy S23/S24 Series Battery',     'Battery',           'Samsung Galaxy S23 Ultra',   'PowerCell Supply',   900, 1750, 14, 4],
    ['SCR-RN13P-AMOL', 'Redmi Note 13 Pro AMOLED Screen Assembly',  'Screen',            'Xiaomi Redmi Note 13 Pro',   'SinoTech Manila',   1750, 3200, 11, 3],
    ['SCR-X13TP-AMOL', 'Xiaomi 13T Pro 144Hz AMOLED Assembly',      'Screen',            'Xiaomi Xiaomi 13T Pro',      'SinoTech Manila',   2600, 4600,  8, 2],
    ['SCR-RENO11-OL',  'OPPO Reno 11 Curved AMOLED Display',        'Screen',            'OPPO OPPO Reno 11',          'SinoTech Manila',   2400, 4200,  9, 3],
    ['CHG-USBC-UNI',   'USB-C Fast-Charge Port Flex Module',        'Charging Port',     'Android / Samsung / Xiaomi', 'MetroParts PH',      320,  950, 28, 6],
    ['CHG-IPAD-IC',    'iPad Air 5th Gen USB-C Charging IC Kit',    'Board/IC',          'Apple iPad Air 5th Gen',     'MacSource PH',      1400, 3200,  6, 2],
    ['BAT-MBA-M2',     'MacBook Air M2 A2681 Battery Pack',         'Battery',           'Apple MacBook Air M2',       'MacSource PH',      2800, 4800,  9, 2],
    ['SCR-MBA-M2',     'MacBook Air M2 13.6" Liquid Retina Panel',  'Screen',            'Apple MacBook Air M2',       'MacSource PH',      9200, 14800, 4, 2],
    ['KBD-MBA-M2',     'MacBook Air M2 Backlit Top-Case Keyboard',  'Keyboard/Trackpad', 'Apple MacBook Air M2',       'MacSource PH',      2400, 4200,  6, 2],
    ['KBD-TP-X1C',     'ThinkPad X1 Carbon Backlit Keyboard',       'Keyboard/Trackpad', 'Lenovo ThinkPad X1 Carbon',  'LapParts Manila',   1650, 2950,  7, 2],
    ['BAT-TP-X1C',     'ThinkPad X1 Carbon 57Wh Internal Battery',  'Battery',           'Lenovo ThinkPad X1 Carbon',  'LapParts Manila',   1850, 3300,  8, 2],
    ['SCR-LAP-15FHD',  '15.6" FHD IPS Slim Laptop LCD Panel',       'Screen',            'Windows Laptop 15.6"',       'LapParts Manila',   2750, 4850, 10, 3],
    ['FAN-ROG-G14',    'ASUS ROG Zephyrus G14 Dual Fan + PTM7950',  'Cooling/Fan',       'ASUS ROG Zephyrus G14',      'LapParts Manila',   1250, 2400,  7, 2],
    ['FAN-MBA-M1',     'MacBook Cooling Fan & Thermal Paste Kit',   'Cooling/Fan',       'Apple MacBook Pro / Air',    'MacSource PH',       750, 1500,  0, 2], // Intentional 0 stock alert
    ['SSD-NVME-1TB',   '1TB PCIe Gen4 NVMe M.2 SSD Upgrade',        'Storage/RAM',       'Windows Laptops / Desktops', 'TechDistro PH',     2900, 4500, 12, 3],
    ['RAM-DDR5-16G',   '16GB DDR5 SO-DIMM Memory Upgrade',          'Storage/RAM',       'Windows Laptops',            'TechDistro PH',     1950, 3200, 10, 3],
    ['HDMI-PS5-IC',    'PlayStation 5 HDMI 2.1 Port & Retimer IC',  'Board/IC',          'Sony PlayStation 5',         'ConsoleFix Distro', 1300, 3400,  5, 2],
    ['GLS-IP13-BACK',  'iPhone 13 Series Rear Glass Housing',       'Housing/Glass',     'Apple iPhone 13 Pro',        'MetroParts PH',      680, 1650, 14, 3],
    ['ACC-TEMP-GLS',   '9H Privacy Tempered Glass + Oleophobic',    'Accessory',         'Smartphones',                'MetroParts PH',       95,  350, 45, 10],
];

// Track supplies in memory: $supplies[branchId][sku] = row
$suppliesByBranch = [];
$supplyById = [];
if ($hasTable('supplies')) {
    $supIns = $pdo->prepare(
        'INSERT INTO supplies
            (branch_id, sku, name, category, compatible_device, supplier_name, cost_price, selling_price, stock_qty, reserved_qty, reorder_level, is_active, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, 1, ?)'
    );
    $movIns = $pdo->prepare(
        'INSERT INTO supply_movements
            (supply_id, branch_id, movement_type, qty_change, stock_before, stock_after, reference_type, reference_id, user_id, remarks, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $supInvIns = $pdo->prepare(
        'INSERT INTO supply_invoices (invoice_number, branch_id, supplier_name, supplier_reference, invoice_date, total_cost, received_by, notes, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $supInvItemIns = $pdo->prepare(
        'INSERT INTO supply_invoice_items (supply_invoice_id, supply_id, supply_request_id, description, qty, unit_cost, line_total, created_at)
         VALUES (?, ?, NULL, ?, ?, ?, ?, ?)'
    );

    foreach ($branches as $b) {
        $bid = $b[0];
        $suppliesByBranch[$bid] = [];
        // Regional slight cost variance (+2-4% outside Manila)
        $regionMult = $bid === 1 ? 1.0 : ($bid === 4 ? 1.01 : 1.03);
        foreach ($supplyTemplates as $tpl) {
            [$sku, $name, $cat, $compat, $supplier, $cost, $sell, $baseStock, $reorder] = $tpl;
            $branchCost = round($cost * $regionMult, 2);
            // Keep intentional 0 stock on FAN-MBA-M1 in MNL-01 and low stock on SCR-IP14P-OLED
            if ($sku === 'FAN-MBA-M1' && $bid === 1) {
                $initStock = 0;
            } elseif ($sku === 'SCR-IP14P-OLED' && in_array($bid, [1, 2], true)) {
                $initStock = 2;
            } else {
                $initStock = max(3, $baseStock + $rng->int(-2, 4));
            }
            $supIns->execute([$bid, $sku, $name, $cat, $compat, $supplier, $branchCost, $sell, $initStock, $reorder, $branchCreated]);
            $sid = (int) $pdo->lastInsertId();
            $rec = [
                'id' => $sid, 'branch_id' => $bid, 'sku' => $sku, 'name' => $name,
                'category' => $cat, 'compatible_device' => $compat, 'supplier_name' => $supplier,
                'cost_price' => $branchCost, 'selling_price' => (float) $sell,
                'stock_qty' => $initStock, 'reserved_qty' => 0, 'reorder_level' => $reorder,
            ];
            $suppliesByBranch[$bid][$sku] = $rec;
            $supplyById[$sid] = $rec;
        }
    }

    // Seed historical supplier stock-in invoices (supply_invoices + supply_invoice_items + IN_PURCHASE movements)
    $invSeq = 1;
    $suppliers = ['MetroParts PH', 'PowerCell Supply', 'KoreaTech Parts', 'MacSource PH', 'LapParts Manila', 'TechDistro PH'];
    for ($i = 0; $i < $scaleCfg['supply_invoices']; $i++) {
        $bid = $branches[$i % count($branches)][0];
        $supName = $suppliers[$i % count($suppliers)];
        $invTs = $nowTs - $rng->int(10, $opts['days']) * 86400;
        $invNo = sprintf('SUP-%s-%03d', date('Ymd', $invTs), $invSeq++);
        $refNo = 'DR-' . $rng->int(100000, 999999);
        $adminId = $rng->pick($adminIds);

        // Pick 2-4 supplies from this branch
        $branchPool = array_values($suppliesByBranch[$bid]);
        $picked = [];
        $itemCount = $rng->int(2, 4);
        $totalCost = 0.0;
        for ($j = 0; $j < $itemCount; $j++) {
            $s = $rng->pick($branchPool);
            if (isset($picked[$s['id']])) {
                continue;
            }
            $qty = $rng->int(2, 6);
            $line = round($qty * $s['cost_price'], 2);
            $picked[$s['id']] = [$s, $qty, $line];
            $totalCost += $line;
        }
        $totalCost = round($totalCost, 2);

        $supInvIns->execute([
            $invNo, $bid, $supName, $refNo, $fmtDate($invTs), $totalCost, $adminId,
            'Scheduled branch parts replenishment delivery.', $fmt($invTs),
        ]);
        $supInvId = (int) $pdo->lastInsertId();

        foreach ($picked as [$s, $qty, $line]) {
            $supInvItemIns->execute([$supInvId, $s['id'], $s['name'], $qty, $s['cost_price'], $line, $fmt($invTs)]);
            $before = max(0, $s['stock_qty'] - $qty);
            $movIns->execute([
                $s['id'], $bid, 'IN_PURCHASE', $qty, $before, $s['stock_qty'],
                'supply_invoice', $supInvId, $adminId, "Stock-in via {$invNo}", $fmt($invTs),
            ]);
        }
    }
}

// ---------------------------------------------------------------------------
// 6. CUSTOMERS (Realistic Filipino Names + Valid 09XXXXXXXXX Mobile Numbers)
// ---------------------------------------------------------------------------
$firstNames = [
    'Miguel', 'Sofia', 'Rafael', 'Camille', 'Gabriel', 'Hannah', 'Daniel', 'Patricia',
    'Kevin', 'Bianca', 'Joshua', 'Angela', 'Mark', 'Nicole', 'Christian', 'Bea',
    'Adrian', 'Clarisse', 'Paolo', 'Katrina', 'Nathan', 'Mikaela', 'Jerome', 'Tricia',
    'Andrei', 'Denise', 'Lorenzo', 'Isabelle', 'Francis', 'Samantha', 'Vincent', 'Alyssa',
    'Kenneth', 'Celine', 'Carlo', 'Therese', 'Aldrin', 'Jillian', 'Patrick', 'Rhea',
    'Bryan', 'Clarissa', 'Dominic', 'Kirsten', 'Nathaniel', 'shaira', 'Enzo', 'Lorraine',
];
$lastNames = [
    'Tan', 'Lim', 'Ong', 'Garcia', 'Villanueva', 'Aquino', 'Ramos', 'Cruz',
    'Navarro', 'Flores', 'Soriano', 'Mercado', 'Castaneda', 'Morales', 'Dizon', 'Mendoza',
    'Santos', 'Reyes', 'Bautista', 'Torres', 'Del Rosario', 'Velasco', 'Santiago', 'Pascual',
    'Alvarez', 'Castillo', 'De Leon', 'Fernandez', 'Gomez', 'Herrera', 'Jimenez', 'Lozano',
    'Manalo', 'Ocampo', 'Pineda', 'Quintero', 'Salazar', 'Tolentino', 'Valdez', 'Zamora',
];
$mobilePrefixes = ['0917', '0918', '0919', '0927', '0928', '0939', '0945', '0956', '0965', '0977', '0995'];
$emailDomains = ['gmail.com', 'yahoo.com', 'outlook.com', 'icloud.com'];

$custCols = array_flip($pdo->query('SHOW COLUMNS FROM customers')->fetchAll(PDO::FETCH_COLUMN));
$hasCustVerify = isset($custCols['email_verified_at']);

$customers = [];
$canonicalCustomers = [
    [1, 'Miguel Tan',         '09171234501', 'miguel.tan@gmail.com'],
    [2, 'Sofia Lim',          '09171234502', 'sofia.lim@gmail.com'],
    [3, 'Rafael Ong',         '09171234503', 'rafael.ong@gmail.com'],
    [4, 'Camille Garcia',     '09171234504', 'camille.garcia@gmail.com'],
    [5, 'Gabriel Villanueva', '09171234505', 'gabriel.villanueva@gmail.com'],
    [6, 'Hannah Aquino',      '09171234506', 'hannah.aquino@gmail.com'],
];

for ($cid = 1; $cid <= $scaleCfg['customers']; $cid++) {
    if ($cid <= count($canonicalCustomers)) {
        [, $name, $phone, $email] = $canonicalCustomers[$cid - 1];
    } else {
        $fn = ucfirst($rng->pick($firstNames));
        $ln = $rng->pick($lastNames);
        $name = "{$fn} {$ln}";
        $phone = $rng->pick($mobilePrefixes) . str_pad((string) $rng->int(1000000, 9999999), 7, '0', STR_PAD_LEFT);
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '.', $fn . '.' . $ln));
        $email = "{$slug}{$cid}@" . $rng->pick($emailDomains);
    }
    $createdTs = $nowTs - $rng->int(5, $opts['days'] + 15) * 86400;
    $verified = $rng->chance(75) ? $fmt($createdTs + 600) : null;

    if ($hasCustVerify) {
        $pdo->prepare(
            'INSERT INTO customers (id, full_name, contact_number, email, email_verified_at, phone_verified_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$cid, $name, $phone, $email, $verified, $verified, $fmt($createdTs)]);
    } else {
        $pdo->prepare(
            'INSERT INTO customers (id, full_name, contact_number, email, created_at)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$cid, $name, $phone, $email, $fmt($createdTs)]);
    }
    $customers[$cid] = [
        'id' => $cid, 'full_name' => $name, 'contact_number' => $phone,
        'email' => $email, 'pin' => substr($phone, -4),
    ];
}

// ---------------------------------------------------------------------------
// 7. DEVICE PROFILES (Mapped to Real Catalog + Compatible Supply SKUs + PH Prices)
// ---------------------------------------------------------------------------
$deviceProfiles = [
    // Smartphones (~60% weight)
    ['type' => 'Smartphone', 'brand' => 'Apple',   'model' => 'iPhone 13 Pro',     'weight' => 11, 'issue' => 'Cracked screen and ghost touch',               'sku' => 'SCR-IP13P-OLED', 'labor' => 900,  'tat_h' => [3, 18],  'acc' => 'Silicone case'],
    ['type' => 'Smartphone', 'brand' => 'Apple',   'model' => 'iPhone 14',         'weight' => 9,  'issue' => 'Battery drains rapidly and heats up',          'sku' => 'BAT-IP14-OEM',   'labor' => 650,  'tat_h' => [2, 10],  'acc' => 'MagSafe clear case'],
    ['type' => 'Smartphone', 'brand' => 'Apple',   'model' => 'iPhone 14 Pro Max', 'weight' => 7,  'issue' => 'Cracked OLED display with green line',         'sku' => 'SCR-IP14P-OLED', 'labor' => 1100, 'tat_h' => [4, 20],  'acc' => 'None'],
    ['type' => 'Smartphone', 'brand' => 'Apple',   'model' => 'iPhone 15 Pro',     'weight' => 7,  'issue' => 'Shattered front glass and FaceID check',       'sku' => 'SCR-IP15P-OLED', 'labor' => 1200, 'tat_h' => [4, 24],  'acc' => 'Original box'],
    ['type' => 'Smartphone', 'brand' => 'Samsung', 'model' => 'Galaxy S23 Ultra',  'weight' => 8,  'issue' => 'Broken AMOLED display and loose USB-C port',   'sku' => 'SCR-S23U-AMOL',  'labor' => 1000, 'tat_h' => [4, 22],  'acc' => 'S-Pen'],
    ['type' => 'Smartphone', 'brand' => 'Samsung', 'model' => 'Galaxy S24 Ultra',  'weight' => 5,  'issue' => 'Touchscreen unresponsive after drop',          'sku' => 'SCR-S24U-AMOL',  'labor' => 1100, 'tat_h' => [5, 24],  'acc' => 'S-Pen, rugged case'],
    ['type' => 'Smartphone', 'brand' => 'Samsung', 'model' => 'Galaxy A55 5G',     'weight' => 7,  'issue' => 'Cracked display and dim backlight',            'sku' => 'SCR-A55-AMOL',   'labor' => 600,  'tat_h' => [2, 12],  'acc' => 'TPU case'],
    ['type' => 'Smartphone', 'brand' => 'Xiaomi',  'model' => 'Redmi Note 13 Pro', 'weight' => 6,  'issue' => 'Screen shattered and charging intermittently', 'sku' => 'SCR-RN13P-AMOL', 'labor' => 550,  'tat_h' => [2, 12],  'acc' => '33W adapter'],
    ['type' => 'Smartphone', 'brand' => 'OPPO',    'model' => 'OPPO Reno 11',      'weight' => 5,  'issue' => 'Not charging / loose USB-C charging port',     'sku' => 'CHG-USBC-UNI',   'labor' => 500,  'tat_h' => [2, 10],  'acc' => 'Clear case'],
    // Laptops (~26% weight)
    ['type' => 'Laptop',     'brand' => 'Apple',   'model' => 'MacBook Air M2',    'weight' => 8,  'issue' => 'Battery drains in 1 hour and keyboard keys stick', 'sku' => 'BAT-MBA-M2', 'labor' => 1200, 'tat_h' => [18, 48], 'acc' => 'MagSafe cable, sleeve'],
    ['type' => 'Laptop',     'brand' => 'Lenovo',  'model' => 'ThinkPad X1 Carbon','weight' => 6,  'issue' => 'Several keyboard keys unresponsive',           'sku' => 'KBD-TP-X1C',     'labor' => 1000, 'tat_h' => [16, 48], 'acc' => '65W USB-C Charger'],
    ['type' => 'Laptop',     'brand' => 'ASUS',    'model' => 'ROG Zephyrus G14',  'weight' => 6,  'issue' => 'Overheating and random shutdowns under load',  'sku' => 'FAN-ROG-G14',    'labor' => 1100, 'tat_h' => [18, 56], 'acc' => '240W Power Brick'],
    ['type' => 'Laptop',     'brand' => 'Acer',    'model' => 'Nitro 5',           'weight' => 5,  'issue' => 'Flickering 15.6" LCD panel with vertical lines','sku' => 'SCR-LAP-15FHD', 'labor' => 950,  'tat_h' => [18, 48], 'acc' => '135W Charger, laptop bag'],
    ['type' => 'Laptop',     'brand' => 'Dell',    'model' => 'Inspiron 15',       'weight' => 4,  'issue' => 'Slow boot and failing storage drive',          'sku' => 'SSD-NVME-1TB',   'labor' => 850,  'tat_h' => [12, 36], 'acc' => 'Power adapter'],
    // Tablets & Consoles (~14% weight)
    ['type' => 'Tablet',     'brand' => 'Apple',   'model' => 'iPad Air 5th Gen',  'weight' => 6,  'issue' => 'Charging IC failure, zero power draw',         'sku' => 'CHG-IPAD-IC',    'labor' => 1400, 'tat_h' => [24, 72], 'acc' => 'Folio cover'],
    ['type' => 'Console',    'brand' => 'Sony',    'model' => 'PlayStation 5',     'weight' => 5,  'issue' => 'HDMI port bent / no display signal on TV',     'sku' => 'HDMI-PS5-IC',    'labor' => 1500, 'tat_h' => [24, 72], 'acc' => 'Power cord'],
];
$profileWeights = [];
foreach ($deviceProfiles as $idx => $p) {
    $profileWeights[(string) $idx] = $p['weight'];
}

// ---------------------------------------------------------------------------
// 8. BUILD TICKET PLAN ACROSS ALL 13 STATUSES + 90-DAY TIME SERIES
// ---------------------------------------------------------------------------
$totalTickets = $scaleCfg['tickets'];
$allStatuses = [
    'Received', 'Diagnosing', 'Awaiting Admin Validation', 'Awaiting Customer Approval',
    'In Repair', 'Waiting for Parts', 'Repaired - For Validation',
    'Unrepairable - Ready for Return', 'Denied - Ready for Return', 'Quote Expired',
    'Ready for Pickup', 'Out for Delivery', 'Released',
];

// Canonical flagship tickets (IDs 1-6) preserving README/test codes
$flagshipSpecs = [
    ['code' => 'A3F9C', 'cid' => 1, 'bid' => 1, 'tech' => 4, 'status' => 'Received',                   'prof' => 0,  'age_h' => 2],
    ['code' => 'B7E2D', 'cid' => 2, 'bid' => 1, 'tech' => 4, 'status' => 'Diagnosing',                 'prof' => 10, 'age_h' => 54], // Overdue >48h
    ['code' => 'C4D8A', 'cid' => 3, 'bid' => 1, 'tech' => 5, 'status' => 'Awaiting Admin Validation',  'prof' => 9,  'age_h' => 22],
    ['code' => 'D9A1F', 'cid' => 4, 'bid' => 1, 'tech' => 4, 'status' => 'Awaiting Customer Approval', 'prof' => 4,  'age_h' => 36],
    ['code' => 'E2B6C', 'cid' => 5, 'bid' => 1, 'tech' => 5, 'status' => 'In Repair',                  'prof' => 11, 'age_h' => 18],
    ['code' => 'F5C3E', 'cid' => 6, 'bid' => 2, 'tech' => 6, 'status' => 'Waiting for Parts',          'prof' => 14, 'age_h' => 84], // Overdue >72h
];

// Allocate remaining tickets across all 13 statuses (~56% Released for rich 90-day analytics)
$remainingCount = max(13, $totalTickets - count($flagshipSpecs));
$activeStatusWeights = [
    'Received'                        => 7,
    'Diagnosing'                      => 6,
    'Awaiting Admin Validation'       => 5,
    'Awaiting Customer Approval'      => 5,
    'In Repair'                       => 6,
    'Waiting for Parts'               => 4,
    'Repaired - For Validation'       => 5,
    'Ready for Pickup'                => 4,
    'Out for Delivery'                => 2,
    'Denied - Ready for Return'       => 3,
    'Unrepairable - Ready for Return' => 2,
    'Quote Expired'                   => 2,
];

$ticketSpecs = $flagshipSpecs;
$usedCodes = array_flip(array_column($flagshipSpecs, 'code'));

// Guarantee at least 1 ticket in every single status not yet covered by flagshipSpecs
$guaranteedStatuses = [
    'Repaired - For Validation', 'Repaired - For Validation',
    'Unrepairable - Ready for Return', 'Denied - Ready for Return',
    'Quote Expired', 'Ready for Pickup', 'Out for Delivery', 'Released',
];

$genCode = static function () use ($rng, &$usedCodes): string {
    do {
        $c = $rng->hex(5);
    } while (isset($usedCodes[$c]));
    $usedCodes[$c] = true;
    return $c;
};

for ($i = 0; $i < $remainingCount; $i++) {
    if ($i < count($guaranteedStatuses)) {
        $status = $guaranteedStatuses[$i];
        $bid = ($i % 2 === 0) ? 1 : $branches[$i % count($branches)][0];
    } else {
        // ~58% Released over 90-day window, ~42% distributed across active pipeline
        $status = $rng->chance(58) ? 'Released' : $rng->weightedPick($activeStatusWeights);
        $bid = (int) $rng->weightedPick(['1' => 38, '2' => 24, '3' => 18, '4' => 20]);
    }
    $cid = $rng->int(1, $scaleCfg['customers']);
    $tech = $rng->pick($branchTechs[$bid]);
    $prof = (int) $rng->weightedPick($profileWeights);

    if ($status === 'Released') {
        // Spread across 90-day window with slight upward growth toward recent weeks
        $daysAgo = (int) round(pow($rng->int(1, 1000) / 1000, 1.15) * ($opts['days'] - 1)) + 1;
        // Weekday/weekend realism: shift some Sunday tickets to Saturday/Monday
        $candidateTs = $nowTs - ($daysAgo * 86400);
        if ((int) date('N', $candidateTs) === 7 && $rng->chance(55)) {
            $daysAgo = max(1, $daysAgo - 1);
        }
        $ageH = ($daysAgo * 24) + $rng->int(1, 9);
    } else {
        // Active pipeline: recent (2h–120h) with ~20% stuck/overdue for aging badges
        $ageH = $rng->chance(20) ? $rng->int(52, 110) : $rng->int(2, 42);
    }

    $ticketSpecs[] = [
        'code' => $genCode(), 'cid' => $cid, 'bid' => $bid, 'tech' => $tech,
        'status' => $status, 'prof' => $prof, 'age_h' => $ageH,
    ];
}

// Prepared statements for ticket ecosystem
$tCols = array_flip($pdo->query('SHOW COLUMNS FROM tickets')->fetchAll(PDO::FETCH_COLUMN));
$hasQrToken = isset($tCols['qr_token']);

$ticketInsSql = $hasQrToken
    ? 'INSERT INTO tickets (
        ticket_code, portal_pin, branch_id, customer_id, cashier_id, technician_id, release_handler_id,
        device_type, brand, model, serial_imei, accessories, reported_issue, intake_type,
        courier_name, courier_tracking_no, arrival_condition_notes, status, qr_token, qr_rotated_at,
        repair_started_at, repair_completed_at, unrepairable_reason, diagnostic_fee,
        release_method, delivery_courier, delivery_tracking_no, release_verification_note, released_at, created_at, updated_at
       ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    : 'INSERT INTO tickets (
        ticket_code, portal_pin, branch_id, customer_id, cashier_id, technician_id, release_handler_id,
        device_type, brand, model, serial_imei, accessories, reported_issue, intake_type,
        courier_name, courier_tracking_no, arrival_condition_notes, status,
        repair_started_at, repair_completed_at, unrepairable_reason, diagnostic_fee,
        release_method, delivery_courier, delivery_tracking_no, release_verification_note, released_at, created_at, updated_at
       ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';

$ticketIns = $pdo->prepare($ticketInsSql);
$useEventTable = $hasTable('ticket_events');
$useOpLogs = $hasTable('operational_logs');

$eventStatusIns = $useEventTable
    ? $pdo->prepare("INSERT INTO ticket_events (ticket_id, kind, actor_user_id, actor_role, body, old_status, new_status, created_at) VALUES (?, 'status', ?, ?, ?, ?, ?, ?)")
    : $pdo->prepare('INSERT INTO ticket_status_history (ticket_id, old_status, new_status, changed_by_user_id, changed_by_role, remarks, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');

$eventMsgIns = $useEventTable
    ? $pdo->prepare("INSERT INTO ticket_events (ticket_id, kind, actor_user_id, actor_role, sender_name, body, created_at) VALUES (?, 'message', ?, ?, ?, ?, ?)")
    : $pdo->prepare('INSERT INTO messages (ticket_id, sender_type, sender_user_id, sender_name, message, created_at) VALUES (?,?,?,?,?,?)');

$eventNoteIns = $useEventTable
    ? $pdo->prepare("INSERT INTO ticket_events (ticket_id, kind, note_user_id, body, is_visible_to_customer, created_at) VALUES (?, 'note', ?, ?, ?, ?)")
    : $pdo->prepare('INSERT INTO progress_notes (ticket_id, user_id, note, is_visible_to_customer, created_at) VALUES (?,?,?,?,?)');

$logStatus = static function (int $tid, ?string $old, string $new, ?int $uid, string $role, ?string $remarks, string $ts) use ($useEventTable, $eventStatusIns): void {
    if ($useEventTable) {
        $eventStatusIns->execute([$tid, $uid, $role, $remarks, $old, $new, $ts]);
    } else {
        $eventStatusIns->execute([$tid, $old, $new, $uid, $role, $remarks, $ts]);
    }
};

$logMessage = static function (int $tid, string $senderType, ?int $uid, string $senderName, string $body, string $ts) use ($useEventTable, $eventMsgIns): void {
    if ($useEventTable) {
        $eventMsgIns->execute([$tid, $uid, $senderType, $senderName, $body, $ts]);
    } else {
        $eventMsgIns->execute([$tid, $senderType, $uid, $senderName, $body, $ts]);
    }
};

$logNote = static function (int $tid, int $uid, string $body, int $visible, string $ts) use ($useEventTable, $eventNoteIns): void {
    $eventNoteIns->execute([$tid, $uid, $body, $visible, $ts]);
};

$quoteIns = $pdo->prepare(
    'INSERT INTO quotes (ticket_id, technician_id, version, status, admin_id, admin_remarks, subtotal, approved_total, diagnostic_fee, expires_at, reminder_sent_at, customer_responded_at, created_at, updated_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$qItemCols = array_flip($pdo->query('SHOW COLUMNS FROM quote_items')->fetchAll(PDO::FETCH_COLUMN));
$hasQiSupply = isset($qItemCols['supply_id']);
$qItemIns = $pdo->prepare(
    $hasQiSupply
        ? 'INSERT INTO quote_items (quote_id, supply_id, item_type, description, qty, unit_price, line_total, is_optional, customer_accepted, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)'
        : 'INSERT INTO quote_items (quote_id, item_type, description, qty, unit_price, line_total, is_optional, customer_accepted, created_at) VALUES (?,?,?,?,?,?,?,?,?)'
);
$recIns = $pdo->prepare(
    'INSERT INTO receipts (ticket_id, quote_id, technician_id, notes, total_amount, has_mismatch, validated_by_user_id, validated_at, created_at, updated_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$rItemCols = array_flip($pdo->query('SHOW COLUMNS FROM receipt_items')->fetchAll(PDO::FETCH_COLUMN));
$hasRiSupply = isset($rItemCols['supply_id']);
$rItemIns = $pdo->prepare(
    $hasRiSupply
        ? 'INSERT INTO receipt_items (receipt_id, supply_id, item_type, description, qty, unit_price, line_total, created_at) VALUES (?,?,?,?,?,?,?,?)'
        : 'INSERT INTO receipt_items (receipt_id, item_type, description, qty, unit_price, line_total, created_at) VALUES (?,?,?,?,?,?,?)'
);
$invIns = $pdo->prepare(
    'INSERT INTO invoices (invoice_number, ticket_id, branch_id, cashier_id, subtotal, diagnostic_fee, total_amount, amount_paid, payment_status, created_at, updated_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$payIns = $pdo->prepare(
    'INSERT INTO payments (invoice_id, ticket_id, recorded_by_user_id, payment_method, amount, reference_no, paid_at, created_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);

$opLogIns = $useOpLogs
    ? $pdo->prepare('INSERT INTO operational_logs (channel, ticket_id, actor_user_id, event_type, status, details, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
    : null;
$legacyNotifIns = (!$useOpLogs && $hasTable('notifications_log'))
    ? $pdo->prepare('INSERT INTO notifications_log (ticket_id, recipient_email, subject, event_type, status, error_message, created_at) VALUES (?,?,?,?,?,NULL,?)')
    : null;
$legacySmsIns = (!$useOpLogs && $hasTable('sms_logs'))
    ? $pdo->prepare('INSERT INTO sms_logs (ticket_id, recipient_number, message, event_type, provider, status, created_at) VALUES (?,?,?,?,?,?,?)')
    : null;
$legacyQrIns = (!$useOpLogs && $hasTable('qr_scan_logs'))
    ? $pdo->prepare('INSERT INTO qr_scan_logs (ticket_id, actor_user_id, actor_type, ip_address, action, result, created_at) VALUES (?,?,?,?,?,?,?)')
    : null;

$logEmail = static function (int $tid, string $email, string $subject, string $eventType, string $status, string $ts) use ($useOpLogs, $opLogIns, $legacyNotifIns): void {
    if ($useOpLogs && $opLogIns) {
        $opLogIns->execute(['email', $tid, null, $eventType, $status, json_encode(['recipient_email' => $email, 'subject' => $subject, 'error_message' => null]), $ts]);
    } elseif ($legacyNotifIns) {
        $legacyNotifIns->execute([$tid, $email, $subject, $eventType, $status, $ts]);
    }
};

$logSms = static function (int $tid, string $phone, string $msg, string $eventType, string $provider, string $status, string $ts) use ($useOpLogs, $opLogIns, $legacySmsIns): void {
    if ($useOpLogs && $opLogIns) {
        $opLogIns->execute(['sms', $tid, null, $eventType, $status, json_encode(['recipient_number' => $phone, 'message' => $msg, 'provider' => $provider]), $ts]);
    } elseif ($legacySmsIns) {
        $legacySmsIns->execute([$tid, $phone, $msg, $eventType, $provider, $status, $ts]);
    }
};

$logQr = static function (int $tid, ?int $uid, string $actorType, string $ip, string $action, string $result, string $ts) use ($useOpLogs, $opLogIns, $legacyQrIns): void {
    if ($useOpLogs && $opLogIns) {
        $opLogIns->execute(['qr', $tid, $uid, $action, $result, json_encode(['actor_type' => $actorType, 'ip_address' => $ip]), $ts]);
    } elseif ($legacyQrIns) {
        $legacyQrIns->execute([$tid, $uid, $actorType, $ip, $action, $result, $ts]);
    }
};

$auditIns = $pdo->prepare(
    'INSERT INTO audit_logs (user_id, actor_role, actor_name, action, entity_type, entity_id, ticket_id, details, ip_address, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)'
);
$tpaIns = $hasTable('ticket_part_allocations') ? $pdo->prepare(
    'INSERT INTO ticket_part_allocations (ticket_id, supply_id, qty_reserved, qty_consumed, status, updated_at) VALUES (?,?,?,?,?,?)'
) : null;
$movTicketIns = $hasTable('supply_movements') ? $pdo->prepare(
    'INSERT INTO supply_movements (supply_id, branch_id, movement_type, qty_change, stock_before, stock_after, reference_type, reference_id, user_id, remarks, created_at)
     VALUES (?,?,?,?,?,?,?,?,?,?,?)'
) : null;

$couriers = ['LBC Express', 'J&T Express', 'GrabExpress', 'Lalamove'];
$payMethodWeights = ['Cash' => 38, 'GCash' => 32, 'Maya' => 12, 'Bank Transfer' => 10, 'Card' => 8];
$invoiceSeq = 1;
$repairedForValIdx = 0;
$waitingPartsTickets = [];

$pdo->beginTransaction();
try {
    foreach ($ticketSpecs as $spec) {
        $bid = $spec['bid'];
        $cid = $spec['cid'];
        $cust = $customers[$cid];
        $cashierId = $rng->pick($branchCashiers[$bid]);
        $techId = $spec['tech'];
        $adminId = $rng->pick($adminIds);
        $prof = $deviceProfiles[$spec['prof']];
        $status = $spec['status'];

        $createdTs = $nowTs - ($spec['age_h'] * 3600);
        $intakeType = $rng->chance(18) ? 'Mail-in' : 'Walk-in';
        $courierName = $intakeType === 'Mail-in' ? $rng->pick($couriers) : null;
        $courierTrack = $intakeType === 'Mail-in' ? strtoupper(substr($courierName, 0, 3)) . '-' . $rng->int(1000000, 9999999) : null;
        $arrivalNotes = $intakeType === 'Mail-in' ? 'Parcel intact on arrival; bubble-wrapped unit inspected on camera.' : null;
        $serial = strtoupper($rng->hex(4)) . $rng->int(10000000, 99999999);
        $qrToken = bin2hex(pack('N4', $rng->int(1, 2147483647), $rng->int(1, 2147483647), $rng->int(1, 2147483647), $rng->int(1, 2147483647)));

        // Determine timeline timestamps & fields per status
        $hasQuote = !in_array($status, ['Received', 'Diagnosing'], true);
        $repairStartedTs = null;
        $repairCompletedTs = null;
        $releasedTs = null;
        $unrepairableReason = null;
        $diagFee = in_array($status, ['Denied - Ready for Return', 'Quote Expired', 'Unrepairable - Ready for Return'], true)
            ? ($rng->chance(75) ? 300.00 : 0.00)
            : ($hasQuote ? 300.00 : 0.00);
        $releaseMethod = null;
        $deliveryCourier = null;
        $deliveryTrack = null;
        $releaseNote = null;
        $releaseHandlerId = null;

        $tCursor = $createdTs;
        $stepTs = ['Received' => $tCursor];

        $advance = static function (int $minH, int $maxH) use (&$tCursor, $rng, $nowTs): int {
            $tCursor = min($nowTs - 60, $tCursor + $rng->int($minH * 3600, $maxH * 3600));
            return $tCursor;
        };

        if ($status !== 'Received') {
            $stepTs['Diagnosing'] = $advance(1, 3);
        }
        if ($hasQuote) {
            $stepTs['Awaiting Admin Validation'] = $advance(1, 4);
        }
        if (in_array($status, ['Awaiting Customer Approval', 'In Repair', 'Waiting for Parts', 'Repaired - For Validation', 'Unrepairable - Ready for Return', 'Denied - Ready for Return', 'Quote Expired', 'Ready for Pickup', 'Out for Delivery', 'Released'], true)) {
            $stepTs['Awaiting Customer Approval'] = $advance(1, 3);
        }
        if ($status === 'Denied - Ready for Return') {
            $stepTs['Denied - Ready for Return'] = $advance(2, 12);
        } elseif ($status === 'Quote Expired') {
            $stepTs['Quote Expired'] = $advance(48, 96);
        }
        if (in_array($status, ['In Repair', 'Waiting for Parts', 'Repaired - For Validation', 'Unrepairable - Ready for Return', 'Ready for Pickup', 'Out for Delivery', 'Released'], true)) {
            $repairStartedTs = $advance(1, 6);
            $stepTs['In Repair'] = $repairStartedTs;
        }
        if ($status === 'Waiting for Parts') {
            $stepTs['Waiting for Parts'] = $advance(1, 4);
        }
        if ($status === 'Unrepairable - Ready for Return') {
            $unrepairableReason = 'Severe motherboard short-circuit and corroded power rails beyond economical repair.';
            $stepTs['Unrepairable - Ready for Return'] = $advance(3, 12);
        }
        if (in_array($status, ['Repaired - For Validation', 'Ready for Pickup', 'Out for Delivery', 'Released'], true)) {
            $tatMin = $prof['tat_h'][0];
            $tatMax = $prof['tat_h'][1];
            $repairCompletedTs = $advance($tatMin, $tatMax);
            $stepTs['Repaired - For Validation'] = $repairCompletedTs;
        }
        if (in_array($status, ['Ready for Pickup', 'Out for Delivery', 'Released'], true)) {
            $releaseHandlerId = $rng->chance(85) ? $cashierId : $adminId;
            if ($status === 'Out for Delivery' || ($status === 'Released' && $rng->chance(25))) {
                $releaseMethod = 'Delivery';
                $deliveryCourier = $rng->pick($couriers);
                $deliveryTrack = strtoupper(substr($deliveryCourier, 0, 3)) . '-' . $rng->int(2000000, 9999999);
                $stepTs['Out for Delivery'] = $advance(1, 4);
            } else {
                $releaseMethod = 'Pickup';
                $stepTs['Ready for Pickup'] = $advance(1, 4);
            }
        }
        if ($status === 'Released') {
            $releasedTs = $advance(1, 18);
            $stepTs['Released'] = $releasedTs;
            $releaseNote = $rng->chance(80)
                ? 'Verified Ticket Code + Portal PIN'
                : 'Verified via Government ID Note: Valid PhilID presented';
        }

        $updatedTs = end($stepTs) ?: $createdTs;
        // For stuck/overdue demo tickets, keep updated_at at created_at + 2h so aging badge triggers
        if (in_array($spec['code'], ['B7E2D', 'F5C3E'], true)) {
            $updatedTs = $createdTs + 7200;
        }

        $tParams = [
            $spec['code'], $cust['pin'], $bid, $cid, $cashierId, $techId, $releaseHandlerId,
            $prof['type'], $prof['brand'], $prof['model'], $serial, $prof['acc'], $prof['issue'], $intakeType,
            $courierName, $courierTrack, $arrivalNotes, $status,
        ];
        if ($hasQrToken) {
            $tParams[] = $qrToken;
            $tParams[] = $fmt($createdTs);
        }
        array_push(
            $tParams,
            $repairStartedTs ? $fmt($repairStartedTs) : null,
            $repairCompletedTs ? $fmt($repairCompletedTs) : null,
            $unrepairableReason,
            $diagFee,
            $releaseMethod,
            $deliveryCourier,
            $deliveryTrack,
            $releaseNote,
            $releasedTs ? $fmt($releasedTs) : null,
            $fmt($createdTs),
            $fmt($updatedTs)
        );
        $ticketIns->execute($tParams);
        $ticketId = (int) $pdo->lastInsertId();

        if ($status === 'Waiting for Parts') {
            $waitingPartsTickets[] = ['id' => $ticketId, 'bid' => $bid, 'tech' => $techId, 'prof' => $prof, 'code' => $spec['code']];
        }

        // Write full chronological ticket_status_history
        $prevStatus = null;
        foreach ($stepTs as $stName => $stTime) {
            $actorId = match ($stName) {
                'Received', 'Ready for Pickup', 'Out for Delivery', 'Released' => $cashierId,
                'Awaiting Customer Approval' => $adminId,
                'Denied - Ready for Return', 'Quote Expired' => null,
                default => $techId,
            };
            $actorRole = $actorId === null ? ($stName === 'Quote Expired' ? 'system' : 'customer') : $staffById[$actorId]['role'];
            $remark = match ($stName) {
                'Received' => "Device checked in ({$intakeType}) and assigned to {$staffById[$techId]['full_name']}.",
                'Diagnosing' => 'Technician started hardware & board-level diagnostic checks.',
                'Awaiting Admin Validation' => 'Diagnostic quote submitted for Admin pricing validation.',
                'Awaiting Customer Approval' => 'Quote validated by Admin and dispatched to customer portal.',
                'In Repair' => 'Customer approved quote; technician started repair work.',
                'Waiting for Parts' => 'Paused pending restock / special-order part delivery.',
                'Repaired - For Validation' => 'Repair completed & QC passed; final receipt submitted.',
                'Unrepairable - Ready for Return' => $unrepairableReason,
                'Denied - Ready for Return' => 'Customer declined repair quote via tracking portal.',
                'Quote Expired' => 'No customer response within 7 days; quote auto-expired.',
                'Ready for Pickup' => 'Ready for customer collection at branch cash desk.',
                'Out for Delivery' => "Dispatched via {$deliveryCourier} (Tracking: {$deliveryTrack}).",
                'Released' => $releaseNote,
                default => 'Status updated.',
            };
            $logStatus($ticketId, $prevStatus, $stName, $actorId, $actorRole, $remark, $fmt($stTime));
            $prevStatus = $stName;
        }

        // Intake notifications + QR scan logs
        $logEmail($ticketId, $cust['email'], "RepairTrack Intake Slip - Ticket {$spec['code']}", 'ticket_intake', 'sent', $fmt($createdTs + 30));
        $logSms($ticketId, $cust['contact_number'], "RepairTrack: Ticket {$spec['code']} (PIN {$cust['pin']}) received for {$prof['brand']} {$prof['model']}.", 'ticket_intake', 'mock', 'logged', $fmt($createdTs + 35));
        $auditIns->execute([$cashierId, 'cashier', $staffById[$cashierId]['full_name'], 'TICKET_CREATED', 'ticket', $ticketId, $ticketId, "Created ticket {$spec['code']} ({$prof['brand']} {$prof['model']})", '127.0.0.1', $fmt($createdTs)]);
        $logQr($ticketId, $cashierId, 'staff', '127.0.0.1', 'generate', 'ok', $fmt($createdTs + 10));
        if ($rng->chance(65)) {
            $logQr($ticketId, null, 'customer', '127.0.0.1', 'public_redirect', 'ok', $fmt(min($nowTs, $createdTs + 3600)));
        }

        // -------------------------------------------------------------------
        // QUOTES & QUOTE ITEMS (with multi-version v1->v2 + optional upgrades)
        // -------------------------------------------------------------------
        $approvedQuoteId = null;
        $approvedTotal = 0.0;
        $usedSupply = $suppliesByBranch[$bid][$prof['sku']] ?? null;
        $upgradeSupply = $suppliesByBranch[$bid]['ACC-TEMP-GLS'] ?? null;
        $partPrice = $usedSupply ? (float) $usedSupply['selling_price'] : 3500.00;
        $partDesc = $usedSupply ? $usedSupply['name'] : "{$prof['brand']} {$prof['model']} Replacement Component";
        $laborPrice = (float) $prof['labor'];

        if ($hasQuote) {
            $qCreateTs = $stepTs['Awaiting Admin Validation'] ?? ($createdTs + 7200);
            $hasRevision = $status !== 'Awaiting Admin Validation' && $rng->chance(18);

            if ($hasRevision) {
                // Version 1 returned by Admin for revision
                $v1Sub = round($partPrice + $laborPrice + 800, 2);
                $quoteIns->execute([
                    $ticketId, $techId, 1, 'Returned for Revision', $adminId,
                    'Please align labor fee with standard branch rate card and confirm part SKU.',
                    $v1Sub, 0.00, 300.00, null, null, null, $fmt($qCreateTs - 3600), $fmt($qCreateTs - 1800),
                ]);
                $v1Id = (int) $pdo->lastInsertId();
                if ($hasQiSupply) {
                    $qItemIns->execute([$v1Id, $usedSupply['id'] ?? null, 'Part', $partDesc, 1, $partPrice, $partPrice, 0, 1, $fmt($qCreateTs - 3600)]);
                    $qItemIns->execute([$v1Id, null, 'Labor', 'Diagnostic & Component Installation Labor', 1, $laborPrice + 800, $laborPrice + 800, 0, 1, $fmt($qCreateTs - 3600)]);
                } else {
                    $qItemIns->execute([$v1Id, 'Part', $partDesc, 1, $partPrice, $partPrice, 0, 1, $fmt($qCreateTs - 3600)]);
                    $qItemIns->execute([$v1Id, 'Labor', 'Diagnostic & Component Installation Labor', 1, $laborPrice + 800, $laborPrice + 800, 0, 1, $fmt($qCreateTs - 3600)]);
                }
            }

            $qVersion = $hasRevision ? 2 : 1;
            $qStatus = match ($status) {
                'Awaiting Admin Validation' => 'Pending Admin Validation',
                'Awaiting Customer Approval' => 'Awaiting Customer Approval',
                'Denied - Ready for Return' => 'Denied by Customer',
                'Quote Expired' => 'Expired',
                default => 'Approved by Customer',
            };

            $hasUpgrade = $rng->chance(35);
            $upgradePrice = $prof['type'] === 'Laptop' ? 2400.00 : 350.00;
            $upgradeDesc = $prof['type'] === 'Laptop' ? 'Optional: Thermal Repaste + Internal Dust Deep-Clean' : 'Optional: 9H Privacy Tempered Glass Installation';
            $upgradeAccepted = ($qStatus === 'Approved by Customer') ? ($rng->chance(55) ? 1 : 0) : 1;

            $qSubtotal = round($partPrice + $laborPrice + ($hasUpgrade ? $upgradePrice : 0), 2);
            $approvedTotal = ($qStatus === 'Approved by Customer')
                ? round($partPrice + $laborPrice + ($hasUpgrade && $upgradeAccepted ? $upgradePrice : 0), 2)
                : 0.00;
            $expiresAt = in_array($qStatus, ['Awaiting Customer Approval', 'Expired'], true)
                ? $fmt($qStatus === 'Expired' ? ($nowTs - 86400) : ($nowTs + 5 * 86400))
                : $fmt($qCreateTs + 7 * 86400);
            $custRespAt = in_array($qStatus, ['Approved by Customer', 'Denied by Customer'], true)
                ? $fmt(($stepTs['In Repair'] ?? $stepTs['Denied - Ready for Return'] ?? $qCreateTs) - 1800)
                : null;

            $quoteIns->execute([
                $ticketId, $techId, $qVersion, $qStatus,
                $qStatus === 'Pending Admin Validation' ? null : $adminId,
                $qStatus === 'Pending Admin Validation' ? null : 'Pricing verified against branch catalog.',
                $qSubtotal, $approvedTotal, 300.00, $expiresAt,
                $qStatus === 'Expired' ? $fmt($nowTs - 3 * 86400) : null,
                $custRespAt, $fmt($qCreateTs), $fmt($updatedTs),
            ]);
            $approvedQuoteId = (int) $pdo->lastInsertId();

            if ($hasQiSupply) {
                $qItemIns->execute([$approvedQuoteId, $usedSupply['id'] ?? null, 'Part', $partDesc, 1, $partPrice, $partPrice, 0, 1, $fmt($qCreateTs)]);
                $qItemIns->execute([$approvedQuoteId, null, 'Labor', 'Bench Repair & Post-Repair QA Labor', 1, $laborPrice, $laborPrice, 0, 1, $fmt($qCreateTs)]);
                if ($hasUpgrade) {
                    $qItemIns->execute([$approvedQuoteId, ($prof['type'] !== 'Laptop' ? ($upgradeSupply['id'] ?? null) : null), 'Upgrade', $upgradeDesc, 1, $upgradePrice, $upgradePrice, 1, $upgradeAccepted, $fmt($qCreateTs)]);
                }
            } else {
                $qItemIns->execute([$approvedQuoteId, 'Part', $partDesc, 1, $partPrice, $partPrice, 0, 1, $fmt($qCreateTs)]);
                $qItemIns->execute([$approvedQuoteId, 'Labor', 'Bench Repair & Post-Repair QA Labor', 1, $laborPrice, $laborPrice, 0, 1, $fmt($qCreateTs)]);
                if ($hasUpgrade) {
                    $qItemIns->execute([$approvedQuoteId, 'Upgrade', $upgradeDesc, 1, $upgradePrice, $upgradePrice, 1, $upgradeAccepted, $fmt($qCreateTs)]);
                }
            }

            // Inventory reservation / consumption ledger sync (guaranteed stock_qty >= reserved_qty >= 0)
            if ($usedSupply && $tpaIns && $movTicketIns) {
                $sid = $usedSupply['id'];
                if (in_array($status, ['In Repair', 'Waiting for Parts'], true)) {
                    $avail = $supplyById[$sid]['stock_qty'] - $supplyById[$sid]['reserved_qty'];
                    if ($avail >= 1) {
                        $supplyById[$sid]['reserved_qty']++;
                        $tpaIns->execute([$ticketId, $sid, 1, 0, 'Reserved', $fmt($repairStartedTs ?? $updatedTs)]);
                        $movTicketIns->execute([$sid, $bid, 'RESERVE', -1, $supplyById[$sid]['stock_qty'], $supplyById[$sid]['stock_qty'], 'ticket', $ticketId, $techId, "Reserved 1 unit for {$spec['code']}", $fmt($repairStartedTs ?? $updatedTs)]);
                    }
                } elseif (in_array($status, ['Repaired - For Validation', 'Ready for Pickup', 'Out for Delivery', 'Released'], true)) {
                    $tpaIns->execute([$ticketId, $sid, 0, 1, 'Consumed', $fmt($repairCompletedTs ?? $updatedTs)]);
                    $stk = $supplyById[$sid]['stock_qty'];
                    $movTicketIns->execute([$sid, $bid, 'OUT_REPAIR', -1, $stk + 1, $stk, 'ticket', $ticketId, $techId, "Consumed 1 unit on {$spec['code']}", $fmt($repairCompletedTs ?? $updatedTs)]);
                }
            }
        }

        // -------------------------------------------------------------------
        // PROGRESS NOTES & CUSTOMER <-> TECHNICIAN CHAT
        // -------------------------------------------------------------------
        if (in_array($status, ['In Repair', 'Waiting for Parts', 'Repaired - For Validation', 'Ready for Pickup', 'Out for Delivery', 'Released'], true)) {
            $noteTs = ($repairStartedTs ?? $createdTs) + 3600;
            $logNote($ticketId, $techId, "Disassembled {$prof['brand']} {$prof['model']} and verified component alignment.", 1, $fmt(min($nowTs, $noteTs)));
            if ($status === 'Waiting for Parts') {
                $logNote($ticketId, $techId, 'Replacement part requested from supplier; will resume assembly upon arrival.', 1, $fmt(min($nowTs, $noteTs + 7200)));
            } elseif ($repairCompletedTs) {
                $logNote($ticketId, $techId, 'Passed 30-minute burn-in, charging, audio, and display calibration checks.', 1, $fmt($repairCompletedTs));
            }
        }

        if ($rng->chance(55) || in_array($spec['code'], ['D9A1F', 'E2B6C'], true)) {
            $mTs = min($nowTs - 120, $createdTs + 5400);
            $logMessage($ticketId, 'customer', null, $cust['full_name'], "Hi! Just checking the status of my {$prof['model']}. Will my files remain intact?", $fmt($mTs));
            $logMessage($ticketId, 'technician', $techId, $staffById[$techId]['full_name'], "Hello {$cust['full_name']}! Yes, this is a hardware-level service so your data will not be wiped. We'll post updates here as we progress.", $fmt(min($nowTs - 60, $mTs + 900)));
        }

        // -------------------------------------------------------------------
        // FINAL RECEIPTS + INVOICES + PAYMENTS
        // -------------------------------------------------------------------
        if (in_array($status, ['Repaired - For Validation', 'Ready for Pickup', 'Out for Delivery', 'Released'], true)) {
            $isRepairedPending = ($status === 'Repaired - For Validation');
            $repairedForValIdx += $isRepairedPending ? 1 : 0;

            // Keep 2 Repaired - For Validation tickets unvalidated + mismatch to demo Cashier validation UI
            $hasMismatch = ($isRepairedPending && $repairedForValIdx <= 2) ? 1 : 0;
            $isValidated = !($isRepairedPending && $repairedForValIdx <= 2);
            $recTotal = $hasMismatch ? round($approvedTotal + 250.00, 2) : $approvedTotal;
            $recTs = $repairCompletedTs ?? $updatedTs;

            $recIns->execute([
                $ticketId, $approvedQuoteId, $techId,
                $hasMismatch ? 'Added thermal shield tape during reassembly (+₱250 variance for Cashier review).' : 'Completed as quoted; all QC checks passed.',
                $recTotal, $hasMismatch,
                $isValidated ? $cashierId : null,
                $isValidated ? $fmt(min($nowTs, $recTs + 1800)) : null,
                $fmt($recTs), $fmt($recTs),
            ]);
            $receiptId = (int) $pdo->lastInsertId();

            if ($hasRiSupply) {
                $rItemIns->execute([$receiptId, $usedSupply['id'] ?? null, 'Part', $partDesc, 1, $partPrice, $partPrice, $fmt($recTs)]);
                $rItemIns->execute([$receiptId, null, 'Labor', 'Bench Repair & Post-Repair QA Labor', 1, $laborPrice, $laborPrice, $fmt($recTs)]);
                if ($hasMismatch) {
                    $rItemIns->execute([$receiptId, null, 'Service', 'Thermal Adhesive & Gasket Seal', 1, 250.00, 250.00, $fmt($recTs)]);
                }
            } else {
                $rItemIns->execute([$receiptId, 'Part', $partDesc, 1, $partPrice, $partPrice, $fmt($recTs)]);
                $rItemIns->execute([$receiptId, 'Labor', 'Bench Repair & Post-Repair QA Labor', 1, $laborPrice, $laborPrice, $fmt($recTs)]);
                if ($hasMismatch) {
                    $rItemIns->execute([$receiptId, 'Service', 'Thermal Adhesive & Gasket Seal', 1, 250.00, 250.00, $fmt($recTs)]);
                }
            }

            // Create Paid invoice for Ready for Pickup / Out for Delivery / Released (and Partial on 1 validated Repaired ticket)
            if (!$isRepairedPending) {
                $payTs = $releasedTs ? ($releasedTs - 1200) : min($nowTs, $recTs + 2400);
                $invNo = sprintf('INV-%s-%04d', date('Ymd', $payTs), $invoiceSeq++);
                $method = $rng->weightedPick($payMethodWeights);
                $ref = $method === 'Cash' ? null : strtoupper(substr($method, 0, 3)) . '-' . $rng->int(10000000, 99999999);

                $invIns->execute([$invNo, $ticketId, $bid, $cashierId, $recTotal, 0.00, $recTotal, $recTotal, 'Paid', $fmt($payTs), $fmt($payTs)]);
                $invId = (int) $pdo->lastInsertId();
                $payIns->execute([$invId, $ticketId, $cashierId, $method, $recTotal, $ref, $fmt($payTs), $fmt($payTs)]);

                if ($status === 'Released') {
                    $logEmail($ticketId, $cust['email'], "E-Receipt {$invNo} - Ticket {$spec['code']} Released", 'ticket_released', 'sent', $fmt($releasedTs));
                }
            } elseif ($repairedForValIdx === 3) {
                // 1 Partial payment example on validated Repaired ticket
                $payTs = min($nowTs, $recTs + 2400);
                $invNo = sprintf('INV-%s-%04d', date('Ymd', $payTs), $invoiceSeq++);
                $partialAmt = round($recTotal * 0.5, 2);
                $invIns->execute([$invNo, $ticketId, $bid, $cashierId, $recTotal, 0.00, $recTotal, $partialAmt, 'Partial', $fmt($payTs), $fmt($payTs)]);
                $invId = (int) $pdo->lastInsertId();
                $payIns->execute([$invId, $ticketId, $cashierId, 'GCash', $partialAmt, 'GCA-' . $rng->int(10000000, 99999999), $fmt($payTs), $fmt($payTs)]);
            }
        } elseif (in_array($status, ['Denied - Ready for Return', 'Quote Expired', 'Unrepairable - Ready for Return'], true) && $diagFee > 0 && $rng->chance(40)) {
            // Some returnable tickets already paid diagnostic fee; others intentionally remain unpaid to exercise diagnostic-fee guard
            $payTs = min($nowTs, $updatedTs + 600);
            $invNo = sprintf('INV-%s-%04d', date('Ymd', $payTs), $invoiceSeq++);
            $invIns->execute([$invNo, $ticketId, $bid, $cashierId, 0.00, $diagFee, $diagFee, $diagFee, 'Paid', $fmt($payTs), $fmt($payTs)]);
            $invId = (int) $pdo->lastInsertId();
            $payIns->execute([$invId, $ticketId, $cashierId, 'Cash', $diagFee, null, $fmt($payTs), $fmt($payTs)]);
        }
    }

    // Update supplies.reserved_qty to match exact ticket_part_allocations
    if ($hasTable('supplies')) {
        $updRes = $pdo->prepare('UPDATE supplies SET reserved_qty = ? WHERE id = ?');
        foreach ($supplyById as $sid => $s) {
            if ($s['reserved_qty'] > 0) {
                $updRes->execute([$s['reserved_qty'], $sid]);
            }
        }
    }

    // -----------------------------------------------------------------------
    // 9. SUPPLY REQUESTS (Pending, Approved, Ordered, Received, Rejected)
    // -----------------------------------------------------------------------
    if ($hasTable('supply_requests')) {
        $reqIns = $pdo->prepare(
            'INSERT INTO supply_requests
                (branch_id, ticket_id, supply_id, requested_by, part_name, category, compatible_device, qty, estimated_unit_cost, supplier_hint, urgency, notes, status, admin_id, admin_remarks, po_reference, created_at, updated_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $reqTemplates = [
            ['MacBook Pro 14 M3 Liquid Retina XDR Screen', 'Screen',            'Apple MacBook Pro 14" M3',  1, 16500, 'MacSource PH',    'Urgent', 'Pending',  null, null],
            ['MacBook Cooling Fan & Thermal Paste Kit',    'Cooling/Fan',       'Apple MacBook Pro / Air',   4,   750, 'MacSource PH',    'Normal', 'Approved', 'Approved for batch restock.', 'PO-2026-0142'],
            ['iPhone 14 Pro Max Soft-OLED Assembly',       'Screen',            'Apple iPhone 14 Pro Max',   5,  5900, 'MetroParts PH',   'Urgent', 'Ordered',  'Ordered via MetroParts express.', 'PO-2026-0148'],
            ['Nintendo Switch OLED Joy-Con Rail Kit',      'Board/IC',          'Nintendo Switch OLED',      2,   850, 'ConsoleFix Distro','Normal','Pending',  null, null],
            ['Galaxy Z Flip 4 Hinge Flex Ribbon',          'Board/IC',          'Samsung Galaxy Z Flip 4',   2,  1600, 'KoreaTech Parts', 'Urgent', 'Ordered',  'ETA 3 business days.', 'PO-2026-0151'],
            ['ThinkPad X1 Carbon USB-C Daughterboard',     'Charging Port',     'Lenovo ThinkPad X1 Carbon', 3,  1100, 'LapParts Manila', 'Normal', 'Received', 'Stocked in branch inventory.', 'PO-2026-0129'],
            ['Generic Unbranded OLED Panel (Test)',        'Screen',            'Apple iPhone 15 Pro',       2,  3100, 'Unknown Vendor',  'Normal', 'Rejected', 'Rejected: use OEM/Soft-OLED approved vendor only.', null],
        ];
        for ($r = 0; $r < $scaleCfg['supply_requests']; $r++) {
            $tpl = $reqTemplates[$r % count($reqTemplates)];
            $wp = $waitingPartsTickets[$r] ?? null;
            $bid = $wp ? $wp['bid'] : $branches[$r % count($branches)][0];
            $tech = $wp ? $wp['tech'] : $rng->pick($branchTechs[$bid]);
            $tid = $wp ? $wp['id'] : null;
            $reqTs = $nowTs - $rng->int(1, 21) * 86400;
            $st = $tpl[7];
            $adm = $st === 'Pending' ? null : $rng->pick($adminIds);
            $po = $tpl[9] ? ($tpl[9] . '-' . ($r + 1)) : null;

            $reqIns->execute([
                $bid, $tid, null, $tech, $tpl[0], $tpl[1], $tpl[2], $tpl[3], $tpl[4],
                $tpl[5], $tpl[6], 'Requested via Technician bench portal.', $st, $adm, $tpl[8], $po,
                $fmt($reqTs), $fmt(min($nowTs, $reqTs + 7200)),
            ]);
        }
    }

    // -----------------------------------------------------------------------
    // 10. HISTORICAL VERIFIED CONTACT OTP SAMPLES (Leaves active locks clean)
    // -----------------------------------------------------------------------
    if ($hasTable('contact_verifications')) {
        $cvIns = $pdo->prepare(
            'INSERT INTO contact_verifications (channel, target_value, code_hash, user_id, attempts, expires_at, verified_at, ip_address, created_at)
             VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?)'
        );
        for ($v = 1; $v <= 3; $v++) {
            $vTs = $nowTs - ($v * 86400);
            $cvIns->execute([
                'email', $staffById[$v]['email'], hash('sha256', '123456'), $v,
                $fmt($vTs + 600), $fmt($vTs + 120), '127.0.0.1', $fmt($vTs),
            ]);
        }
    }

    $pdo->commit();
} catch (\Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Seeding failed: {$e->getMessage()}\n{$e->getTraceAsString()}\n");
    exit(1);
}

// ---------------------------------------------------------------------------
// 11. SUMMARY REPORT
// ---------------------------------------------------------------------------
$summaryTables = [
    'branches', 'users', 'customers', 'tickets', 'ticket_events', 'ticket_status_history',
    'quotes', 'quote_items', 'receipts', 'receipt_items', 'invoices', 'payments',
    'supplies', 'supply_invoices', 'supply_invoice_items', 'supply_requests',
    'supply_movements', 'ticket_part_allocations', 'operational_logs', 'messages', 'progress_notes',
    'notifications_log', 'sms_logs', 'qr_scan_logs', 'audit_logs',
];
echo "\nSeed complete! Row counts:\n";
foreach ($summaryTables as $t) {
    if ($hasTable($t)) {
        $cnt = (int) $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
        printf("  %-26s %d\n", $t, $cnt);
    }
}
echo "\nTickets by status:\n";
foreach ($pdo->query('SELECT status, COUNT(*) AS c FROM tickets GROUP BY status ORDER BY c DESC')->fetchAll() as $row) {
    printf("  %-34s %d\n", $row['status'], (int) $row['c']);
}
echo "\nDefault staff login: admin@repairtrack.local / password123\n";
