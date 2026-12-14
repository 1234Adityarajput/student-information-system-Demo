<?php
/**
 * Cloudflare D1 REST API Client with mysqli-compatible interface.
 * Allows existing PHP code using $conn->query(), prepare(), bind_param(),
 * real_escape_string(), insert_id, num_rows, fetch_assoc(), fetch_array()
 * to run transparently against Cloudflare D1 (SQLite).
 */

class D1Result {
    /** @var array<int, array<string, mixed>> */
    private $rows = array();
    /** @var int */
    private $index = 0;
    /** @var int */
    public $num_rows = 0;

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function __construct($rows = array()) {
        $this->rows = is_array($rows) ? array_values($rows) : array();
        $this->num_rows = count($this->rows);
        $this->index = 0;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function fetch_assoc() {
        if ($this->index >= $this->num_rows) {
            return null;
        }
        $row = $this->rows[$this->index++];
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, mixed>|null
     */
    public function fetch_row() {
        $assoc = $this->fetch_assoc();
        if ($assoc === null) {
            return null;
        }
        return array_values($assoc);
    }

    /**
     * @param int $mode MYSQLI_ASSOC (1), MYSQLI_NUM (2), or MYSQLI_BOTH (3)
     * @return array<int|string, mixed>|null
     */
    public function fetch_array($mode = 3) {
        $assoc = $this->fetch_assoc();
        if ($assoc === null) {
            return null;
        }
        $assocConst = defined('MYSQLI_ASSOC') ? MYSQLI_ASSOC : 1;
        $numConst   = defined('MYSQLI_NUM') ? MYSQLI_NUM : 2;
        if ($mode === $assocConst) {
            return $assoc;
        }
        if ($mode === $numConst) {
            return array_values($assoc);
        }
        // MYSQLI_BOTH: numeric keys followed by associative keys
        $both = array();
        $i = 0;
        foreach ($assoc as $k => $v) {
            $both[$i++] = $v;
            $both[$k] = $v;
        }
        return $both;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetch_all($mode = 1) {
        $numConst = defined('MYSQLI_NUM') ? MYSQLI_NUM : 2;
        if ($mode === $numConst) {
            return array_map('array_values', $this->rows);
        }
        return $this->rows;
    }

    public function data_seek($offset = 0) {
        $offset = (int)$offset;
        if ($offset >= 0 && $offset <= $this->num_rows) {
            $this->index = $offset;
            return true;
        }
        return false;
    }

    public function free() {
        $this->rows = array();
        $this->index = 0;
        $this->num_rows = 0;
    }

    public function free_result() {
        $this->free();
    }

    public function close() {
        $this->free();
    }
}

class D1Statement {
    /** @var D1Connection */
    private $conn;
    /** @var string */
    private $sql;
    /** @var string */
    private $types = '';
    /** @var array<int, mixed> */
    private $params = array();
    /** @var D1Result|false */
    private $result = false;
    /** @var string */
    public $error = '';
    /** @var int */
    public $affected_rows = 0;
    /** @var int */
    public $insert_id = 0;

    public function __construct(D1Connection $conn, $sql) {
        $this->conn = $conn;
        $this->sql = $sql;
    }

    /**
     * Mimics mysqli_stmt::bind_param($types, &...$vars)
     */
    public function bind_param($types, &...$vars) {
        $this->types = (string)$types;
        $this->params = array();
        foreach ($vars as &$var) {
            $this->params[] = &$var;
        }
        return true;
    }

    public function execute() {
        $this->error = '';
        $this->result = false;

        $boundValues = array();
        $len = strlen($this->types);
        foreach ($this->params as $idx => $val) {
            $type = ($idx < $len) ? $this->types[$idx] : 's';
            if ($val === null) {
                $boundValues[] = null;
            } elseif ($type === 'i') {
                $boundValues[] = (int)$val;
            } elseif ($type === 'd') {
                $boundValues[] = (float)$val;
            } else {
                $boundValues[] = (string)$val;
            }
        }

        $res = $this->conn->execute($this->sql, $boundValues);
        if ($res === false) {
            $this->error = $this->conn->error;
            return false;
        }
        $this->affected_rows = $this->conn->affected_rows;
        $this->insert_id = $this->conn->insert_id;
        if ($res instanceof D1Result) {
            $this->result = $res;
        } else {
            $this->result = new D1Result(array());
        }
        return true;
    }

    /**
     * @return D1Result|false
     */
    public function get_result() {
        return $this->result;
    }

    public function close() {
        $this->params = array();
        $this->result = false;
        return true;
    }
}

class D1Connection {
    /** @var string */
    private $accountId;
    /** @var string */
    private $databaseId;
    /** @var string */
    private $apiToken;
    /** @var string */
    private $endpoint;

    /** @var string|null */
    public $connect_error = null;
    /** @var string */
    public $error = '';
    /** @var int */
    public $insert_id = 0;
    /** @var int */
    public $affected_rows = 0;
    /** @var string */
    public $server_info = 'Cloudflare D1 (SQLite)';

    public function __construct($accountId, $databaseId, $apiToken) {
        $this->accountId = trim((string)$accountId);
        $this->databaseId = trim((string)$databaseId);
        $this->apiToken = trim((string)$apiToken);

        if ($this->accountId === '' || $this->databaseId === '' || $this->apiToken === '') {
            $this->connect_error = 'Missing Cloudflare D1 credentials (CF_API_TOKEN, CF_ACCOUNT_ID, CF_D1_DATABASE_ID).';
            return;
        }

        $this->endpoint = "https://api.cloudflare.com/client/v4/accounts/{$this->accountId}/d1/database/{$this->databaseId}/query";
    }

    /**
     * Verifies live connectivity to Cloudflare D1.
     */
    public function ping() {
        if ($this->connect_error !== null) {
            return false;
        }
        $res = $this->execute('SELECT 1 AS ok');
        if ($res === false) {
            $this->connect_error = $this->error ?: 'Unable to reach Cloudflare D1 API.';
            return false;
        }
        return true;
    }

    /**
     * Escapes a string for SQLite single-quoted string literals.
     */
    public function real_escape_string($str) {
        $str = str_replace("\0", '', (string)$str);
        return str_replace("'", "''", $str);
    }

    public function escape_string($str) {
        return $this->real_escape_string($str);
    }

    public function set_charset($charset) {
        return true;
    }

    public function prepare($sql) {
        return new D1Statement($this, $sql);
    }

    /**
     * Executes a SQL query string against Cloudflare D1.
     * @return D1Result|bool
     */
    public function query($sql) {
        return $this->execute($sql, array());
    }

    /**
     * Executes SQL (optionally with positional ? params) via Cloudflare D1 HTTP API.
     * @param string $sql
     * @param array<int, mixed> $params
     * @return D1Result|bool
     */
    public function execute($sql, $params = array()) {
        $this->error = '';
        $this->insert_id = 0;
        $this->affected_rows = 0;

        if ($this->connect_error !== null) {
            $this->error = $this->connect_error;
            return false;
        }

        $sql = $this->translateCompatibilitySql($sql);
        if ($sql === '') {
            return true;
        }

        $payload = array('sql' => $sql);
        if (!empty($params)) {
            $payload['params'] = array_values($params);
        }

        $jsonBody = json_encode($payload);
        if ($jsonBody === false) {
            $this->error = 'Failed to encode D1 request JSON: ' . json_last_error_msg();
            return false;
        }

        $response = $this->httpPost($jsonBody);
        if ($response === false) {
            return false;
        }

        $decoded = json_decode($response['body'], true);
        if (!is_array($decoded)) {
            $this->error = 'Invalid JSON response from Cloudflare D1 (HTTP ' . $response['status'] . ').';
            return false;
        }

        if (empty($decoded['success'])) {
            $errMsg = 'Cloudflare D1 API error';
            if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
                $parts = array();
                foreach ($decoded['errors'] as $err) {
                    $code = isset($err['code']) ? '[' . $err['code'] . '] ' : '';
                    $msg = isset($err['message']) ? $err['message'] : json_encode($err);
                    $parts[] = $code . $msg;
                }
                $errMsg = implode('; ', $parts);
            }
            $this->error = $errMsg;
            return false;
        }

        $firstResult = isset($decoded['result'][0]) && is_array($decoded['result'][0]) ? $decoded['result'][0] : null;
        if ($firstResult === null || empty($firstResult['success'])) {
            $this->error = isset($firstResult['error']) ? (string)$firstResult['error'] : 'Cloudflare D1 statement execution failed.';
            return false;
        }

        $meta = isset($firstResult['meta']) && is_array($firstResult['meta']) ? $firstResult['meta'] : array();
        $this->insert_id = isset($meta['last_row_id']) ? (int)$meta['last_row_id'] : 0;
        $this->affected_rows = isset($meta['changes']) ? (int)$meta['changes'] : 0;

        $rows = isset($firstResult['results']) && is_array($firstResult['results']) ? $firstResult['results'] : array();
        if ($this->isResultQuery($sql) || !empty($rows)) {
            return new D1Result($rows);
        }

        return true;
    }

    /**
     * Translates minimal MySQLisms to SQLite equivalents if encountered.
     */
    private function translateCompatibilitySql($sql) {
        $trimmed = trim($sql);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^SHOW\s+TABLES\s*;?$/i', $trimmed)) {
            return "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name NOT LIKE '_cf_%' ORDER BY name";
        }

        if (preg_match('/^SET\s+FOREIGN_KEY_CHECKS\s*=\s*(0|1)\s*;?$/i', $trimmed, $m)) {
            return ($m[1] === '1') ? 'PRAGMA foreign_keys = ON' : 'PRAGMA foreign_keys = OFF';
        }

        // Convert MySQL "INSERT [IGNORE] INTO `tbl` SET col = val, ..." if any legacy call emits it
        if (preg_match('/^INSERT\s+(IGNORE\s+)?INTO\s+`?([a-zA-Z0-9_]+)`?\s+SET\s+(.+)$/is', $trimmed, $m)) {
            $ignore = !empty($m[1]) ? 'OR IGNORE ' : '';
            $table = $m[2];
            $pairs = $this->parseSetAssignments($m[3]);
            if (!empty($pairs)) {
                $cols = implode(', ', array_keys($pairs));
                $vals = implode(', ', array_values($pairs));
                return "INSERT {$ignore}INTO `{$table}` ({$cols}) VALUES ({$vals})";
            }
        }

        return $trimmed;
    }

    /**
     * Parses `col1 = 'val1', col2 = 123` safely respecting quoted strings.
     * @return array<string, string>
     */
    private function parseSetAssignments($setClause) {
        $assignments = array();
        $len = strlen($setClause);
        $inQuote = false;
        $quoteChar = '';
        $current = '';

        for ($i = 0; $i < $len; $i++) {
            $ch = $setClause[$i];
            if ($inQuote) {
                $current .= $ch;
                if ($ch === $quoteChar) {
                    if ($i + 1 < $len && $setClause[$i + 1] === $quoteChar) {
                        $current .= $setClause[++$i];
                    } else {
                        $inQuote = false;
                    }
                } elseif ($ch === '\\' && $i + 1 < $len) {
                    $current .= $setClause[++$i];
                }
            } else {
                if ($ch === "'" || $ch === '"') {
                    $inQuote = true;
                    $quoteChar = $ch;
                    $current .= $ch;
                } elseif ($ch === ',') {
                    $this->pushAssignment($assignments, $current);
                    $current = '';
                } else {
                    $current .= $ch;
                }
            }
        }
        $this->pushAssignment($assignments, $current);
        return $assignments;
    }

    private function pushAssignment(&$assignments, $rawPair) {
        $pair = trim($rawPair);
        if ($pair === '') {
            return;
        }
        $eqPos = strpos($pair, '=');
        if ($eqPos === false) {
            return;
        }
        $col = trim(substr($pair, 0, $eqPos));
        $val = trim(substr($pair, $eqPos + 1));
        if ($col !== '') {
            $assignments[$col] = $val;
        }
    }

    private function isResultQuery($sql) {
        return (bool)preg_match('/^\s*(?:\(\s*)*(?:SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $sql)
            || (bool)preg_match('/\bRETURNING\b/i', $sql);
    }

    /**
     * @return array{status:int, body:string}|false
     */
    private function httpPost($jsonBody) {
        if (function_exists('curl_init')) {
            $ch = curl_init($this->endpoint);
            curl_setopt_array($ch, array(
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $jsonBody,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => 25,
                CURLOPT_HTTPHEADER     => array(
                    'Authorization: Bearer ' . $this->apiToken,
                    'Content-Type: application/json',
                ),
            ));
            $body = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($body === false) {
                $this->error = 'cURL error contacting Cloudflare D1: ' . $curlErr;
                return false;
            }
            return array('status' => $status, 'body' => (string)$body);
        }

        // Stream wrapper fallback when ext-curl is not loaded (e.g. default Windows PHP CLI)
        $headers = "Authorization: Bearer {$this->apiToken}\r\n"
                 . "Content-Type: application/json\r\n"
                 . "Content-Length: " . strlen($jsonBody) . "\r\n";

        $context = stream_context_create(array(
            'http' => array(
                'method'        => 'POST',
                'header'        => $headers,
                'content'       => $jsonBody,
                'timeout'       => 25,
                'ignore_errors' => true,
            ),
            'ssl' => array(
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ),
        ));

        $errMsg = '';
        set_error_handler(function ($severity, $message) use (&$errMsg) {
            $errMsg = $message;
            return true;
        });
        $body = file_get_contents($this->endpoint, false, $context);
        restore_error_handler();

        if ($body === false) {
            $this->error = 'HTTP error contacting Cloudflare D1: ' . ($errMsg ?: 'Request failed');
            return false;
        }

        $status = 200;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $hdr) {
                if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $hdr, $m)) {
                    $status = (int)$m[1];
                }
            }
        }

        return array('status' => $status, 'body' => (string)$body);
    }

    public function close() {
        return true;
    }
}
?>
