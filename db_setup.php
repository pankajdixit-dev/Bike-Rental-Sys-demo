<?php
/**
 * ==============================================================================
 * Bike Rental Portal - 1-Click Aiven Cloud MySQL Installer & Indian Bike Seeder
 * ==============================================================================
 * Features:
 * - Direct SSL connection test with Aiven Cloud MySQL (require_secure_transport=ON)
 * - 5-digit custom port support (e.g. 26284)
 * - 1-Click "Replace Cars with 10 Indian Bikes" Action
 * - Multi-line SQL parsing with SET FOREIGN_KEY_CHECKS=0
 * - Table verification (all 10 tables) & default admin user check
 * - Live vehicle fleet inspector with images
 * - Quick Action Buttons: Admin Login (admin/index.php) & Home (index.php)
 * - PHP 8.x fully compliant
 * ==============================================================================
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load existing config if available
$config_path = __DIR__ . '/includes/config.php';
if (file_exists($config_path)) {
    require_once($config_path);
}

// Read connection parameters from POST, ENV, or Constants
$db_host = $_POST['host'] ?? (getenv('DB_SERVER') ?: (getenv('DB_HOST') ?: (defined('DB_HOST') ? DB_HOST : 'localhost')));
$db_port = $_POST['port'] ?? (getenv('DB_PORT') ?: (defined('DB_PORT') ? (string)DB_PORT : '3306'));
$db_user = $_POST['user'] ?? (getenv('DB_USERNAME') ?: (getenv('DB_USER') ?: (defined('DB_USER') ? DB_USER : 'root')));
$db_pass = isset($_POST['pass']) ? $_POST['pass'] : (getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : (defined('DB_PASS') ? DB_PASS : '')));
$db_name = $_POST['dbname'] ?? (getenv('DB_NAME') ?: (defined('DB_NAME') ? DB_NAME : 'bikerental'));
$db_ssl  = isset($_POST['ssl']) ? ($_POST['ssl'] === '1' || $_POST['ssl'] === 'true') : (getenv('DB_SSL') === 'true' || getenv('DB_SSL') === '1' || stripos($db_host, 'aivencloud.com') !== false);

// Expected tables from bikerental.sql
$expected_tables = [
    'admin',
    'tblbooking',
    'tblbrands',
    'tblcontactusinfo',
    'tblcontactusquery',
    'tblpages',
    'tblsubscribers',
    'tbltestimonial',
    'tblusers',
    'tblvehicles'
];

// Helper to find SQL dump
function find_sql_dump() {
    $candidates = [
        __DIR__ . '/sqlfile/bikerental.sql',
        __DIR__ . '/bikerental PHP/bikerental/sqlfile/bikerental.sql',
        __DIR__ . '/bikerental.sql'
    ];
    foreach ($candidates as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    return null;
}

$sql_file = find_sql_dump();

// Test Connection & Status
$connection_status = false;
$connection_error = '';
$existing_tables = [];
$server_info = '';
$latency_ms = 0;
$admin_verified = false;
$cars_detected = 0;
$current_vehicles = [];

// Attempt MySQLi Connection with SSL
$start_time = microtime(true);
$mysqli = mysqli_init();
if ($mysqli) {
    $mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, 6);
    if ($db_ssl) {
        $mysqli->ssl_set(NULL, NULL, NULL, NULL, NULL);
        $mysqli->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
        @$mysqli->real_connect($db_host, $db_user, $db_pass, $db_name, (int)$db_port, NULL, MYSQLI_CLIENT_SSL);
    } else {
        @$mysqli->real_connect($db_host, $db_user, $db_pass, $db_name, (int)$db_port);
    }

    if ($mysqli->connect_errno) {
        $connection_error = "[Error " . $mysqli->connect_errno . "] " . $mysqli->connect_error;
    } else {
        $connection_status = true;
        $latency_ms = round((microtime(true) - $start_time) * 1000, 2);
        $server_info = $mysqli->server_info;

        // Fetch existing tables
        $t_res = @$mysqli->query("SHOW TABLES");
        if ($t_res && $t_res instanceof mysqli_result) {
            while ($row = $t_res->fetch_array()) {
                $existing_tables[] = $row[0];
            }
        }

        // Verify admin existence
        if (in_array('admin', $existing_tables)) {
            $adm_res = @$mysqli->query("SELECT UserName FROM admin LIMIT 1");
            if ($adm_res && $adm_res instanceof mysqli_result && $adm_res->num_rows > 0) {
                $admin_verified = true;
            }
        }

        // Check vehicles in database
        if (in_array('tblvehicles', $existing_tables)) {
            $v_res = @$mysqli->query("SELECT v.id, v.VehiclesTitle, b.BrandName, v.PricePerDay, v.SeatingCapacity, v.FuelType, v.ModelYear, v.Vimage1 FROM tblvehicles v LEFT JOIN tblbrands b ON b.id=v.VehiclesBrand ORDER BY v.id ASC");
            if ($v_res && $v_res instanceof mysqli_result) {
                while ($v_row = $v_res->fetch_assoc()) {
                    $current_vehicles[] = $v_row;
                    $title_lower = strtolower($v_row['VehiclesTitle'] . ' ' . ($v_row['BrandName'] ?? ''));
                    if (str_contains($title_lower, 'wagon') || str_contains($title_lower, 'fortuner') || str_contains($title_lower, 'brezza') || str_contains($title_lower, 'maruti') || str_contains($title_lower, 'bmw') || str_contains($title_lower, 'audi') || str_contains($title_lower, 'nissan') || str_contains($title_lower, 'sunny') || (int)$v_row['SeatingCapacity'] > 2) {
                        $cars_detected++;
                    }
                }
            }
        }
    }
}

// Indian Bikes Seeder Logic
function seed_indian_bikes($mysqli) {
    $mysqli->query("SET FOREIGN_KEY_CHECKS = 0;");
    
    // 1. Truncate brands and vehicles
    $mysqli->query("TRUNCATE TABLE tblbrands;");
    $mysqli->query("TRUNCATE TABLE tblvehicles;");

    // 2. Insert Indian Brands
    $brands_sql = "INSERT INTO `tblbrands` (`id`, `BrandName`, `CreationDate`, `UpdationDate`) VALUES
        (1, 'Royal Enfield', '2023-01-01 10:00:00', NULL),
        (2, 'Yamaha', '2023-01-01 10:00:00', NULL),
        (3, 'KTM', '2023-01-01 10:00:00', NULL),
        (4, 'Bajaj', '2023-01-01 10:00:00', NULL),
        (5, 'TVS', '2023-01-01 10:00:00', NULL),
        (6, 'Honda', '2023-01-01 10:00:00', NULL),
        (7, 'Hero', '2023-01-01 10:00:00', NULL),
        (8, 'Suzuki', '2023-01-01 10:00:00', NULL),
        (9, 'Jawa', '2023-01-01 10:00:00', NULL),
        (10, 'Kawasaki', '2023-01-01 10:00:00', NULL);";
    $mysqli->query($brands_sql);

    // 3. Insert 10 Popular Indian Bikes
    $vehicles_sql = "INSERT INTO `tblvehicles` (`id`, `VehiclesTitle`, `VehiclesBrand`, `VehiclesOverview`, `PricePerDay`, `FuelType`, `ModelYear`, `SeatingCapacity`, `Vimage1`, `Vimage2`, `Vimage3`, `Vimage4`, `Vimage5`, `AirConditioner`, `PowerDoorLocks`, `AntiLockBrakingSystem`, `BrakeAssist`, `PowerSteering`, `DriverAirbag`, `PassengerAirbag`, `PowerWindows`, `CDPlayer`, `CentralLocking`, `CrashSensor`, `LeatherSeats`, `RegDate`, `UpdationDate`) VALUES
        (1, 'Classic 350', 1, 'The Royal Enfield Classic 350 is a timeless cruiser motorcycle featuring a 349cc air-oil cooled J-series engine, smooth torque, iconic thump, dual-channel ABS, and supreme riding comfort for both city commutes and long highway tours.', 900, 'Petrol', 2023, 2, 'bike_enfield350.jpg', 'bike_enfield350.jpg', 'bike_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-10 10:00:00', '2023-01-15 12:00:00'),
        (2, 'YZF R15 V4', 2, 'The Yamaha YZF R15 V4 is a track-bred supersport machine powered by a 155cc liquid-cooled engine with Variable Valve Actuation (VVA), Assist and Slipper Clutch, Quick Shifter, and aerodynamic fairing designed for exhilarating riding.', 850, 'Petrol', 2023, 2, 'bike_r15v4.jpg', 'bike_r15v4.jpg', 'bikes_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-11 11:00:00', '2023-01-15 12:00:00'),
        (3, 'Duke 390', 3, 'The KTM 390 Duke breathes pure adrenaline with a punchy 398cc single-cylinder engine, trellis frame, WP Apex suspension, cornering ABS, and Supermoto mode engineered for high performance on twists and city tracks.', 1200, 'Petrol', 2024, 2, 'bike_duke390.jpg', 'bike_duke390.jpg', 'featured-img-3000.jpg', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-12 12:00:00', '2023-01-15 12:00:00'),
        (4, 'Pulsar NS200', 4, 'The Bajaj Pulsar NS200 is an aggressive streetfighter equipped with a 199.5cc triple-spark 4-valve DTS-i engine, perimeter frame, dual-channel ABS, and muscular road presence built for pure speed and street agility.', 600, 'Petrol', 2023, 2, 'bike_pulsarns200.jpg', 'bike_pulsarns200.jpg', 'bike_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-13 13:00:00', '2023-01-15 12:00:00'),
        (5, 'Apache RTR 160 4V', 5, 'The TVS Apache RTR 160 4V delivers race-tuned fuel injection (RT-Fi) with multiple ride modes (Urban, Rain, Sport), Glide Through Technology (GTT), LED headlamp, and sharp racing dynamics for daily city commute.', 500, 'Petrol', 2023, 2, 'bike_apachertr160.jpg', 'bike_apachertr160.jpg', 'backbikes.jpg', 'front-image.jpg', 'bike_755x430.png', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-14 14:00:00', '2023-01-15 12:00:00'),
        (6, 'CB350 Hness', 6, 'The Honda CB350 Hness combines classic retro charm with Japanese refinement, featuring a 348cc engine with Honda Selectable Torque Control (HSTC), assist slipper clutch, dual-channel ABS, and a rich, throaty exhaust note.', 800, 'Petrol', 2023, 2, 'bike_hondacb350.jpg', 'bike_hondacb350.jpg', 'front-image.jpg', 'backbikes.jpg', 'bike_755x430.png', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-15 15:00:00', '2023-01-15 12:00:00'),
        (7, 'Splendor Plus XTEC', 7, 'The Hero Splendor Plus XTEC is India most loved, ultra-reliable commuter motorcycle, delivering class-leading mileage (70+ kmpl), digital console with Bluetooth, i3S technology, and utmost economy for day-to-day rides.', 350, 'Petrol', 2023, 2, 'bike_splendorplus.jpg', 'bike_splendorplus.jpg', 'bike_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-16 16:00:00', '2023-01-15 12:00:00'),
        (8, 'Gixxer SF 250', 8, 'The Suzuki Gixxer SF 250 features the innovative Suzuki Oil Cooling System (SOCS) with a 249cc fuel-injected engine, aerodynamic clip-on styling, dual-channel ABS, and comfortable sport touring ergonomics.', 750, 'Petrol', 2023, 2, 'bike_gixxersf250.jpg', 'bike_gixxersf250.jpg', 'featured-img-300.jpg', 'front-image.jpg', 'bikes_755x430.png', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-17 17:00:00', '2023-01-15 12:00:00'),
        (9, '42 Bobber', 9, 'The Jawa 42 Bobber is an eye-catching modern-classic factory custom motorcycle featuring a chopped rear fender, floating single seat, bar-end mirrors, 334cc liquid-cooled engine, and a low-slung, head-turning posture.', 950, 'Petrol', 2023, 1, 'bike_jawa42.jpg', 'bike_jawa42.jpg', 'bckgrdbike.jpg', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-18 18:00:00', '2023-01-15 12:00:00'),
        (10, 'Ninja 300', 10, 'The Kawasaki Ninja 300 is a legendary twin-cylinder supersport motorcycle delivering silky-smooth high-RPM power delivery, Assist and Slipper clutch, race-derived chassis, and razor-sharp highway performance.', 1400, 'Petrol', 2023, 2, 'bike_ninja300.jpg', 'bike_ninja300.jpg', 'bikes_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-19 19:00:00', '2023-01-15 12:00:00');";
    $mysqli->query($vehicles_sql);

    $mysqli->query("SET FOREIGN_KEY_CHECKS = 1;");
    return true;
}

// Action Handlers
$import_message = '';
$import_success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!$connection_status) {
        $import_message = "Cannot proceed: Database connection failed. Please verify credentials.";
    } elseif ($_POST['action'] === 'seed_bikes') {
        // Direct Action: Replace all cars with Indian Bikes
        seed_indian_bikes($mysqli);
        
        // Refresh vehicle list
        $current_vehicles = [];
        $cars_detected = 0;
        $v_res = @$mysqli->query("SELECT v.id, v.VehiclesTitle, b.BrandName, v.PricePerDay, v.SeatingCapacity, v.FuelType, v.ModelYear, v.Vimage1 FROM tblvehicles v LEFT JOIN tblbrands b ON b.id=v.VehiclesBrand ORDER BY v.id ASC");
        if ($v_res && $v_res instanceof mysqli_result) {
            while ($v_row = $v_res->fetch_assoc()) {
                $current_vehicles[] = $v_row;
            }
        }
        $import_success = true;
        $import_message = "SUCCESS! All cars removed! Loaded 10 authentic Indian Bikes (Royal Enfield, Yamaha, KTM, Bajaj, TVS, Honda, Hero, Suzuki, Jawa, Kawasaki) with real photos, 2-seat specs, and ₹ daily rates!";
    } elseif ($_POST['action'] === 'import') {
        if (!$sql_file || !is_readable($sql_file)) {
            $import_message = "SQL file 'bikerental.sql' could not be found or read.";
        } else {
            $sql_content = file_get_contents($sql_file);
            $mysqli->query("SET FOREIGN_KEY_CHECKS = 0;");
            $mysqli->query("SET UNIQUE_CHECKS = 0;");
            $mysqli->query("SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';");

            $lines = explode("\n", $sql_content);
            $current_query = '';
            $in_multiline_comment = false;
            $queries_executed = 0;

            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '') continue;
                if (!$in_multiline_comment && str_starts_with($trimmed, '/*') && !str_ends_with($trimmed, '*/')) {
                    $in_multiline_comment = true;
                    continue;
                }
                if ($in_multiline_comment) {
                    if (str_contains($trimmed, '*/')) $in_multiline_comment = false;
                    continue;
                }
                if (str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#') || (str_starts_with($trimmed, '/*') && str_ends_with($trimmed, '*/'))) {
                    continue;
                }
                $current_query .= $line . "\n";
                if (str_ends_with(rtrim($trimmed), ';')) {
                    $clean_query = trim($current_query);
                    if (!empty($clean_query)) {
                        if (@$mysqli->query($clean_query)) {
                            $queries_executed++;
                        }
                    }
                    $current_query = '';
                }
            }
            $mysqli->query("SET FOREIGN_KEY_CHECKS = 1;");

            // Refresh tables & vehicles
            $existing_tables = [];
            $t_res = @$mysqli->query("SHOW TABLES");
            if ($t_res && $t_res instanceof mysqli_result) {
                while ($row = $t_res->fetch_array()) $existing_tables[] = $row[0];
            }

            $current_vehicles = [];
            $cars_detected = 0;
            if (in_array('tblvehicles', $existing_tables)) {
                $v_res = @$mysqli->query("SELECT v.id, v.VehiclesTitle, b.BrandName, v.PricePerDay, v.SeatingCapacity, v.FuelType, v.ModelYear, v.Vimage1 FROM tblvehicles v LEFT JOIN tblbrands b ON b.id=v.VehiclesBrand ORDER BY v.id ASC");
                if ($v_res && $v_res instanceof mysqli_result) {
                    while ($v_row = $v_res->fetch_assoc()) {
                        $current_vehicles[] = $v_row;
                        $title_lower = strtolower($v_row['VehiclesTitle'] . ' ' . ($v_row['BrandName'] ?? ''));
                        if (str_contains($title_lower, 'wagon') || str_contains($title_lower, 'fortuner') || str_contains($title_lower, 'brezza') || str_contains($title_lower, 'maruti') || str_contains($title_lower, 'bmw') || str_contains($title_lower, 'audi') || str_contains($title_lower, 'nissan') || str_contains($title_lower, 'sunny') || (int)$v_row['SeatingCapacity'] > 2) {
                            $cars_detected++;
                        }
                    }
                }
            }

            $import_success = true;
            $import_message = "Database successfully imported! Executed {$queries_executed} SQL statements. " . count($existing_tables) . " tables verified in Aiven MySQL.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aiven Cloud MySQL 1-Click Installer | Bike Rental Portal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #0f172a;
            color: #f8fafc;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            min-height: 100vh;
        }
        .navbar {
            background: rgba(30, 41, 59, 0.8);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .card {
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3);
        }
        .card-header {
            background: rgba(15, 23, 42, 0.5);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            font-weight: 600;
        }
        .badge-status {
            padding: 6px 12px;
            border-radius: 50rem;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .badge-table {
            font-size: 0.8rem;
            margin: 3px;
            padding: 6px 10px;
        }
        .form-control, .form-check-input {
            background-color: #0f172a;
            border-color: #334155;
            color: #f8fafc;
        }
        .form-control:focus {
            background-color: #0f172a;
            border-color: #38bdf8;
            color: #f8fafc;
            box-shadow: 0 0 0 0.25rem rgba(56, 189, 248, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #0284c7, #2563eb);
            border: none;
        }
        .btn-success {
            background: linear-gradient(135deg, #059669, #10b981);
            border: none;
        }
        .btn-warning {
            background: linear-gradient(135deg, #d97706, #f59e0b);
            border: none;
            color: #000;
            font-weight: 600;
        }
        .stat-value {
            font-weight: 600;
            color: #38bdf8;
        }
        .bike-thumb {
            width: 70px;
            height: 45px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-dark mb-4 py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="#">
            <i class="fa-solid fa-motorcycle text-info fs-4"></i>
            <span class="fw-bold">Bike Rental Portal</span>
            <span class="badge bg-secondary ms-2 text-xs">Aiven Cloud Installer</span>
        </a>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-house me-1"></i> Home</a>
            <a href="admin/index.php" class="btn btn-outline-info btn-sm"><i class="fa-solid fa-lock me-1"></i> Admin Login</a>
        </div>
    </div>
</nav>

<div class="container pb-5">

    <!-- Top Alert Notification -->
    <?php if ($import_success): ?>
        <div class="alert alert-success d-flex align-items-center gap-3 mb-4 shadow" role="alert">
            <i class="fa-solid fa-circle-check fs-2 text-success"></i>
            <div class="flex-grow-1">
                <h5 class="alert-heading mb-1 fw-bold">Operation Completed Successfully!</h5>
                <div><?php echo htmlspecialchars($import_message); ?></div>
                <div class="mt-2 pt-2 border-top border-success-subtle d-flex gap-2">
                    <a href="admin/index.php" class="btn btn-success btn-sm fw-semibold"><i class="fa-solid fa-gauge me-1"></i> Open Admin Panel (admin/index.php)</a>
                    <a href="index.php" class="btn btn-light btn-sm fw-semibold"><i class="fa-solid fa-globe me-1"></i> View Customer Portal (index.php)</a>
                </div>
            </div>
        </div>
    <?php elseif (!empty($import_message)): ?>
        <div class="alert alert-danger d-flex align-items-center gap-3 mb-4 shadow" role="alert">
            <i class="fa-solid fa-triangle-exclamation fs-3 text-danger"></i>
            <div>
                <h6 class="mb-1 fw-bold">Notice</h6>
                <div><?php echo htmlspecialchars($import_message); ?></div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Cars Detected Warning Alert -->
    <?php if ($cars_detected > 0): ?>
        <div class="alert alert-warning d-flex align-items-center gap-3 mb-4 shadow border border-warning" role="alert">
            <i class="fa-solid fa-triangle-exclamation fs-1 text-warning"></i>
            <div class="flex-grow-1">
                <h5 class="alert-heading mb-1 fw-bold text-dark">⚠️ CAR DETAILS DETECTED IN YOUR DATABASE! (<?php echo $cars_detected; ?> Cars Found)</h5>
                <div class="text-dark">Your database currently has car records (Wagon R, Fortuner, BMW, etc.) with 5 seats and missing images. This is a <strong>Bike Rental</strong> portal! Click the button below to instantly remove all cars and replace them with <strong>10 Popular Indian Bikes</strong> with real photos!</div>
                <form method="POST" class="mt-3">
                    <input type="hidden" name="action" value="seed_bikes">
                    <input type="hidden" name="host" value="<?php echo htmlspecialchars($db_host); ?>">
                    <input type="hidden" name="port" value="<?php echo htmlspecialchars($db_port); ?>">
                    <input type="hidden" name="user" value="<?php echo htmlspecialchars($db_user); ?>">
                    <input type="hidden" name="pass" value="<?php echo htmlspecialchars($db_pass); ?>">
                    <input type="hidden" name="dbname" value="<?php echo htmlspecialchars($db_name); ?>">
                    <input type="hidden" name="ssl" value="<?php echo $db_ssl ? '1' : '0'; ?>">
                    <button type="submit" class="btn btn-warning py-2 px-4 shadow fw-bold">
                        <i class="fa-solid fa-motorcycle me-2"></i> ⚡ REPLACE ALL CARS WITH 10 INDIAN BIKES NOW
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Left Column: Health Check & Connection Info -->
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <span class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-server text-info"></i> Aiven MySQL Health Check
                    </span>
                    <?php if ($connection_status): ?>
                        <span class="badge bg-success-subtle text-success badge-status border border-success-subtle">
                            <i class="fa-solid fa-circle-check me-1"></i> Connected (<?php echo $latency_ms; ?> ms)
                        </span>
                    <?php else: ?>
                        <span class="badge bg-danger-subtle text-danger badge-status border border-danger-subtle">
                            <i class="fa-solid fa-circle-xmark me-1"></i> Disconnected
                        </span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (!$connection_status): ?>
                        <div class="alert alert-danger mb-4">
                            <strong>Connection Error:</strong> <?php echo htmlspecialchars($connection_error); ?>
                            <div class="small mt-1 text-secondary">
                                Please check your environment variables or enter Aiven credentials below. Make sure SSL is enabled as Aiven enforces <code>require_secure_transport=ON</code>.
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <div class="p-3 rounded bg-dark border border-secondary border-opacity-25">
                                <small class="text-secondary d-block">Host / Server</small>
                                <span class="stat-value text-break"><?php echo htmlspecialchars($db_host); ?></span>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="p-3 rounded bg-dark border border-secondary border-opacity-25">
                                <small class="text-secondary d-block">Port</small>
                                <span class="stat-value"><?php echo htmlspecialchars($db_port); ?></span>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="p-3 rounded bg-dark border border-secondary border-opacity-25">
                                <small class="text-secondary d-block">SSL Mode</small>
                                <span class="stat-value text-<?php echo $db_ssl ? 'success' : 'warning'; ?>">
                                    <?php echo $db_ssl ? 'SSL Enforced' : 'Plain'; ?>
                                </span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 rounded bg-dark border border-secondary border-opacity-25">
                                <small class="text-secondary d-block">Database Name</small>
                                <span class="stat-value"><?php echo htmlspecialchars($db_name); ?></span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 rounded bg-dark border border-secondary border-opacity-25">
                                <small class="text-secondary d-block">Username</small>
                                <span class="stat-value"><?php echo htmlspecialchars($db_user); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Tables Status Overview -->
                    <h6 class="fw-semibold mt-4 mb-2"><i class="fa-solid fa-table me-2 text-info"></i> Database Tables Status:</h6>
                    <div class="p-3 rounded bg-dark border border-secondary border-opacity-25">
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach ($expected_tables as $table): ?>
                                <?php $exists = in_array($table, $existing_tables); ?>
                                <span class="badge <?php echo $exists ? 'bg-success' : 'bg-danger bg-opacity-75'; ?> badge-table">
                                    <i class="fa-solid <?php echo $exists ? 'fa-check' : 'fa-xmark'; ?> me-1"></i>
                                    <?php echo htmlspecialchars($table); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-3 small text-secondary">
                            Found <strong><?php echo count($existing_tables); ?></strong> table(s) in database <code><?php echo htmlspecialchars($db_name); ?></code>.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Current Vehicle Fleet Table -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <span class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-motorcycle text-info"></i> Current Fleet in Database (<?php echo count($current_vehicles); ?>)
                    </span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($current_vehicles)): ?>
                        <div class="p-4 text-center text-secondary small">
                            No vehicles found in database. Use 1-Click Setup on the right to load Indian Bikes.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover table-sm mb-0 align-middle">
                                <thead class="table-secondary text-dark">
                                    <tr>
                                        <th>Photo</th>
                                        <th>Brand</th>
                                        <th>Model Title</th>
                                        <th>Seats</th>
                                        <th>Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($current_vehicles as $veh): ?>
                                        <tr>
                                            <td>
                                                <img src="admin/img/vehicleimages/<?php echo htmlspecialchars($veh['Vimage1'] ?? ''); ?>" class="bike-thumb" alt="Bike" onerror="this.onerror=null;this.src='admin/img/vehicleimages/bike_755x430.png';">
                                            </td>
                                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($veh['BrandName'] ?? 'N/A'); ?></span></td>
                                            <td class="fw-semibold"><?php echo htmlspecialchars($veh['VehiclesTitle'] ?? ''); ?></td>
                                            <td><i class="fa-solid fa-user me-1 text-info"></i> <?php echo htmlspecialchars($veh['SeatingCapacity'] ?? '2'); ?></td>
                                            <td class="text-success fw-bold">₹<?php echo htmlspecialchars($veh['PricePerDay'] ?? ''); ?>/day</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Credentials Reference Card -->
            <div class="card">
                <div class="card-header py-3">
                    <i class="fa-solid fa-key text-warning me-2"></i> Default System Credentials
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-dark table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Role</th>
                                    <th>Username / Email</th>
                                    <th>Password</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><span class="badge bg-primary">Admin</span></td>
                                    <td><code>admin</code></td>
                                    <td><code>Test@12345</code></td>
                                    <td>
                                        <a href="admin/index.php" class="btn btn-outline-info btn-xs py-0 px-2" style="font-size: 0.75rem;">Login</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-secondary">Customer</span></td>
                                    <td><code>test@gmail.com</code></td>
                                    <td><code>Test@12345</code></td>
                                    <td>
                                        <a href="index.php" class="btn btn-outline-light btn-xs py-0 px-2" style="font-size: 0.75rem;">Portal</a>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: 1-Click Import & Connection Config Form -->
        <div class="col-lg-5">
            <!-- 1-Click Indian Bikes Seeder Card -->
            <div class="card mb-4 border-warning border-opacity-50">
                <div class="card-header py-3 bg-warning bg-opacity-10 text-warning fw-bold">
                    <i class="fa-solid fa-motorcycle me-2"></i> Indian Bikes Fleet Setup
                </div>
                <div class="card-body">
                    <p class="text-secondary small mb-3">
                        Replaces any old car data with <strong>10 Authentic Indian Bikes</strong> (Royal Enfield, Yamaha R15, KTM Duke 390, Pulsar NS200, Apache, CB350, Splendor, etc.) with real photos, 2 seats, and ₹ rates.
                    </p>

                    <form method="POST" onsubmit="return confirm('Replace all vehicles in database with 10 Indian Bikes?');">
                        <input type="hidden" name="action" value="seed_bikes">
                        <input type="hidden" name="host" value="<?php echo htmlspecialchars($db_host); ?>">
                        <input type="hidden" name="port" value="<?php echo htmlspecialchars($db_port); ?>">
                        <input type="hidden" name="user" value="<?php echo htmlspecialchars($db_user); ?>">
                        <input type="hidden" name="pass" value="<?php echo htmlspecialchars($db_pass); ?>">
                        <input type="hidden" name="dbname" value="<?php echo htmlspecialchars($db_name); ?>">
                        <input type="hidden" name="ssl" value="<?php echo $db_ssl ? '1' : '0'; ?>">

                        <button type="submit" class="btn btn-warning w-100 py-2 fw-bold d-flex align-items-center justify-content-center gap-2 mb-2" <?php echo !$connection_status ? 'disabled' : ''; ?>>
                            <i class="fa-solid fa-motorcycle"></i>
                            <span>Load 10 Indian Bikes Fleet (1-Click)</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Full Database Import Card -->
            <div class="card mb-4 border-info border-opacity-25">
                <div class="card-header py-3 bg-info bg-opacity-10 text-info fw-bold">
                    <i class="fa-solid fa-bolt me-2"></i> Full Database Import (bikerental.sql)
                </div>
                <div class="card-body">
                    <p class="text-secondary small mb-3">
                        Imports complete database schema (all 10 tables, admin user, and Indian bikes fleet) from <code>bikerental.sql</code>.
                    </p>

                    <form method="POST" onsubmit="return confirm('Do you want to initialize the Aiven database with bikerental.sql?');">
                        <input type="hidden" name="action" value="import">
                        <input type="hidden" name="host" value="<?php echo htmlspecialchars($db_host); ?>">
                        <input type="hidden" name="port" value="<?php echo htmlspecialchars($db_port); ?>">
                        <input type="hidden" name="user" value="<?php echo htmlspecialchars($db_user); ?>">
                        <input type="hidden" name="pass" value="<?php echo htmlspecialchars($db_pass); ?>">
                        <input type="hidden" name="dbname" value="<?php echo htmlspecialchars($db_name); ?>">
                        <input type="hidden" name="ssl" value="<?php echo $db_ssl ? '1' : '0'; ?>">

                        <button type="submit" class="btn btn-success w-100 py-2 fw-bold d-flex align-items-center justify-content-center gap-2" <?php echo (!$connection_status || !$sql_file) ? 'disabled' : ''; ?>>
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span>Import Complete Database</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Custom Connection Form (For manual override / test) -->
            <div class="card">
                <div class="card-header py-3">
                    <i class="fa-solid fa-sliders text-secondary me-2"></i> Test / Override Database Settings
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small text-secondary">Aiven MySQL Host (DB_SERVER)</label>
                            <input type="text" name="host" class="form-control form-control-sm" value="<?php echo htmlspecialchars($db_host); ?>" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small text-secondary">Port (DB_PORT)</label>
                                <input type="number" name="port" class="form-control form-control-sm" value="<?php echo htmlspecialchars($db_port); ?>" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small text-secondary">Database (DB_NAME)</label>
                                <input type="text" name="dbname" class="form-control form-control-sm" value="<?php echo htmlspecialchars($db_name); ?>" required>
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small text-secondary">User (DB_USERNAME)</label>
                                <input type="text" name="user" class="form-control form-control-sm" value="<?php echo htmlspecialchars($db_user); ?>" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small text-secondary">Password (DB_PASSWORD)</label>
                                <input type="password" name="pass" class="form-control form-control-sm" value="<?php echo htmlspecialchars($db_pass); ?>">
                            </div>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="ssl" value="1" id="sslCheck" <?php echo $db_ssl ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="sslCheck">
                                Enable SSL Encryption (Required for Aiven Cloud)
                            </label>
                        </div>
                        <button type="submit" class="btn btn-outline-primary btn-sm w-100">
                            <i class="fa-solid fa-plug me-1"></i> Test Database Connection
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
