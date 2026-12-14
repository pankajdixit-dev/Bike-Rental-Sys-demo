<?php
/**
 * ==============================================================================
 * Cloudflare D1 (SQLite) REST API Adapter for PDO & MySQLi Compatibility
 * ==============================================================================
 * Provides drop-in replacements (D1PDO, D1PDOStatement, D1MySQLi) so the entire
 * Bike Rental Portal works seamlessly against Cloudflare D1 via HTTPS REST API
 * without changing application queries across 25+ PHP files.
 * ==============================================================================
 */

if (!class_exists('CloudflareD1Client')) {

    class CloudflareD1Client
    {
        private string $accountId;
        private string $databaseId;
        private string $apiToken;
        public ?string $lastError = null;
        public float $lastLatencyMs = 0.0;
        public string $serverInfo = 'Cloudflare D1 (SQLite Edge)';

        public function __construct(string $accountId, string $databaseId, string $apiToken)
        {
            $this->accountId = trim($accountId);
            $this->databaseId = trim($databaseId);
            $this->apiToken = trim($apiToken);
        }

        public function isConfigured(): bool
        {
            return $this->accountId !== '' && $this->databaseId !== '' && $this->apiToken !== '';
        }

        /**
         * Execute SQL against Cloudflare D1 REST API.
         * Returns ['success' => bool, 'results' => array, 'meta' => array, 'error' => ?string]
         */
        public function execute(string $sql, array $params = []): array
        {
            $this->lastError = null;
            if (!$this->isConfigured()) {
                $this->lastError = 'Cloudflare D1 credentials are not configured.';
                return ['success' => false, 'results' => [], 'meta' => [], 'error' => $this->lastError];
            }

            $url = "https://api.cloudflare.com/client/v4/accounts/{$this->accountId}/d1/database/{$this->databaseId}/query";
            $payloadData = ['sql' => $sql];
            if (!empty($params)) {
                $payloadData['params'] = array_values($params);
            }
            $jsonBody = json_encode($payloadData, JSON_UNESCAPED_UNICODE);

            $start = microtime(true);
            $rawResponse = null;
            $httpCode = 0;
            $transportErr = null;

            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $jsonBody,
                    CURLOPT_HTTPHEADER => [
                        'Authorization: Bearer ' . $this->apiToken,
                        'Content-Type: application/json',
                        'User-Agent: BikeRentalPortal-D1/1.0',
                    ],
                    CURLOPT_TIMEOUT => 20,
                    CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_SSL_VERIFYPEER => true,
                ]);
                $rawResponse = curl_exec($ch);
                $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                if ($rawResponse === false) {
                    $transportErr = curl_error($ch);
                }
                curl_close($ch);
            } else {
                $ctx = stream_context_create([
                    'http' => [
                        'method' => 'POST',
                        'header' => "Authorization: Bearer {$this->apiToken}\r\nContent-Type: application/json\r\nUser-Agent: BikeRentalPortal-D1/1.0\r\n",
                        'content' => $jsonBody,
                        'timeout' => 20,
                        'ignore_errors' => true,
                    ],
                ]);
                $rawResponse = @file_get_contents($url, false, $ctx);
                if ($rawResponse === false) {
                    $transportErr = 'HTTP stream request to Cloudflare D1 failed.';
                }
            }

            $this->lastLatencyMs = round((microtime(true) - $start) * 1000, 2);

            if ($rawResponse === false || $rawResponse === null) {
                $this->lastError = $transportErr ?: 'Failed to reach Cloudflare D1 API.';
                return ['success' => false, 'results' => [], 'meta' => [], 'error' => $this->lastError];
            }

            $decoded = json_decode($rawResponse, true);
            if (!is_array($decoded)) {
                $this->lastError = "Invalid JSON response from Cloudflare D1 (HTTP {$httpCode}).";
                return ['success' => false, 'results' => [], 'meta' => [], 'error' => $this->lastError];
            }

            if (empty($decoded['success'])) {
                $errMsgs = [];
                if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
                    foreach ($decoded['errors'] as $err) {
                        $errMsgs[] = $err['message'] ?? json_encode($err);
                    }
                }
                $this->lastError = !empty($errMsgs) ? implode('; ', $errMsgs) : "Cloudflare D1 error (HTTP {$httpCode}).";
                return ['success' => false, 'results' => [], 'meta' => [], 'error' => $this->lastError];
            }

            $resultsList = $decoded['result'] ?? [];
            $lastStmt = !empty($resultsList) ? end($resultsList) : [];
            return [
                'success' => true,
                'results' => $lastStmt['results'] ?? [],
                'meta' => $lastStmt['meta'] ?? [],
                'all_results' => $resultsList,
                'error' => null,
            ];
        }
    }

    class D1SqlHelper
    {
        /**
         * Normalize minor MySQL idioms to SQLite/D1 compatible SQL.
         * Returns null if statement is a MySQL-only session directive to skip.
         */
        public static function normalize(string $sql): ?string
        {
            $trimmed = trim($sql);
            if ($trimmed === '') {
                return null;
            }

            // Skip MySQL-only session directives
            if (preg_match('/^SET\s+(FOREIGN_KEY_CHECKS|UNIQUE_CHECKS|SQL_MODE|NAMES|time_zone|CHARACTER_SET_CLIENT|CHARACTER_SET_RESULTS|COLLATION_CONNECTION)/i', $trimmed)) {
                return null;
            }

            // Translate SHOW TABLES
            if (preg_match('/^SHOW\s+TABLES\s*;?$/i', $trimmed)) {
                return "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name != '_cf_KV' ORDER BY name";
            }

            // Translate TRUNCATE TABLE tbl
            if (preg_match('/^TRUNCATE\s+(?:TABLE\s+)?`?([a-zA-Z0-9_]+)`?\s*;?$/i', $trimmed, $m)) {
                return "DELETE FROM `{$m[1]}`";
            }

            // Replace NOW() outside quotes with CURRENT_TIMESTAMP
            $normalized = self::replaceOutsideQuotes($trimmed, function (string $segment): string {
                return preg_replace('/\bNOW\s*\(\s*\)/i', 'CURRENT_TIMESTAMP', $segment);
            });

            return $normalized;
        }

        /**
         * Convert named PDO placeholders (:name) into positional ? placeholders
         * while ignoring quoted string literals, and build ordered positional params.
         */
        public static function convertNamedParams(string $sql, array $boundValues): array
        {
            $outSql = '';
            $positionalParams = [];
            $len = strlen($sql);
            $i = 0;
            $inSingleQuote = false;
            $inDoubleQuote = false;

            while ($i < $len) {
                $ch = $sql[$i];

                if ($inSingleQuote) {
                    $outSql .= $ch;
                    if ($ch === '\\' && $i + 1 < $len) {
                        $outSql .= $sql[$i + 1];
                        $i += 2;
                        continue;
                    }
                    if ($ch === "'") {
                        if ($i + 1 < $len && $sql[$i + 1] === "'") {
                            $outSql .= "'";
                            $i += 2;
                            continue;
                        }
                        $inSingleQuote = false;
                    }
                    $i++;
                    continue;
                }

                if ($inDoubleQuote) {
                    $outSql .= $ch;
                    if ($ch === '"') {
                        $inDoubleQuote = false;
                    }
                    $i++;
                    continue;
                }

                if ($ch === "'") {
                    $inSingleQuote = true;
                    $outSql .= $ch;
                    $i++;
                    continue;
                }

                if ($ch === '"') {
                    $inDoubleQuote = true;
                    $outSql .= $ch;
                    $i++;
                    continue;
                }

                if ($ch === ':' && $i + 1 < $len && preg_match('/[a-zA-Z_]/', $sql[$i + 1])) {
                    $j = $i + 1;
                    while ($j < $len && preg_match('/[a-zA-Z0-9_]/', $sql[$j])) {
                        $j++;
                    }
                    $name = substr($sql, $i + 1, $j - $i - 1);
                    $outSql .= '?';
                    $positionalParams[] = array_key_exists($name, $boundValues) ? $boundValues[$name] : null;
                    $i = $j;
                    continue;
                }

                $outSql .= $ch;
                $i++;
            }

            return [$outSql, $positionalParams];
        }

        private static function replaceOutsideQuotes(string $sql, callable $callback): string
        {
            $result = '';
            $buffer = '';
            $len = strlen($sql);
            $i = 0;
            $inSingle = false;

            while ($i < $len) {
                $ch = $sql[$i];
                if ($inSingle) {
                    $result .= $ch;
                    if ($ch === '\\' && $i + 1 < $len) {
                        $result .= $sql[$i + 1];
                        $i += 2;
                        continue;
                    }
                    if ($ch === "'") {
                        if ($i + 1 < $len && $sql[$i + 1] === "'") {
                            $result .= "'";
                            $i += 2;
                            continue;
                        }
                        $inSingle = false;
                    }
                    $i++;
                } else {
                    if ($ch === "'") {
                        if ($buffer !== '') {
                            $result .= $callback($buffer);
                            $buffer = '';
                        }
                        $inSingle = true;
                        $result .= $ch;
                        $i++;
                    } else {
                        $buffer .= $ch;
                        $i++;
                    }
                }
            }
            if ($buffer !== '') {
                $result .= $callback($buffer);
            }
            return $result;
        }
    }

    class D1PDOStatement
    {
        private D1PDO $pdo;
        private CloudflareD1Client $client;
        private string $sql;
        private array $boundRefs = [];
        private array $boundVals = [];
        private array $boundTypes = [];
        private array $rows = [];
        private array $meta = [];
        private int $cursor = 0;
        private bool $isSelect = false;
        private ?string $error = null;

        public function __construct(D1PDO $pdo, CloudflareD1Client $client, string $sql)
        {
            $this->pdo = $pdo;
            $this->client = $client;
            $this->sql = $sql;
            $this->isSelect = (bool)preg_match('/^\s*(SELECT|SHOW|PRAGMA|WITH|EXPLAIN)\b/i', $sql);
        }

        public function bindParam($param, &$var, $type = PDO::PARAM_STR, $maxLength = null, $driverOptions = null): bool
        {
            $key = ltrim((string)$param, ':');
            $this->boundRefs[$key] = &$var;
            $this->boundTypes[$key] = $type;
            return true;
        }

        public function bindValue($param, $value, $type = PDO::PARAM_STR): bool
        {
            $key = ltrim((string)$param, ':');
            unset($this->boundRefs[$key]);
            $this->boundVals[$key] = $value;
            $this->boundTypes[$key] = $type;
            return true;
        }

        public function execute($params = null): bool
        {
            $this->rows = [];
            $this->meta = [];
            $this->cursor = 0;
            $this->error = null;

            $normalizedSql = D1SqlHelper::normalize($this->sql);
            if ($normalizedSql === null) {
                return true;
            }

            $values = [];
            if (is_array($params)) {
                // Check if positional array or named associative array
                $isList = array_keys($params) === range(0, count($params) - 1);
                if ($isList && !empty($params)) {
                    $res = $this->client->execute($normalizedSql, $params);
                    return $this->finalizeResult($res);
                }
                foreach ($params as $k => $v) {
                    $values[ltrim((string)$k, ':')] = $v;
                }
            } else {
                foreach ($this->boundVals as $k => $v) {
                    $values[$k] = $this->castValue($v, $this->boundTypes[$k] ?? PDO::PARAM_STR);
                }
                foreach ($this->boundRefs as $k => &$ref) {
                    $values[$k] = $this->castValue($ref, $this->boundTypes[$k] ?? PDO::PARAM_STR);
                }
                unset($ref);
            }

            [$finalSql, $positionalParams] = D1SqlHelper::convertNamedParams($normalizedSql, $values);
            $res = $this->client->execute($finalSql, $positionalParams);
            return $this->finalizeResult($res);
        }

        private function castValue($val, int $type)
        {
            if ($val === null) {
                return null;
            }
            if ($type === PDO::PARAM_INT) {
                return (int)$val;
            }
            if ($type === PDO::PARAM_BOOL) {
                return $val ? 1 : 0;
            }
            return is_scalar($val) ? (string)$val : $val;
        }

        private function finalizeResult(array $res): bool
        {
            if (empty($res['success'])) {
                $this->error = $res['error'] ?? 'D1 query execution failed.';
                return false;
            }
            $this->rows = is_array($res['results']) ? $res['results'] : [];
            $this->meta = is_array($res['meta']) ? $res['meta'] : [];

            if (!$this->isSelect && isset($this->meta['last_row_id']) && (int)$this->meta['last_row_id'] > 0) {
                $this->pdo->setLastInsertId((string)$this->meta['last_row_id']);
            }
            return true;
        }

        public function fetchAll($mode = PDO::FETCH_OBJ, ...$args): array
        {
            $out = [];
            while ($this->cursor < count($this->rows)) {
                $out[] = $this->formatRow($this->rows[$this->cursor++], $mode);
            }
            return $out;
        }

        public function fetch($mode = PDO::FETCH_OBJ, ...$args)
        {
            if ($this->cursor >= count($this->rows)) {
                return false;
            }
            return $this->formatRow($this->rows[$this->cursor++], $mode);
        }

        public function fetchColumn($col = 0)
        {
            if ($this->cursor >= count($this->rows)) {
                return false;
            }
            $row = array_values($this->rows[$this->cursor++]);
            return $row[$col] ?? false;
        }

        public function rowCount(): int
        {
            if ($this->isSelect) {
                return count($this->rows);
            }
            return (int)($this->meta['changes'] ?? 0);
        }

        public function closeCursor(): bool
        {
            $this->cursor = count($this->rows);
            return true;
        }

        public function errorInfo(): array
        {
            return [$this->error ? 'HY000' : '00000', $this->error ? 1 : 0, $this->error];
        }

        private function formatRow(array $row, int $mode)
        {
            switch ($mode) {
                case PDO::FETCH_ASSOC:
                    return $row;
                case PDO::FETCH_NUM:
                    return array_values($row);
                case PDO::FETCH_BOTH:
                    return array_merge($row, array_values($row));
                case PDO::FETCH_OBJ:
                default:
                    return (object)$row;
            }
        }
    }

    class D1PDO
    {
        private CloudflareD1Client $client;
        private string $lastInsertId = '0';
        private bool $inTx = false;

        public function __construct(CloudflareD1Client $client)
        {
            $this->client = $client;
        }

        public function getClient(): CloudflareD1Client
        {
            return $this->client;
        }

        public function prepare($sql, $options = []): D1PDOStatement
        {
            return new D1PDOStatement($this, $this->client, (string)$sql);
        }

        public function query($sql, ...$args): D1PDOStatement
        {
            $stmt = $this->prepare((string)$sql);
            $stmt->execute();
            return $stmt;
        }

        public function exec($sql): int|false
        {
            $normalizedSql = D1SqlHelper::normalize((string)$sql);
            if ($normalizedSql === null) {
                return 0;
            }
            $res = $this->client->execute($normalizedSql);
            if (empty($res['success'])) {
                return false;
            }
            $meta = $res['meta'] ?? [];
            if (isset($meta['last_row_id']) && (int)$meta['last_row_id'] > 0) {
                $this->lastInsertId = (string)$meta['last_row_id'];
            }
            return (int)($meta['changes'] ?? 0);
        }

        public function setLastInsertId(string $id): void
        {
            $this->lastInsertId = $id;
        }

        public function lastInsertId($name = null): string
        {
            return $this->lastInsertId;
        }

        public function beginTransaction(): bool { $this->inTx = true; return true; }
        public function commit(): bool { $this->inTx = false; return true; }
        public function rollBack(): bool { $this->inTx = false; return true; }
        public function inTransaction(): bool { return $this->inTx; }
        public function getAttribute($attr) { return 'd1'; }
        public function setAttribute($attr, $val): bool { return true; }
        public function errorInfo(): array
        {
            return [$this->client->lastError ? 'HY000' : '00000', $this->client->lastError ? 1 : 0, $this->client->lastError];
        }
    }

    class D1MySQLiResult
    {
        private array $rows;
        private int $cursor = 0;
        public int $num_rows = 0;

        public function __construct(array $rows)
        {
            $this->rows = $rows;
            $this->num_rows = count($rows);
        }

        public function fetch_assoc(): ?array
        {
            if ($this->cursor >= $this->num_rows) {
                return null;
            }
            return $this->rows[$this->cursor++];
        }

        public function fetch_array(): ?array
        {
            $row = $this->fetch_assoc();
            if ($row === null) {
                return null;
            }
            return array_merge($row, array_values($row));
        }

        public function fetch_object(): ?object
        {
            $row = $this->fetch_assoc();
            return $row !== null ? (object)$row : null;
        }
    }

    class D1MySQLi
    {
        private CloudflareD1Client $client;
        public int $connect_errno = 0;
        public ?string $connect_error = null;
        public string $server_info = 'Cloudflare D1 (SQLite Edge)';

        public function __construct(CloudflareD1Client $client)
        {
            $this->client = $client;
        }

        public function query(string $sql)
        {
            $normalized = D1SqlHelper::normalize($sql);
            if ($normalized === null) {
                return true;
            }
            $res = $this->client->execute($normalized);
            if (empty($res['success'])) {
                return false;
            }
            if (preg_match('/^\s*(SELECT|SHOW|PRAGMA|WITH|EXPLAIN)\b/i', $normalized)) {
                return new D1MySQLiResult($res['results'] ?? []);
            }
            return true;
        }

        public function set_charset(string $charset): bool { return true; }
    }
}
?>
