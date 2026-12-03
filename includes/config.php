<?php
// ============================================================
//  Swift-Way Logistics — Core Configuration & Database Layer
//  Supports Railway MySQL env vars + standard DB_* env vars
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Parse Railway MYSQL_URL / DATABASE_URL if provided
$_dbHost = getenv('MYSQLHOST') ?: (getenv('DB_HOST') ?: '127.0.0.1');
$_dbPort = (int)(getenv('MYSQLPORT') ?: (getenv('DB_PORT') ?: 3306));
$_dbUser = getenv('MYSQLUSER') ?: (getenv('DB_USER') ?: 'root');
$_dbPass = getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
$_dbName = getenv('MYSQLDATABASE') ?: (getenv('DB_NAME') ?: 'swiftway_delivery');

$_dbUrl = getenv('MYSQL_URL') ?: (getenv('MYSQL_PUBLIC_URL') ?: getenv('DATABASE_URL'));
if ($_dbUrl) {
    $parts = parse_url($_dbUrl);
    if ($parts && isset($parts['host'])) {
        $_dbHost = $parts['host'];
        $_dbPort = isset($parts['port']) ? (int)$parts['port'] : 3306;
        $_dbUser = isset($parts['user']) ? urldecode($parts['user']) : $_dbUser;
        $_dbPass = isset($parts['pass']) ? urldecode($parts['pass']) : $_dbPass;
        $_dbName = isset($parts['path']) ? ltrim($parts['path'], '/') : $_dbName;
    }
}

define('DB_HOST', $_dbHost);
define('DB_PORT', $_dbPort);
define('DB_USER', $_dbUser);
define('DB_PASS', $_dbPass);
define('DB_NAME', $_dbName);
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME', getenv('SITE_NAME') ?: 'Swift-Way Delivery');
define('SITE_TAGLINE', getenv('SITE_TAGLINE') ?: 'Multi-Carrier Global Dispatch & Live Tracking');
define('SITE_DOMAIN', getenv('SITE_DOMAIN') ?: 'delivery.swift-waylogistics.online');
define('ADMIN_SESSION_KEY', 'swiftway_delivery_admin');

require_once __DIR__ . '/carriers.php';

// ---- Database connection with automatic schema bootstrap ----
function db(): mysqli {
    static $conn = null;
    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_OFF);
        $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        if ($conn->connect_error) {
            error_log('Database Connection Failed: ' . $conn->connect_error);
            http_response_code(503);
            die('<div style="font-family:Inter,sans-serif;max-width:560px;margin:4rem auto;padding:2rem;background:#fff;border:1px solid #fee2e2;border-radius:14px;color:#991b1b;box-shadow:0 12px 32px rgba(0,0,0,.06);">
                 <h2 style="margin:0 0 8px;">Service Temporarily Unavailable</h2>
                 <p style="margin:0;color:#4b5563;line-height:1.6;">Unable to reach the shipment database right now. If you are deploying on Railway, ensure the MySQL service is linked and environment variables are set.</p></div>');
        }
        $conn->set_charset(DB_CHARSET);
        ensureSchemaBootstrapped($conn);
    }
    return $conn;
}

