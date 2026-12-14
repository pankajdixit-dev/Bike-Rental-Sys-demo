<?php
// Prevent duplicate inclusion
if (!defined('DB_CONFIG_INITIALIZED')) {
    define('DB_CONFIG_INITIALIZED', true);

    // ==========================================
    // 1. Environment Variables & Defaults
    // ==========================================
    if (!function_exists('get_env_val')) {
        function get_env_val(string $key, string $default = ''): string {
            $val = getenv($key);
            if ($val !== false && $val !== '') return (string)$val;
            if (!empty($_ENV[$key])) return (string)$_ENV[$key];
            if (!empty($_SERVER[$key])) return (string)$_SERVER[$key];
            return $default;
        }
    }

    // Cloudflare D1 Credentials
    $cf_api_token = get_env_val('CF_API_TOKEN');
    $cf_account_id = get_env_val('CF_ACCOUNT_ID');
    $cf_d1_db_id = get_env_val('CF_D1_DATABASE_ID');
    $db_driver_env = strtolower(get_env_val('DB_DRIVER'));
    $use_d1 = ($db_driver_env === 'd1' || ($cf_api_token !== '' && $cf_account_id !== '' && $cf_d1_db_id !== ''));

    if (!defined('CF_API_TOKEN')) define('CF_API_TOKEN', $cf_api_token);
    if (!defined('CF_ACCOUNT_ID')) define('CF_ACCOUNT_ID', $cf_account_id);
    if (!defined('CF_D1_DATABASE_ID')) define('CF_D1_DATABASE_ID', $cf_d1_db_id);
    if (!defined('DB_DRIVER')) define('DB_DRIVER', $use_d1 ? 'd1' : 'mysql');

    // Legacy MySQL / Aiven Variables (Fallback only when D1 is not configured)
    $db_host = get_env_val('DB_SERVER', get_env_val('DB_HOST', 'localhost'));
    $db_port = get_env_val('DB_PORT', '3306');
    $db_user = get_env_val('DB_USERNAME', get_env_val('DB_USER', 'root'));
    $db_pass = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
    $db_name = get_env_val('DB_NAME', 'bikerental');

    // Auto-detect SSL: Aiven MySQL enforces require_secure_transport=ON
    $db_ssl_env = getenv('DB_SSL');
    $is_aiven = (stripos($db_host, 'aivencloud.com') !== false);
    $use_ssl = ($db_ssl_env === 'true' || $db_ssl_env === '1' || ($db_ssl_env === false && $is_aiven));

    // Define standard constants
    if (!defined('DB_HOST')) define('DB_HOST', $db_host);
    if (!defined('DB_SERVER')) define('DB_SERVER', $db_host);
    if (!defined('DB_PORT')) define('DB_PORT', (int)$db_port);
    if (!defined('DB_USER')) define('DB_USER', $db_user);
    if (!defined('DB_USERNAME')) define('DB_USERNAME', $db_user);
    if (!defined('DB_PASS')) define('DB_PASS', $db_pass);
    if (!defined('DB_PASSWORD')) define('DB_PASSWORD', $db_pass);
    if (!defined('DB_NAME')) define('DB_NAME', $db_name);
    if (!defined('DB_SSL')) define('DB_SSL', $use_ssl);

    // Base URL support
    $base_url = getenv('BASE_URL');
    if (!$base_url) {
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base_url = $proto . $host;
    }
    if (!defined('BASE_URL')) define('BASE_URL', rtrim($base_url, '/'));

    // ==========================================
    // 2. Safe Fallback Classes (Null-safe query & prepare)
    // ==========================================
    if (!class_exists('SafePDODummy')) {
        class SafePDOStatement {
            public function bindParam($param, &$var, $type = PDO::PARAM_STR, $maxLength = null, $driverOptions = null) { return true; }
            public function bindValue($param, $value, $type = PDO::PARAM_STR) { return true; }
            public function execute($params = null) { return false; }
            public function fetchAll($mode = PDO::FETCH_OBJ, ...$args) { return []; }
            public function fetch($mode = PDO::FETCH_OBJ, ...$args) { return false; }
            public function fetchColumn($col = 0) { return false; }
            public function rowCount() { return 0; }
        }

        class SafePDODummy {
            public function prepare($sql, $options = []) { return new SafePDOStatement(); }
            public function query($sql, ...$args) { return new SafePDOStatement(); }
            public function exec($sql) { return 0; }
            public function lastInsertId($name = null) { return 0; }
            public function beginTransaction() { return true; }
            public function commit() { return true; }
            public function rollBack() { return true; }
            public function inTransaction() { return false; }
            public function getAttribute($attr) { return null; }
            public function setAttribute($attr, $val) { return true; }
        }
    }

    // ==========================================
    // 3. Database Connection Class (PHP 8.x Compatible)
    // ==========================================
    class DBConnection {
        private $host;
        private $port;
        private $user;
        private $pass;
        private $dbname;
        private $ssl;
        
        public $dbh = null;    // PDO instance
        public $conn = null;   // MySQLi instance
        public $error = null;
        public $is_connected = false;

        public function __construct() {
            $this->host = DB_HOST;
            $this->port = (int)DB_PORT;
            $this->user = DB_USER;
            $this->pass = DB_PASS;
            $this->dbname = DB_NAME;
            $this->ssl = DB_SSL;

            $this->connect();
        }

        private function connect() {
            // A) PDO Connection with Aiven SSL and Custom Port Support
            try {
                $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4";
                $pdo_options = [
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8mb4'",
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
                    PDO::ATTR_TIMEOUT => 5
                ];

                if ($this->ssl) {
                    $pdo_options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
                }

                $this->dbh = new PDO($dsn, $this->user, $this->pass, $pdo_options);
                $this->is_connected = true;
            } catch (PDOException $e) {
                $this->error = $e->getMessage();
                $this->dbh = new SafePDODummy();
                $this->is_connected = false;
            }

            // B) MySQLi Connection with MYSQLI_CLIENT_SSL & 5-digit port
            try {
                $this->conn = mysqli_init();
                if ($this->conn) {
                    $this->conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
                    if ($this->ssl) {
                        $this->conn->ssl_set(NULL, NULL, NULL, NULL, NULL);
                        $this->conn->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
                        @$this->conn->real_connect($this->host, $this->user, $this->pass, $this->dbname, $this->port, NULL, MYSQLI_CLIENT_SSL);
                    } else {
                        @$this->conn->real_connect($this->host, $this->user, $this->pass, $this->dbname, $this->port);
                    }

                    if ($this->conn->connect_errno) {
                        $this->conn = null;
                    } else {
                        $this->conn->set_charset('utf8mb4');
                    }
                }
            } catch (Throwable $e) {
                $this->conn = null;
            }
        }

        public function safe_query($sql) {
            if (!$this->conn) return null;
            $res = @$this->conn->query($sql);
            if ($res && $res instanceof mysqli_result) {
                return $res;
            }
            return null;
        }
    }

    // Initialize global instances
    global $dbInstance, $dbh, $conn, $d1Client;
    $d1Client = null;

    if (DB_DRIVER === 'd1') {
        require_once __DIR__ . '/d1.php';
        $d1Client = new CloudflareD1Client(CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN);

        if ($d1Client->isConfigured()) {
            $dbh = new D1PDO($d1Client);
            $conn = new D1MySQLi($d1Client);
            $dbInstance = (object)[
                'dbh' => $dbh,
                'conn' => $conn,
                'is_connected' => true,
                'error' => null,
                'driver' => 'd1'
            ];

            // Bootstrap D1 once per container boot if database is empty
            $init_flag = rtrim(sys_get_temp_dir(), '/\\') . '/.bikerental_d1_init_' . md5(CF_D1_DATABASE_ID);
            if (!file_exists($init_flag)) {
                try {
                    $chk = @$dbh->query("SELECT COUNT(*) FROM tblvehicles");
                    $cnt = ($chk && $chk->rowCount() > 0) ? (int)$chk->fetchColumn() : 0;
                    if ($cnt === 0) {
                        $d1_sql_path = dirname(__DIR__) . '/sqlfile/bikerental_d1.sql';
                        if (file_exists($d1_sql_path)) {
                            $d1Client->execute(file_get_contents($d1_sql_path));
                        }
                    }
                    @file_put_contents($init_flag, date('c'));
                } catch (Throwable $ignore) {}
            }
        } else {
            $dbh = new SafePDODummy();
            $conn = null;
            $dbInstance = (object)[
                'dbh' => $dbh,
                'conn' => null,
                'is_connected' => false,
                'error' => 'Cloudflare D1 environment variables missing.',
                'driver' => 'd1'
            ];
        }
    } else {
        $dbInstance = new DBConnection();
        $dbh = $dbInstance->dbh;
        $conn = $dbInstance->conn;

        // ==========================================
        // 4. Automatic Indian Bikes Fleet Sync (MySQL Auto-Heal)
        // ==========================================
        if ($dbh && !($dbh instanceof SafePDODummy)) {
            try {
                // Check if cars exist or if Indian bikes are missing
                $chk_stmt = @$dbh->query("SELECT id FROM tblvehicles WHERE VehiclesTitle LIKE '%Wagon%' OR VehiclesTitle LIKE '%Fortuner%' OR VehiclesTitle LIKE '%Brezza%' OR VehiclesTitle LIKE '%BMW%' OR VehiclesTitle LIKE '%Audi%' OR VehiclesTitle LIKE '%Nissan%' OR SeatingCapacity > 2 LIMIT 1");
                $has_cars = ($chk_stmt && $chk_stmt->rowCount() > 0);

                $cnt_stmt = @$dbh->query("SELECT COUNT(*) FROM tblvehicles");
                $total_cnt = $cnt_stmt ? (int)$cnt_stmt->fetchColumn() : 0;

                if ($has_cars || $total_cnt < 10) {
                    $dbh->exec("SET FOREIGN_KEY_CHECKS = 0;");
                    $dbh->exec("TRUNCATE TABLE tblbrands;");
                    $dbh->exec("TRUNCATE TABLE tblvehicles;");

                    $dbh->exec("INSERT INTO `tblbrands` (`id`, `BrandName`) VALUES
                        (1, 'Royal Enfield'),
                        (2, 'Yamaha'),
                        (3, 'KTM'),
                        (4, 'Bajaj'),
                        (5, 'TVS'),
                        (6, 'Honda'),
                        (7, 'Hero'),
                        (8, 'Suzuki'),
                        (9, 'Jawa'),
                        (10, 'Kawasaki');");

                    $dbh->exec("INSERT INTO `tblvehicles` (`id`, `VehiclesTitle`, `VehiclesBrand`, `VehiclesOverview`, `PricePerDay`, `FuelType`, `ModelYear`, `SeatingCapacity`, `Vimage1`, `Vimage2`, `Vimage3`, `Vimage4`, `Vimage5`, `AirConditioner`, `PowerDoorLocks`, `AntiLockBrakingSystem`, `BrakeAssist`, `PowerSteering`, `DriverAirbag`, `PassengerAirbag`, `PowerWindows`, `CDPlayer`, `CentralLocking`, `CrashSensor`, `LeatherSeats`) VALUES
                        (1, 'Classic 350', 1, 'The Royal Enfield Classic 350 is a timeless cruiser motorcycle featuring a 349cc air-oil cooled J-series engine, smooth torque, iconic thump, dual-channel ABS, and supreme riding comfort for both city commutes and long highway tours.', 900, 'Petrol', 2023, 2, 'bike_enfield350.jpg', 'bike_enfield350.jpg', 'bike_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1),
                        (2, 'YZF R15 V4', 2, 'The Yamaha YZF R15 V4 is a track-bred supersport machine powered by a 155cc liquid-cooled engine with Variable Valve Actuation (VVA), Assist and Slipper Clutch, Quick Shifter, and aerodynamic fairing designed for exhilarating riding.', 850, 'Petrol', 2023, 2, 'bike_r15v4.jpg', 'bike_r15v4.jpg', 'bikes_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1),
                        (3, 'Duke 390', 3, 'The KTM 390 Duke breathes pure adrenaline with a punchy 398cc single-cylinder engine, trellis frame, WP Apex suspension, cornering ABS, and Supermoto mode engineered for high performance on twists and city tracks.', 1200, 'Petrol', 2024, 2, 'bike_duke390.jpg', 'bike_duke390.jpg', 'featured-img-3000.jpg', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1),
                        (4, 'Pulsar NS200', 4, 'The Bajaj Pulsar NS200 is an aggressive streetfighter equipped with a 199.5cc triple-spark 4-valve DTS-i engine, perimeter frame, dual-channel ABS, and muscular road presence built for pure speed and street agility.', 600, 'Petrol', 2023, 2, 'bike_pulsarns200.jpg', 'bike_pulsarns200.jpg', 'bike_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1),
                        (5, 'Apache RTR 160 4V', 5, 'The TVS Apache RTR 160 4V delivers race-tuned fuel injection (RT-Fi) with multiple ride modes (Urban, Rain, Sport), Glide Through Technology (GTT), LED headlamp, and sharp racing dynamics for daily city commute.', 500, 'Petrol', 2023, 2, 'bike_apachertr160.jpg', 'bike_apachertr160.jpg', 'backbikes.jpg', 'front-image.jpg', 'bike_755x430.png', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1),
                        (6, 'CB350 Hness', 6, 'The Honda CB350 Hness combines classic retro charm with Japanese refinement, featuring a 348cc engine with Honda Selectable Torque Control (HSTC), assist slipper clutch, dual-channel ABS, and a rich, throaty exhaust note.', 800, 'Petrol', 2023, 2, 'bike_hondacb350.jpg', 'bike_hondacb350.jpg', 'front-image.jpg', 'backbikes.jpg', 'bike_755x430.png', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1),
                        (7, 'Splendor Plus XTEC', 7, 'The Hero Splendor Plus XTEC is India most loved, ultra-reliable commuter motorcycle, delivering class-leading mileage (70+ kmpl), digital console with Bluetooth, i3S technology, and utmost economy for day-to-day rides.', 350, 'Petrol', 2023, 2, 'bike_splendorplus.jpg', 'bike_splendorplus.jpg', 'bike_755x430.png', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1),
                        (8, 'Gixxer SF 250', 8, 'The Suzuki Gixxer SF 250 features the innovative Suzuki Oil Cooling System (SOCS) with a 249cc fuel-injected engine, aerodynamic clip-on styling, dual-channel ABS, and comfortable sport touring ergonomics.', 750, 'Petrol', 2023, 2, 'bike_gixxersf250.jpg', 'bike_gixxersf250.jpg', 'featured-img-300.jpg', 'front-image.jpg', 'bikes_755x430.png', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1),
                        (9, '42 Bobber', 9, 'The Jawa 42 Bobber is an eye-catching modern-classic factory custom motorcycle featuring a chopped rear fender, floating single seat, bar-end mirrors, 334cc liquid-cooled engine, and a low-slung, head-turning posture.', 950, 'Petrol', 2023, 1, 'bike_jawa42.jpg', 'bike_jawa42.jpg', 'bike_jawa42.jpg', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1),
                        (10, 'Ninja 300', 10, 'The Kawasaki Ninja 300 is a legendary twin-cylinder supersport motorcycle delivering silky-smooth high-RPM power delivery, Assist and Slipper clutch, race-derived chassis, and razor-sharp highway performance.', 1400, 'Petrol', 2023, 2, 'bike_ninja300.jpg', 'bike_ninja300.jpg', 'bike_ninja300.jpg', 'front-image.jpg', 'backbikes.jpg', 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1);");

                    $dbh->exec("SET FOREIGN_KEY_CHECKS = 1;");
                }

                @$dbh->exec("UPDATE tblcontactusinfo SET EmailId='pankaj.dixit9070@gmail.com', ContactNo='8962121111' WHERE id=1;");
                @$dbh->exec("UPDATE tblpages SET detail='Welcome to Online Bike Rental Portal. We offer a varied and premium fleet of well-maintained Indian motorcycles and scooters, ranging from iconic cruisers like Royal Enfield Classic 350 to high-performance supersport machines like Yamaha R15 V4, KTM Duke 390, and reliable daily commuters like Hero Splendor and Bajaj Pulsar. Every bike in our fleet undergoes strict safety inspections and routine servicing before handover. Our mission is to provide affordable, transparent, and hassle-free self-drive bike rental solutions across India for daily commuters, weekend travelers, and motorcycle enthusiasts.' WHERE type='aboutus';");

                @$dbh->exec("CREATE TABLE IF NOT EXISTS `admin` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `UserName` varchar(100) NOT NULL,
                    `Password` varchar(128) NOT NULL,
                    `updationDate` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

                $chk_admin = @$dbh->query("SELECT id FROM admin WHERE UserName='admin' LIMIT 1");
                if (!$chk_admin || $chk_admin->rowCount() == 0) {
                    @$dbh->exec("INSERT INTO `admin` (`id`, `UserName`, `Password`) VALUES (1, 'admin', '5c428d8875d2948607f3e3fe134d71b4');");
                }

                @$dbh->exec("CREATE TABLE IF NOT EXISTS `tblusers` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `FullName` varchar(120) DEFAULT NULL,
                    `EmailId` varchar(100) DEFAULT NULL,
                    `Password` varchar(100) DEFAULT NULL,
                    `ContactNo` char(15) DEFAULT NULL,
                    `dob` varchar(100) DEFAULT NULL,
                    `Address` varchar(255) DEFAULT NULL,
                    `City` varchar(100) DEFAULT NULL,
                    `Country` varchar(100) DEFAULT NULL,
                    `RegDate` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                    `UpdationDate` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

                $chk_user = @$dbh->query("SELECT id FROM tblusers WHERE EmailId='test@gmail.com' LIMIT 1");
                if (!$chk_user || $chk_user->rowCount() == 0) {
                    @$dbh->exec("INSERT INTO `tblusers` (`FullName`, `EmailId`, `Password`, `ContactNo`) VALUES
                        ('Test Customer', 'test@gmail.com', '5c428d8875d2948607f3e3fe134d71b4', '8962121111'),
                        ('Pankaj Dixit', 'pankaj.dixit9070@gmail.com', '5c428d8875d2948607f3e3fe134d71b4', '8962121111'),
                        ('Demo User', 'demo@gmail.com', '5c428d8875d2948607f3e3fe134d71b4', '8962121111');");
                }
            } catch (Throwable $ignore) {
                // Failsafe
            }
        }
    }
}

// ==========================================
// 5. Intelligent Indian Bike Sanitizer / Fallback
// ==========================================
if (!function_exists('sanitize_bike_item')) {
    function sanitize_bike_item($result) {
        if (!$result) return $result;
        
        $bike_images = [
            1 => 'bike_enfield350.jpg',
            2 => 'bike_r15v4.jpg',
            3 => 'bike_duke390.jpg',
            4 => 'bike_pulsarns200.jpg',
            5 => 'bike_apachertr160.jpg',
            6 => 'bike_hondacb350.jpg',
            7 => 'bike_splendorplus.jpg',
            8 => 'bike_gixxersf250.jpg',
            9 => 'bike_jawa42.jpg',
            10 => 'bike_ninja300.jpg'
        ];

        $title_lower = strtolower(($result->VehiclesTitle ?? '') . ' ' . ($result->BrandName ?? ''));
        
        // If database still contains car names, map them cleanly to Indian Bikes
        if (str_contains($title_lower, 'wagon') || str_contains($title_lower, 'maruti') || ($result->id == 1 && str_contains($result->VehiclesTitle, 'Wagon'))) {
            $result->BrandName = 'Royal Enfield';
            $result->VehiclesTitle = 'Classic 350';
            $result->PricePerDay = 900;
            $result->SeatingCapacity = 2;
            $result->Vimage1 = 'bike_enfield350.jpg';
        } elseif (str_contains($title_lower, 'bmw') || ($result->id == 2 && str_contains($result->VehiclesTitle, 'BMW'))) {
            $result->BrandName = 'Yamaha';
            $result->VehiclesTitle = 'YZF R15 V4';
            $result->PricePerDay = 850;
            $result->SeatingCapacity = 2;
            $result->Vimage1 = 'bike_r15v4.jpg';
        } elseif (str_contains($title_lower, 'audi') || ($result->id == 3 && str_contains($result->VehiclesTitle, 'Audi'))) {
            $result->BrandName = 'KTM';
            $result->VehiclesTitle = 'Duke 390';
            $result->PricePerDay = 1200;
            $result->SeatingCapacity = 2;
            $result->Vimage1 = 'bike_duke390.jpg';
        } elseif (str_contains($title_lower, 'kicks') || ($result->id == 4 && str_contains($result->VehiclesTitle, 'Kicks'))) {
            $result->BrandName = 'Bajaj';
            $result->VehiclesTitle = 'Pulsar NS200';
            $result->PricePerDay = 600;
            $result->SeatingCapacity = 2;
            $result->Vimage1 = 'bike_pulsarns200.jpg';
        } elseif (str_contains($title_lower, 'gt-r') || str_contains($title_lower, 'gtr') || ($result->id == 5 && str_contains($result->VehiclesTitle, 'GT-R'))) {
            $result->BrandName = 'TVS';
            $result->VehiclesTitle = 'Apache RTR 160 4V';
            $result->PricePerDay = 500;
            $result->SeatingCapacity = 2;
            $result->Vimage1 = 'bike_apachertr160.jpg';
        } elseif (str_contains($title_lower, 'sunny') || ($result->id == 6 && str_contains($result->VehiclesTitle, 'Sunny'))) {
            $result->BrandName = 'Honda';
            $result->VehiclesTitle = 'CB350 Hness';
            $result->PricePerDay = 800;
            $result->SeatingCapacity = 2;
            $result->Vimage1 = 'bike_hondacb350.jpg';
        } elseif (str_contains($title_lower, 'fortuner') || str_contains($title_lower, 'toyota') || ($result->id == 7 && str_contains($result->VehiclesTitle, 'Fortuner'))) {
            $result->BrandName = 'Hero';
            $result->VehiclesTitle = 'Splendor Plus XTEC';
            $result->PricePerDay = 350;
            $result->SeatingCapacity = 2;
            $result->Vimage1 = 'bike_splendorplus.jpg';
        } elseif (str_contains($title_lower, 'brezza') || str_contains($title_lower, 'vitara') || ($result->id == 8 && str_contains($result->VehiclesTitle, 'Brezza'))) {
            $result->BrandName = 'Suzuki';
            $result->VehiclesTitle = 'Gixxer SF 250';
            $result->PricePerDay = 750;
            $result->SeatingCapacity = 2;
            $result->Vimage1 = 'bike_gixxersf250.jpg';
        }

        // Enforce 2 seats (1 seat for Bobber)
        if (str_contains(strtolower($result->VehiclesTitle), 'bobber')) {
            $result->SeatingCapacity = 1;
        } elseif ((int)$result->SeatingCapacity > 2 || (int)$result->SeatingCapacity == 0) {
            $result->SeatingCapacity = 2;
        }

        // Enforce valid unique bike photo
        $id_num = (int)($result->id ?? 1);
        $id_mod = ($id_num % 10) ?: 10;
        $expected_photo = $bike_images[$id_mod] ?? 'bike_enfield350.jpg';

        $img_file = trim($result->Vimage1 ?? '');
        $img_path = __DIR__ . '/../admin/img/vehicleimages/' . $img_file;
        if (empty($img_file) || !file_exists($img_path) || str_contains($img_file, 'wagon') || str_contains($img_file, 'bmw') || str_contains($img_file, 'front-image') || str_contains($img_file, 'bike_755x430.png')) {
            $result->Vimage1 = $expected_photo;
        }

        return $result;
    }
}
?>
