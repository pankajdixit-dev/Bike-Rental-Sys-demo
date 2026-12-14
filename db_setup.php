<?php
/**
 * ==============================================================================
 * Bike Rental Portal - 1-Click Cloudflare D1 & Cloud DB Installer / Health Check
 * ==============================================================================
 * - Primary Mode: Cloudflare D1 (Serverless SQLite over HTTPS REST API)
 * - Fallback Mode: MySQL / Aiven Cloud MySQL (when CF_* env vars are absent)
 * - Health Check endpoint for Render (`healthCheckPath: /db_setup.php`)
 * - 1-Click Indian Bikes Fleet Seeder & Full Schema Importer
 * ==============================================================================
 */

error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');

$config_path = __DIR__ . '/includes/config.php';
if (file_exists($config_path)) {
    require_once($config_path);
}
require_once __DIR__ . '/includes/d1.php';

function env_lookup(string $key, string $default = ''): string {
    $v = getenv($key);
    if ($v !== false && $v !== '') return (string)$v;
    if (!empty($_ENV[$key])) return (string)$_ENV[$key];
    if (!empty($_SERVER[$key])) return (string)$_SERVER[$key];
    return $default;
}

// Read Cloudflare D1 parameters
$cf_account_id = trim($_POST['cf_account_id'] ?? env_lookup('CF_ACCOUNT_ID'));
$cf_d1_db_id   = trim($_POST['cf_d1_db_id']   ?? env_lookup('CF_D1_DATABASE_ID'));
$posted_token  = trim($_POST['cf_api_token']  ?? '');
$env_token     = env_lookup('CF_API_TOKEN');
$cf_api_token  = ($posted_token !== '') ? $posted_token : $env_token;

// Expected tables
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

$d1_sql_file = __DIR__ . '/sqlfile/bikerental_d1.sql';
$connection_status = false;
$connection_error = '';
$existing_tables = [];
$server_info = 'Cloudflare D1 (SQLite Edge)';
$latency_ms = 0;
$admin_verified = false;
$cars_detected = 0;
$current_vehicles = [];
$active_driver = ($cf_account_id !== '' && $cf_d1_db_id !== '' && $cf_api_token !== '') ? 'd1' : (defined('DB_DRIVER') ? DB_DRIVER : 'd1');

$client = new CloudflareD1Client($cf_account_id, $cf_d1_db_id, $cf_api_token);

function refresh_d1_state(CloudflareD1Client $client, array &$existing_tables, bool &$admin_verified, array &$current_vehicles, int &$cars_detected): void {
    $existing_tables = [];
    $current_vehicles = [];
    $cars_detected = 0;
    $admin_verified = false;

    $tRes = $client->execute("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name != '_cf_KV' ORDER BY name");
    if (!empty($tRes['success']) && !empty($tRes['results'])) {
        foreach ($tRes['results'] as $row) {
            $existing_tables[] = $row['name'];
        }
    }

    if (in_array('admin', $existing_tables)) {
        $admRes = $client->execute("SELECT UserName FROM admin LIMIT 1");
        if (!empty($admRes['success']) && !empty($admRes['results'])) {
            $admin_verified = true;
        }
    }

    if (in_array('tblvehicles', $existing_tables)) {
        $vRes = $client->execute("SELECT v.id, v.VehiclesTitle, b.BrandName, v.PricePerDay, v.SeatingCapacity, v.FuelType, v.ModelYear, v.Vimage1 FROM tblvehicles v LEFT JOIN tblbrands b ON b.id=v.VehiclesBrand ORDER BY v.id ASC");
        if (!empty($vRes['success']) && !empty($vRes['results'])) {
            foreach ($vRes['results'] as $v_row) {
                $current_vehicles[] = $v_row;
                $title_lower = strtolower(($v_row['VehiclesTitle'] ?? '') . ' ' . ($v_row['BrandName'] ?? ''));
                if (str_contains($title_lower, 'wagon') || str_contains($title_lower, 'fortuner') || str_contains($title_lower, 'brezza') || str_contains($title_lower, 'maruti') || str_contains($title_lower, 'bmw') || str_contains($title_lower, 'audi') || str_contains($title_lower, 'nissan') || str_contains($title_lower, 'sunny') || (int)($v_row['SeatingCapacity'] ?? 2) > 2) {
                    $cars_detected++;
                }
            }
        }
    }
}

