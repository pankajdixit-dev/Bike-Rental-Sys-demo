<?php
// Prevent duplicate inclusion
if (!defined('DB_CONFIG_INITIALIZED')) {
    define('DB_CONFIG_INITIALIZED', true);

    // ==========================================
    // 1. Environment Variables & Defaults
    // ==========================================
    $db_host = getenv('DB_SERVER') ?: (getenv('DB_HOST') ?: 'localhost');
    $db_port = getenv('DB_PORT') ?: '3306';
    $db_user = getenv('DB_USERNAME') ?: (getenv('DB_USER') ?: 'root');
    $db_pass = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
    $db_name = getenv('DB_NAME') ?: 'bikerental';

    // Auto-detect SSL: Aiven MySQL enforces require_secure_transport=ON
    $db_ssl_env = getenv('DB_SSL');
    $is_aiven = (stripos($db_host, 'aivencloud.com') !== false);
    $use_ssl = ($db_ssl_env === 'true' || $db_ssl_env === '1' || ($db_ssl_env === null && $is_aiven));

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
        // Safe PHP 8.x: No function calls or dynamic expressions in property declarations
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
            // Safely initialize properties inside __construct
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
                // Use safe dummy to prevent fatal 'Call to a member function prepare() on null'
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

        // Safe query runner with null-checks and mysqli_result validation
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
    global $dbInstance, $dbh, $conn;
    $dbInstance = new DBConnection();
    $dbh = $dbInstance->dbh;
    $conn = $dbInstance->conn;
}
?>
