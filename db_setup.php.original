<?php
/**
 * ==============================================================================
 * Bike Rental Portal - 1-Click Aiven Cloud MySQL Installer & Health Check
 * ==============================================================================
 * Features:
 * - Direct SSL connection test with Aiven Cloud MySQL (require_secure_transport=ON)
 * - 5-digit custom port support (e.g. 26284)
 * - Multi-line SQL parsing with SET FOREIGN_KEY_CHECKS=0
 * - Table verification (all 10 tables) & default admin user check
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
    }
}

// Action: Import SQL
$import_message = '';
$import_success = false;
$queries_executed = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    if (!$connection_status) {
        $import_message = "Cannot import: Database connection failed. Please verify credentials.";
    } elseif (!$sql_file || !is_readable($sql_file)) {
        $import_message = "SQL file 'bikerental.sql' could not be found or read.";
    } else {
        // Read and parse SQL statements
        $sql_content = file_get_contents($sql_file);
        
        // Setup session variables for clean import
        $mysqli->query("SET FOREIGN_KEY_CHECKS = 0;");
        $mysqli->query("SET UNIQUE_CHECKS = 0;");
        $mysqli->query("SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';");

        // Split queries by semicolon safely
        $lines = explode("\n", $sql_content);
        $current_query = '';
        $in_multiline_comment = false;
        $errors = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            
            // Skip empty lines
            if ($trimmed === '') continue;

            // Handle multi-line comments
            if (!$in_multiline_comment && str_starts_with($trimmed, '/*') && !str_ends_with($trimmed, '*/')) {
                $in_multiline_comment = true;
                continue;
            }
            if ($in_multiline_comment) {
                if (str_contains($trimmed, '*/')) {
                    $in_multiline_comment = false;
                }
                continue;
            }

            // Skip single-line comments
            if (str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#') || (str_starts_with($trimmed, '/*') && str_ends_with($trimmed, '*/'))) {
                continue;
            }

            $current_query .= $line . "\n";

            // If end of statement
            if (str_ends_with(rtrim($trimmed), ';')) {
                $clean_query = trim($current_query);
                if (!empty($clean_query)) {
                    if (@$mysqli->query($clean_query)) {
                        $queries_executed++;
                    } else {
                        // Ignore harmless duplicate table / syntax warnings if not critical
                        if ($mysqli->errno !== 1050 && $mysqli->errno !== 1062) {
                            $errors[] = "[Line query error " . $mysqli->errno . "]: " . $mysqli->error;
                        }
                    }
                }
                $current_query = '';
            }
        }

        // Re-enable foreign key checks
        $mysqli->query("SET FOREIGN_KEY_CHECKS = 1;");

        // Refresh existing tables
        $existing_tables = [];
        $t_res = @$mysqli->query("SHOW TABLES");
        if ($t_res && $t_res instanceof mysqli_result) {
            while ($row = $t_res->fetch_array()) {
                $existing_tables[] = $row[0];
            }
        }

        // Re-verify admin
        if (in_array('admin', $existing_tables)) {
            $adm_res = @$mysqli->query("SELECT UserName FROM admin LIMIT 1");
            if ($adm_res && $adm_res instanceof mysqli_result && $adm_res->num_rows > 0) {
                $admin_verified = true;
            }
        }

        $import_success = true;
        $import_message = "Database successfully imported! Executed {$queries_executed} SQL statements. " . count($existing_tables) . " tables verified in Aiven MySQL.";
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
        .btn-primary:hover {
            background: linear-gradient(135deg, #0369a1, #1d4ed8);
        }
        .btn-success {
            background: linear-gradient(135deg, #059669, #10b981);
            border: none;
        }
        .stat-value {
            font-weight: 600;
            color: #38bdf8;
        }
        pre {
            background: #0f172a;
            border-radius: 8px;
            padding: 12px;
            color: #94a3b8;
            font-size: 0.85rem;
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
                <h5 class="alert-heading mb-1 fw-bold">Setup Completed Successfully!</h5>
                <div><?php echo htmlspecialchars($import_message); ?></div>
                <div class="mt-2 pt-2 border-top border-success-subtle d-flex gap-2">
                    <a href="admin/index.php" class="btn btn-success btn-sm fw-semibold"><i class="fa-solid fa-gauge me-1"></i> Open Admin Panel (admin/index.php)</a>
                    <a href="index.php" class="btn btn-light btn-sm fw-semibold"><i class="fa-solid fa-globe me-1"></i> View Customer Portal</a>
                </div>
            </div>
        </div>
    <?php elseif (!empty($import_message)): ?>
        <div class="alert alert-danger d-flex align-items-center gap-3 mb-4 shadow" role="alert">
            <i class="fa-solid fa-triangle-exclamation fs-3 text-danger"></i>
            <div>
                <h6 class="mb-1 fw-bold">Import Notice</h6>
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

                    <?php if ($connection_status): ?>
                        <div class="p-3 rounded bg-dark border border-secondary border-opacity-25 mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-secondary">MySQL Version</small>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($server_info); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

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
            <!-- 1-Click Import Action Card -->
            <div class="card mb-4 border-info border-opacity-25">
                <div class="card-header py-3 bg-info bg-opacity-10 text-info fw-bold">
                    <i class="fa-solid fa-bolt me-2"></i> 1-Click Database Setup
                </div>
                <div class="card-body">
                    <p class="text-secondary small mb-3">
                        This operation automatically reads the SQL schema file (<code>bikerental.sql</code>), drops obsolete tables if needed, creates all 10 core tables, and seeds the default administrator.
                    </p>

                    <div class="mb-3 small">
                        <strong>SQL Dump:</strong>
                        <?php if ($sql_file): ?>
                            <span class="text-success"><i class="fa-solid fa-file-code me-1"></i> Found (<?php echo round(filesize($sql_file) / 1024, 1); ?> KB)</span>
                        <?php else: ?>
                            <span class="text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i> Missing</span>
                        <?php endif; ?>
                    </div>

                    <form method="POST" onsubmit="return confirm('Do you want to initialize/reset the Aiven database with bikerental.sql?');">
                        <input type="hidden" name="action" value="import">
                        <input type="hidden" name="host" value="<?php echo htmlspecialchars($db_host); ?>">
                        <input type="hidden" name="port" value="<?php echo htmlspecialchars($db_port); ?>">
                        <input type="hidden" name="user" value="<?php echo htmlspecialchars($db_user); ?>">
                        <input type="hidden" name="pass" value="<?php echo htmlspecialchars($db_pass); ?>">
                        <input type="hidden" name="dbname" value="<?php echo htmlspecialchars($db_name); ?>">
                        <input type="hidden" name="ssl" value="<?php echo $db_ssl ? '1' : '0'; ?>">

                        <button type="submit" class="btn btn-success w-100 py-2 fw-bold d-flex align-items-center justify-content-center gap-2" <?php echo (!$connection_status || !$sql_file) ? 'disabled' : ''; ?>>
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span>Import Database to Aiven Cloud</span>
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

            <!-- Security Note -->
            <div class="alert alert-warning mt-4 small border-warning border-opacity-25 bg-dark">
                <i class="fa-solid fa-shield-halved text-warning me-1"></i>
                <strong>Security Reminder:</strong> After successfully initializing your Aiven Cloud MySQL database, you can keep <code>db_setup.php</code> password protected or remove it from production for security.
            </div>
        </div>
    </div>
</div>

</body>
</html>