function ensureSchemaBootstrapped(mysqli $conn): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;

    $check = @$conn->query("SHOW TABLES LIKE 'parcels'");
    $needsSeed = (!$check || $check->num_rows === 0);

    $conn->query("CREATE TABLE IF NOT EXISTS admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $conn->query("CREATE TABLE IF NOT EXISTS site_settings (
        setting_key VARCHAR(64) PRIMARY KEY,
        setting_value TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $conn->query("CREATE TABLE IF NOT EXISTS parcels (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tracking_number VARCHAR(32) NOT NULL UNIQUE,
        carrier VARCHAR(32) NOT NULL DEFAULT 'swiftway',
        sender_name VARCHAR(120) NOT NULL,
        sender_phone VARCHAR(30),
        sender_email VARCHAR(120),
        sender_address TEXT NOT NULL,
        recipient_name VARCHAR(120) NOT NULL,
        recipient_phone VARCHAR(30),
        recipient_email VARCHAR(120),
        recipient_address TEXT NOT NULL,
        current_location VARCHAR(160),
        weight DECIMAL(8,2),
        pieces INT DEFAULT 1,
        shipping_cost VARCHAR(40),
        description TEXT,
        service_type ENUM('standard','express','overnight','freight') DEFAULT 'standard',
        status ENUM('pending','picked_up','in_transit','out_for_delivery','delivered','failed','returned') DEFAULT 'pending',
        estimated_delivery DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_parcels_status (status),
        INDEX idx_parcels_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $conn->query("CREATE TABLE IF NOT EXISTS tracking_events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        parcel_id INT NOT NULL,
        status VARCHAR(120) NOT NULL,
        location VARCHAR(160),
        description TEXT,
        event_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (parcel_id) REFERENCES parcels(id) ON DELETE CASCADE,
        INDEX idx_events_parcel_time (parcel_id, event_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Safe column upgrades for existing databases
    $extraCols = [
        'carrier'          => "ALTER TABLE parcels ADD COLUMN carrier VARCHAR(32) NOT NULL DEFAULT 'swiftway' AFTER tracking_number",
        'sender_email'     => "ALTER TABLE parcels ADD COLUMN sender_email VARCHAR(120) AFTER sender_phone",
        'recipient_email'  => "ALTER TABLE parcels ADD COLUMN recipient_email VARCHAR(120) AFTER recipient_phone",
        'current_location' => "ALTER TABLE parcels ADD COLUMN current_location VARCHAR(160) AFTER recipient_address",
        'pieces'           => "ALTER TABLE parcels ADD COLUMN pieces INT DEFAULT 1 AFTER weight",
        'shipping_cost'    => "ALTER TABLE parcels ADD COLUMN shipping_cost VARCHAR(40) AFTER pieces",
    ];
    foreach ($extraCols as $col => $alterSql) {
        $colRes = @$conn->query("SHOW COLUMNS FROM parcels LIKE '$col'");
        if ($colRes && $colRes->num_rows === 0) {
            @$conn->query($alterSql);
        }
    }

    // Seed default site settings
    $defaults = [
        'site_name'       => SITE_NAME,
        'site_domain'     => SITE_DOMAIN,
        'site_tagline'    => SITE_TAGLINE,
        'support_email'   => 'support@' . SITE_DOMAIN,
        'support_phone'   => '+1 (800) 555-0194',
        'office_address'  => '420 Commerce Plaza, Dallas, TX 75201',
        'office_hours'    => 'Mon–Sat: 7:00 AM – 9:00 PM',
        'tracking_prefix' => 'SWL',
    ];
    $stmt = $conn->prepare("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)");
    if ($stmt) {
        foreach ($defaults as $k => $v) {
            $stmt->bind_param('ss', $k, $v);
            $stmt->execute();
        }
        $stmt->close();
    }

    // Seed default admin if none exists
    $adminCount = $conn->query("SELECT COUNT(*) AS n FROM admins");
    if ($adminCount && (int)($adminCount->fetch_assoc()['n'] ?? 0) === 0) {
        $defaultPass = getenv('ADMIN_DEFAULT_PASSWORD') ?: 'admin123';
        $hash = password_hash($defaultPass, PASSWORD_DEFAULT);
        $aStmt = $conn->prepare("INSERT INTO admins (username, password, full_name) VALUES ('admin', ?, 'Operations Admin')");
        if ($aStmt) {
            $aStmt->bind_param('s', $hash);
            $aStmt->execute();
            $aStmt->close();
        }
    }

    // Seed sample shipments on brand-new database
    if ($needsSeed) {
        $samples = [
            [
                'SWL202600001', 'Marcus Sterling', '+1 (214) 555-0142', 'm.sterling@example.com',
                '420 Commerce Plaza, Dallas, TX 75201, USA',
                'Elena Vance', '+1 (212) 555-0188', 'elena.vance@example.com',
                '88 Hudson Yards, New York, NY 10001, USA',
                'Memphis Regional Air Hub, TN', 4.20, 1, '$84.00',
                'Commercial Electronics — Precision Diagnostic Unit', 'express', 'in_transit',
                date('Y-m-d', strtotime('+2 days')),
                [
                    ['Shipment Created', 'Dallas Commerce Hub, TX', 'Waybill issued and shipment manifest registered', '-36 hours'],
                    ['Picked Up', 'Dallas Commerce Hub, TX', 'Collected by Swift-Way Express courier and scanned into dispatch', '-28 hours'],
                    ['Departed Origin Facility', 'DFW Air Cargo Terminal, TX', 'Loaded onto priority air freight corridor', '-16 hours'],
                    ['In Transit — Sorting Hub', 'Memphis Regional Air Hub, TN', 'Cleared regional sorting; scheduled for New York line-haul', '-4 hours'],
                ],
            ],
            [
                'DHL202600002', 'Clara Lindqvist', '+44 20 7946 0921', 'clara@nordictrade.co.uk',
                '14 Bishopsgate, London EC2N 4BQ, UK',
                'David Okafor', '+1 (404) 555-0165', 'd.okafor@example.com',
                '250 Peachtree St NW, Atlanta, GA 30303, USA',
                'Atlanta Downtown Delivery Hub, GA', 1.40, 1, '$125.00',
                'Priority Legal & Trade Documentation', 'overnight', 'out_for_delivery',
                date('Y-m-d'),
                [
                    ['Shipment Created', 'London Heathrow Gateway, UK', 'DHL Express international overnight waybill created', '-30 hours'],
                    ['Customs Cleared', 'Hartsfield-Jackson International Hub, GA', 'Import customs inspection completed and released', '-10 hours'],
                    ['Out for Delivery', 'Atlanta Downtown Delivery Hub, GA', 'With DHL courier vehicle #DH-408 for final delivery today', '-2 hours'],
                ],
            ],
            [
                'FDX202600003', 'Kenji Takahashi', '+1 (310) 555-0129', 'k.takahashi@pacificgoods.com',
                '900 Wilshire Blvd, Los Angeles, CA 90017, USA',
                'Sophia Morales', '+1 (305) 555-0174', 'sophia.m@example.com',
                '1200 Brickell Ave, Miami, FL 33131, USA',
                'Miami Brickell Station, FL', 18.50, 3, '$210.00',
                'Retail Apparel & Sample Collection (3 Cartons)', 'freight', 'delivered',
                date('Y-m-d', strtotime('-1 day')),
                [
                    ['Shipment Created', 'Los Angeles Freight Terminal, CA', 'FedEx 3-piece freight consignment registered', '-96 hours'],
                    ['In Transit', 'Memphis SuperHub, TN', 'Consignment transferred to Southeast air freight corridor', '-48 hours'],
                    ['Delivered', 'Miami Brickell Station, FL', 'Signed and received by Sophia Morales (Front Desk)', '-18 hours'],
                ],
            ],
        ];

        $pStmt = $conn->prepare("INSERT IGNORE INTO parcels
            (tracking_number, carrier, sender_name, sender_phone, sender_email, sender_address,
             recipient_name, recipient_phone, recipient_email, recipient_address,
             current_location, weight, pieces, shipping_cost, description, service_type, status, estimated_delivery)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $eStmt = $conn->prepare("INSERT INTO tracking_events (parcel_id, status, location, description, event_time) VALUES (?, ?, ?, ?, ?)");

        if ($pStmt && $eStmt) {
            $sampleCarriers = ['swiftway', 'dhl', 'fedex'];
            foreach ($samples as $idx => $s) {
                $carrierCode = $sampleCarriers[$idx] ?? 'swiftway';
                $pStmt->bind_param(
                    'sssssssssssdisssss',
                    $s[0], $carrierCode, $s[1], $s[2], $s[3], $s[4],
                    $s[5], $s[6], $s[7], $s[8],
                    $s[9], $s[10], $s[11], $s[12], $s[13], $s[14], $s[15], $s[16]
                );
                if ($pStmt->execute() && $pStmt->insert_id > 0) {
                    $pid = $pStmt->insert_id;
                    foreach ($s[17] as $ev) {
                        $t = date('Y-m-d H:i:s', strtotime($ev[3]));
                        $eStmt->bind_param('issss', $pid, $ev[0], $ev[1], $ev[2], $t);
                        $eStmt->execute();
                    }
                }
            }
            $pStmt->close();
            $eStmt->close();
        }
    }
}

// ---- Query & settings helpers --------------------------------
function escape(string $val): string {
    return db()->real_escape_string($val);
}

function query(string $sql): mysqli_result|bool {
    $r = db()->query($sql);
    if ($r === false) {
        error_log('SQL Error: ' . db()->error . ' | Query: ' . $sql);
    }
    return $r;
}

function siteSettings(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $cache = [];
    $res = query("SELECT setting_key, setting_value FROM site_settings");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $cache;
}

function siteSetting(string $key, string $default = ''): string {
    $all = siteSettings();
    return ($all[$key] ?? '') !== '' ? $all[$key] : $default;
}

function saveSiteSetting(string $key, string $value): bool {
    $stmt = db()->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    if (!$stmt) return false;
    $stmt->bind_param('ss', $key, $value);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function generateTrackingNumber(string $carrierId = 'swiftway'): string {
    $c = getCarrier($carrierId);
    $defaultPrefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', siteSetting('tracking_prefix', 'SWL'))) ?: 'SWL';
    $prefix = ($c['id'] === 'swiftway') ? $defaultPrefix : $c['prefix'];
    $year   = date('Y');
    $res    = query("SELECT COALESCE(MAX(id), 0) AS max_id FROM parcels");
    $next   = ($res ? (int)($res->fetch_assoc()['max_id'] ?? 0) : 0) + 1;

    // Ensure uniqueness even if custom tracking numbers exist
    for ($attempt = 0; $attempt < 50; $attempt++) {
        $candidate = $prefix . $year . str_pad((string)($next + $attempt), 5, '0', STR_PAD_LEFT);
        $stmt = db()->prepare("SELECT id FROM parcels WHERE tracking_number = ? LIMIT 1");
        $stmt->bind_param('s', $candidate);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        if (!$exists) return $candidate;
    }
    return $prefix . $year . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

// ---- Auth & CSRF helpers ------------------------------------
function isAdminLoggedIn(): bool {
    return isset($_SESSION[ADMIN_SESSION_KEY]) && $_SESSION[ADMIN_SESSION_KEY] === true;
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool {
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ---- Status display helpers ---------------------------------
function allStatuses(): array {
    return ['pending', 'picked_up', 'in_transit', 'out_for_delivery', 'delivered', 'failed', 'returned'];
}

function allServices(): array {
    return [
        'standard'  => 'Standard Shipping (2–5 Days)',
        'express'   => 'Express Air (1–2 Days)',
        'overnight' => 'Overnight Priority',
        'freight'   => 'Freight & Bulk Cargo',
    ];
}

function statusColor(string $status): string {
    return match($status) {
        'pending'          => '#64748B',
        'picked_up'        => '#3B82F6',
        'in_transit'       => '#F59E0B',
        'out_for_delivery' => '#8B5CF6',
        'delivered'        => '#10B981',
        'failed'           => '#EF4444',
        'returned'         => '#F97316',
        default            => '#64748B',
    };
}

function statusLabel(string $status): string {
    return match($status) {
        'pending'          => 'Pending',
        'picked_up'        => 'Picked Up',
        'in_transit'       => 'In Transit',
        'out_for_delivery' => 'Out for Delivery',
        'delivered'        => 'Delivered',
        'failed'           => 'Delivery Exception',
        'returned'         => 'Returned to Sender',
        default            => ucfirst(str_replace('_', ' ', $status)),
    };
}

function statusProgress(string $status): int {
    return match($status) {
        'pending'          => 12,
        'picked_up'        => 32,
        'in_transit'       => 62,
        'out_for_delivery' => 86,
        'delivered'        => 100,
        'failed'           => 100,
        'returned'         => 100,
        default            => 0,
    };
}

function isLiveStatus(string $status): bool {
    return in_array($status, ['picked_up', 'in_transit', 'out_for_delivery'], true);
}

function renderBrandSvg(int $size = 34): string {
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">'
        . '<rect width="36" height="36" rx="9" fill="#F0A500"/>'
        . '<path d="M7 13.5L27.5 10L21.5 17.5L28 19.5L9.5 26L14.5 18.8L7 13.5Z" fill="#0A0F1E"/>'
        . '</svg>';
}