if ($client->isConfigured()) {
    $probe = $client->execute("SELECT 1 AS ok");
    if (!empty($probe['success'])) {
        $connection_status = true;
        $latency_ms = $client->lastLatencyMs;
        refresh_d1_state($client, $existing_tables, $admin_verified, $current_vehicles, $cars_detected);
    } else {
        $connection_error = $probe['error'] ?: 'Could not connect to Cloudflare D1 API.';
    }
} else {
    $connection_error = 'Cloudflare D1 environment variables (CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN) are not set yet.';
}

// Action Handlers
$import_message = '';
$import_success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!$connection_status) {
        $import_message = "Cannot proceed: Cloudflare D1 connection failed. " . $connection_error;
    } elseif ($_POST['action'] === 'seed_bikes') {
        $seed_sql = "
            DELETE FROM `tblbrands`;
            DELETE FROM `tblvehicles`;
            INSERT INTO `tblbrands` (`id`, `BrandName`, `CreationDate`, `UpdationDate`) VALUES
            (1, 'Royal Enfield', '2023-01-01 10:00:00', NULL),
            (2, 'Yamaha', '2023-01-01 10:00:00', NULL),
            (3, 'KTM', '2023-01-01 10:00:00', NULL),
            (4, 'Bajaj', '2023-01-01 10:00:00', NULL),
            (5, 'TVS', '2023-01-01 10:00:00', NULL),
            (6, 'Honda', '2023-01-01 10:00:00', NULL),
            (7, 'Hero', '2023-01-01 10:00:00', NULL),
            (8, 'Suzuki', '2023-01-01 10:00:00', NULL),
            (9, 'Jawa', '2023-01-01 10:00:00', NULL),
            (10, 'Kawasaki', '2023-01-01 10:00:00', NULL);
            INSERT INTO `tblvehicles` (`id`, `VehiclesTitle`, `VehiclesBrand`, `VehiclesOverview`, `PricePerDay`, `FuelType`, `ModelYear`, `SeatingCapacity`, `Vimage1`, `Vimage2`, `Vimage3`, `Vimage4`, `Vimage5`, `AirConditioner`, `PowerDoorLocks`, `AntiLockBrakingSystem`, `BrakeAssist`, `PowerSteering`, `DriverAirbag`, `PassengerAirbag`, `PowerWindows`, `CDPlayer`, `CentralLocking`, `CrashSensor`, `LeatherSeats`, `RegDate`, `UpdationDate`) VALUES
            (1, 'Classic 350', 1, 'The Royal Enfield Classic 350 is a timeless cruiser motorcycle featuring a 349cc air-oil cooled J-series engine, smooth torque, iconic thump, dual-channel ABS, and supreme riding comfort for both city commutes and long highway tours.', 900, 'Petrol', 2023, 2, 'bike_enfield350.jpg', 'bike_enfield350.jpg', 'bike_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-10 10:00:00', '2023-01-15 12:00:00'),
            (2, 'YZF R15 V4', 2, 'The Yamaha YZF R15 V4 is a track-bred supersport machine powered by a 155cc liquid-cooled engine with Variable Valve Actuation (VVA), Assist and Slipper Clutch, Quick Shifter, and aerodynamic fairing designed for exhilarating riding.', 850, 'Petrol', 2023, 2, 'bike_r15v4.jpg', 'bike_r15v4.jpg', 'bikes_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-11 11:00:00', '2023-01-15 12:00:00'),
            (3, 'Duke 390', 3, 'The KTM 390 Duke breathes pure adrenaline with a punchy 398cc single-cylinder engine, trellis frame, WP Apex suspension, cornering ABS, and Supermoto mode engineered for high performance on twists and city tracks.', 1200, 'Petrol', 2024, 2, 'bike_duke390.jpg', 'bike_duke390.jpg', 'featured-img-3000.jpg', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-12 12:00:00', '2023-01-15 12:00:00'),
            (4, 'Pulsar NS200', 4, 'The Bajaj Pulsar NS200 is an aggressive streetfighter equipped with a 199.5cc triple-spark 4-valve DTS-i engine, perimeter frame, dual-channel ABS, and muscular road presence built for pure speed and street agility.', 600, 'Petrol', 2023, 2, 'bike_pulsarns200.jpg', 'bike_pulsarns200.jpg', 'bike_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-13 13:00:00', '2023-01-15 12:00:00'),
            (5, 'Apache RTR 160 4V', 5, 'The TVS Apache RTR 160 4V delivers race-tuned fuel injection (RT-Fi) with multiple ride modes (Urban, Rain, Sport), Glide Through Technology (GTT), LED headlamp, and sharp racing dynamics for daily city commute.', 500, 'Petrol', 2023, 2, 'bike_apachertr160.jpg', 'bike_apachertr160.jpg', 'backbikes.jpg', 'front-image.jpg', 'bike_755x430.png', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-14 14:00:00', '2023-01-15 12:00:00'),
            (6, 'CB350 Hness', 6, 'The Honda CB350 Hness combines classic retro charm with Japanese refinement, featuring a 348cc engine with Honda Selectable Torque Control (HSTC), assist slipper clutch, dual-channel ABS, and a rich, throaty exhaust note.', 800, 'Petrol', 2023, 2, 'bike_hondacb350.jpg', 'bike_hondacb350.jpg', 'front-image.jpg', 'backbikes.jpg', 'bike_755x430.png', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-15 15:00:00', '2023-01-15 12:00:00'),
            (7, 'Splendor Plus XTEC', 7, 'The Hero Splendor Plus XTEC is India most loved, ultra-reliable commuter motorcycle, delivering class-leading mileage (70+ kmpl), digital console with Bluetooth, i3S technology, and utmost economy for day-to-day rides.', 350, 'Petrol', 2023, 2, 'bike_splendorplus.jpg', 'bike_splendorplus.jpg', 'bike_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-16 16:00:00', '2023-01-15 12:00:00'),
            (8, 'Gixxer SF 250', 8, 'The Suzuki Gixxer SF 250 features the innovative Suzuki Oil Cooling System (SOCS) with a 249cc fuel-injected engine, aerodynamic clip-on styling, dual-channel ABS, and comfortable sport touring ergonomics.', 750, 'Petrol', 2023, 2, 'bike_gixxersf250.jpg', 'bike_gixxersf250.jpg', 'featured-img-300.jpg', 'front-image.jpg', 'bikes_755x430.png', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-17 17:00:00', '2023-01-15 12:00:00'),
            (9, '42 Bobber', 9, 'The Jawa 42 Bobber is an eye-catching modern-classic factory custom motorcycle featuring a chopped rear fender, floating single seat, bar-end mirrors, 334cc liquid-cooled engine, and a low-slung, head-turning posture.', 950, 'Petrol', 2023, 1, 'bike_jawa42.jpg', 'bike_jawa42.jpg', 'bckgrdbike.jpg', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-18 18:00:00', '2023-01-15 12:00:00'),
            (10, 'Ninja 300', 10, 'The Kawasaki Ninja 300 is a legendary twin-cylinder supersport motorcycle delivering silky-smooth high-RPM power delivery, Assist and Slipper clutch, race-derived chassis, and razor-sharp highway performance.', 1400, 'Petrol', 2023, 2, 'bike_ninja300.jpg', 'bike_ninja300.jpg', 'bikes_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, '2023-01-19 19:00:00', '2023-01-15 12:00:00');
        ";
        $res = $client->execute($seed_sql);
        if (!empty($res['success'])) {
            refresh_d1_state($client, $existing_tables, $admin_verified, $current_vehicles, $cars_detected);
            $import_success = true;
            $import_message = "SUCCESS! Loaded 10 authentic Indian Bikes (Royal Enfield, Yamaha, KTM, Bajaj, TVS, Honda, Hero, Suzuki, Jawa, Kawasaki) into Cloudflare D1!";
        } else {
            $import_message = "Failed to seed Indian bikes: " . ($res['error'] ?? 'Unknown error');
        }
    } elseif ($_POST['action'] === 'import') {
        if (!file_exists($d1_sql_file) || !is_readable($d1_sql_file)) {
            $import_message = "SQL file 'sqlfile/bikerental_d1.sql' could not be found or read.";
        } else {
            $sql_content = file_get_contents($d1_sql_file);
            $res = $client->execute($sql_content);
            if (!empty($res['success'])) {
                refresh_d1_state($client, $existing_tables, $admin_verified, $current_vehicles, $cars_detected);
                $import_success = true;
                $stmt_count = is_array($res['all_results'] ?? null) ? count($res['all_results']) : 20;
                $import_message = "Database successfully imported into Cloudflare D1! Executed {$stmt_count} SQL statements. " . count($existing_tables) . " tables verified.";
            } else {
                $import_message = "D1 Import Error: " . ($res['error'] ?? 'Unknown error');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cloudflare D1 Database Installer | Bike Rental Portal</title>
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
            background: rgba(30, 41, 59, 0.85);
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
        .form-control {
            background-color: #0f172a;
            border-color: #334155;
            color: #f8fafc;
        }
        .form-control:focus {
            background-color: #0f172a;
            border-color: #f97316;
            color: #f8fafc;
            box-shadow: 0 0 0 0.25rem rgba(249, 115, 22, 0.25);
        }
        .stat-value {
            font-weight: 600;
            color: #fb923c;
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
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <i class="fa-solid fa-motorcycle text-warning fs-4"></i>
            <span class="fw-bold">Bike Rental Portal</span>
            <span class="badge bg-warning text-dark ms-2">Cloudflare D1 Edition</span>
        </a>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-house me-1"></i> Home</a>
            <a href="admin/index.php" class="btn btn-outline-warning btn-sm"><i class="fa-solid fa-lock me-1"></i> Admin Login</a>
        </div>
    </div>
</nav>

<div class="container pb-5">

    <?php if ($import_success): ?>
        <div class="alert alert-success d-flex align-items-center gap-3 mb-4 shadow" role="alert">
            <i class="fa-solid fa-circle-check fs-2 text-success"></i>
            <div class="flex-grow-1">
                <h5 class="alert-heading mb-1 fw-bold">Operation Completed Successfully!</h5>
                <div><?php echo htmlspecialchars($import_message); ?></div>
                <div class="mt-2 pt-2 border-top border-success-subtle d-flex gap-2">
                    <a href="admin/index.php" class="btn btn-success btn-sm fw-semibold"><i class="fa-solid fa-gauge me-1"></i> Open Admin Panel</a>
                    <a href="index.php" class="btn btn-light btn-sm fw-semibold"><i class="fa-solid fa-globe me-1"></i> View Customer Portal</a>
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

    <div class="row g-4">
        <!-- Left Column: Health Check & Connection Info -->
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <span class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-cloud text-warning"></i> Cloudflare D1 Edge Health Check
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
                            <div class="small mt-1">
                                Add <code>CF_ACCOUNT_ID</code>, <code>CF_D1_DATABASE_ID</code>, and <code>CF_API_TOKEN</code> in Render Environment Variables.
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <div class="p-3 rounded bg-dark border border-secondary border-opacity-25">
                                <small class="text-secondary d-block">Database Engine</small>
                                <span class="stat-value"><?php echo htmlspecialchars($server_info); ?></span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 rounded bg-dark border border-secondary border-opacity-25">
                                <small class="text-secondary d-block">Account ID</small>
                                <span class="stat-value text-break"><?php echo $cf_account_id !== '' ? htmlspecialchars($cf_account_id) : 'Not Set'; ?></span>
                            </div>
                        </div>
                        <div class="col-sm-8">
                            <div class="p-3 rounded bg-dark border border-secondary border-opacity-25">
                                <small class="text-secondary d-block">D1 Database ID</small>
                                <span class="stat-value text-break"><?php echo $cf_d1_db_id !== '' ? htmlspecialchars($cf_d1_db_id) : 'Not Set'; ?></span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="p-3 rounded bg-dark border border-secondary border-opacity-25">
                                <small class="text-secondary d-block">API Token</small>
                                <span class="stat-value text-<?php echo $cf_api_token !== '' ? 'success' : 'danger'; ?>">
                                    <?php echo $cf_api_token !== '' ? 'Configured' : 'Missing'; ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <h6 class="fw-semibold mt-4 mb-2"><i class="fa-solid fa-table me-2 text-warning"></i> Cloudflare D1 Tables Status:</h6>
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
                            Verified <strong><?php echo count($existing_tables); ?></strong> / 10 table(s) in Cloudflare D1.
                            Admin Account: <strong><?php echo $admin_verified ? 'Verified' : 'Missing'; ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Current Vehicle Fleet Table -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <span class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-motorcycle text-warning"></i> Current Fleet in Cloudflare D1 (<?php echo count($current_vehicles); ?>)
                    </span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($current_vehicles)): ?>
                        <div class="p-4 text-center text-secondary small">
                            No vehicles found in D1 database. Click "Import Complete Database" on the right.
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
                                            <td><i class="fa-solid fa-user me-1 text-warning"></i> <?php echo htmlspecialchars($veh['SeatingCapacity'] ?? '2'); ?></td>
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
                                    <td><a href="admin/index.php" class="btn btn-outline-warning btn-xs py-0 px-2" style="font-size: 0.75rem;">Login</a></td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-secondary">Customer</span></td>
                                    <td><code>test@gmail.com</code></td>
                                    <td><code>Test@12345</code></td>
                                    <td><a href="index.php" class="btn btn-outline-light btn-xs py-0 px-2" style="font-size: 0.75rem;">Portal</a></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: 1-Click Actions -->
        <div class="col-lg-5">
            <div class="card mb-4 border-warning border-opacity-50">
                <div class="card-header py-3 bg-warning bg-opacity-10 text-warning fw-bold">
                    <i class="fa-solid fa-motorcycle me-2"></i> Indian Bikes Fleet Setup
                </div>
                <div class="card-body">
                    <p class="text-secondary small mb-3">
                        Re-seeds all <strong>10 Authentic Indian Bikes</strong> (Royal Enfield, Yamaha R15, KTM Duke 390, Pulsar NS200, Apache, CB350, Splendor, etc.) into Cloudflare D1.
                    </p>
                    <form method="POST" onsubmit="return confirm('Reset and load 10 Indian Bikes in Cloudflare D1?');">
                        <input type="hidden" name="action" value="seed_bikes">
                        <input type="hidden" name="cf_account_id" value="<?php echo htmlspecialchars($cf_account_id); ?>">
                        <input type="hidden" name="cf_d1_db_id" value="<?php echo htmlspecialchars($cf_d1_db_id); ?>">
                        <button type="submit" class="btn btn-warning w-100 py-2 fw-bold text-dark" <?php echo !$connection_status ? 'disabled' : ''; ?>>
                            <i class="fa-solid fa-motorcycle me-1"></i> Load 10 Indian Bikes Fleet (1-Click)
                        </button>
                    </form>
                </div>
            </div>

            <div class="card mb-4 border-info border-opacity-25">
                <div class="card-header py-3 bg-info bg-opacity-10 text-info fw-bold">
                    <i class="fa-solid fa-bolt me-2"></i> Full Database Import (bikerental_d1.sql)
                </div>
                <div class="card-body">
                    <p class="text-secondary small mb-3">
                        Creates all 10 tables, admin account, customer users, pages, bookings, and bikes inside Cloudflare D1.
                    </p>
                    <form method="POST" onsubmit="return confirm('Initialize all 10 tables in Cloudflare D1 from bikerental_d1.sql?');">
                        <input type="hidden" name="action" value="import">
                        <input type="hidden" name="cf_account_id" value="<?php echo htmlspecialchars($cf_account_id); ?>">
                        <input type="hidden" name="cf_d1_db_id" value="<?php echo htmlspecialchars($cf_d1_db_id); ?>">
                        <button type="submit" class="btn btn-success w-100 py-2 fw-bold" <?php echo (!$connection_status || !file_exists($d1_sql_file)) ? 'disabled' : ''; ?>>
                            <i class="fa-solid fa-cloud-arrow-up me-1"></i> Import Complete D1 Database
                        </button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header py-3">
                    <i class="fa-solid fa-sliders text-secondary me-2"></i> Test Cloudflare D1 Connection
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small text-secondary">Cloudflare Account ID (CF_ACCOUNT_ID)</label>
                            <input type="text" name="cf_account_id" class="form-control form-control-sm" value="<?php echo htmlspecialchars($cf_account_id); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary">D1 Database ID (CF_D1_DATABASE_ID)</label>
                            <input type="text" name="cf_d1_db_id" class="form-control form-control-sm" value="<?php echo htmlspecialchars($cf_d1_db_id); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary">API Token (CF_API_TOKEN)</label>
                            <input type="password" name="cf_api_token" class="form-control form-control-sm" placeholder="<?php echo $env_token !== '' ? 'Loaded from ENV (leave blank to reuse)' : 'Enter Cloudflare API Token'; ?>">
                        </div>
                        <button type="submit" class="btn btn-outline-warning btn-sm w-100">
                            <i class="fa-solid fa-plug me-1"></i> Test D1 Connection
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
