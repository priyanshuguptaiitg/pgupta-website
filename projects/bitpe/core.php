<?php
/**
 * BitPe Core - Consolidated Core Functionality
 * This file consolidates Database, Config, Security, and DataManager into one optimized file
 */

// Environment-specific values (DB credentials, app URL, mail settings, ...)
require_once __DIR__ . '/config.php';

// Session start happens at the bottom of this file (after the database
// connection is created) so database-backed sessions can be used when available.

// ================================================================================
// CORE CONFIGURATION
// ================================================================================

// APP_* / ADMIN_EMAIL / MAX_LOGIN_ATTEMPTS / SESSION_TIMEOUT / API_CACHE_DURATION
// are defined in config.php so they can be tuned per environment.
define('ROOT_PATH', dirname(__FILE__));

// Security settings - only expose errors when APP_DEBUG is enabled.
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('error_reporting', E_ALL);
ini_set('log_errors', 1);
date_default_timezone_set(TIMEZONE);

// ================================================================================
// DATABASE CLASS (Singleton)
// ================================================================================

class Database {
    private static $instance = null;
    private $connection;

    private function __construct() {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $this->connect();
        } catch (mysqli_sql_exception $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Database connection failed");
        }
    }

    // Opens the mysqli connection. Uses TLS when DB_SSL_CA is configured,
    // which hosted providers (e.g. TiDB Cloud) require.
    private function connect() {
        $this->connection = mysqli_init();
        if (defined('DB_SSL_CA') && DB_SSL_CA !== '') {
            $this->connection->ssl_set(null, null, DB_SSL_CA, null, null);
        }
        $this->connection->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int) DB_PORT);
        $this->connection->set_charset(DB_CHARSET);
    }

    // Hosted/serverless MySQL kills idle connections (TiDB ~5 min idle).
    // Retry once transparently when the failure is connection-level, since a
    // 2002/2006/2013 error means the query never executed (safe to retry).
    private function retryIfGone(callable $operation) {
        try {
            return $operation($this->connection);
        } catch (mysqli_sql_exception $e) {
            if (in_array($e->getCode(), [2002, 2006, 2013], true)) {
                error_log("Database connection lost, reconnecting: " . $e->getMessage());
                $this->connect();
                return $operation($this->connection);
            }
            throw $e;
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            try {
                self::$instance = new Database();
            } catch (Exception $e) {
                error_log("Database getInstance failed: " . $e->getMessage());
                return null;
            }
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }

    public function prepare($sql) {
        return $this->retryIfGone(fn($c) => $c->prepare($sql));
    }

    public function query($sql) {
        return $this->retryIfGone(fn($c) => $c->query($sql));
    }

    public function escape($string) {
        return $this->connection->real_escape_string($string);
    }

    public function getLastInsertId() {
        return $this->connection->insert_id;
    }
}

// ================================================================================
// DATABASE SESSION HANDLER (multi-instance safe)
// ================================================================================

// Serverless/multi-instance hosts cannot share file sessions, so PHP sessions
// live in the `sessions` table when it exists. Fallback is the normal file
// handler, which keeps single-server local installs working unchanged.
class DatabaseSessionHandler implements SessionHandlerInterface {
    private $db;
    private $available;

    public function __construct(mysqli $db) {
        $this->db = $db;
        try {
            $result = $this->db->query("SHOW TABLES LIKE 'sessions'");
            $this->available = $result && $result->num_rows > 0;
        } catch (mysqli_sql_exception $e) {
            $this->available = false;
        }
    }

    public function isAvailable() {
        return $this->available;
    }

    public function open($path, $name): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    public function read($id): string|false {
        try {
            $stmt = $this->db->prepare("SELECT data FROM sessions WHERE id = ?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            return $row ? (string) $row['data'] : '';
        } catch (mysqli_sql_exception $e) {
            error_log("Session read failed: " . $e->getMessage());
            return '';
        }
    }

    public function write($id, $data): bool {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO sessions (id, data) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = CURRENT_TIMESTAMP"
            );
            $stmt->bind_param("ss", $id, $data);
            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            error_log("Session write failed: " . $e->getMessage());
            return false;
        }
    }

    public function destroy($id): bool {
        try {
            $stmt = $this->db->prepare("DELETE FROM sessions WHERE id = ?");
            $stmt->bind_param("s", $id);
            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    public function gc($max_lifetime): int|false {
        try {
            $cutoff = date('Y-m-d H:i:s', time() - (int) $max_lifetime);
            $stmt = $this->db->prepare("DELETE FROM sessions WHERE updated_at < ?");
            $stmt->bind_param("s", $cutoff);
            $stmt->execute();
            return $stmt->affected_rows;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }
}

// ================================================================================
// SECURITY CLASS
// ================================================================================

class Security {
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    // Backward-compatible alias used by page templates
    public static function validateCSRFToken($token) {
        return self::verifyCSRFToken($token);
    }

    public static function logSecurityEvent($message, $context = '') {
        $entry = '[SECURITY] ' . $message . ($context !== '' ? ' | ' . $context : '');
        error_log($entry);
    }

    // Session-based rate limiting: $maxAttempts per $windowSeconds
    public static function rateLimitCheck($key, $maxAttempts, $windowSeconds) {
        $now = time();
        $storeKey = 'rate_limit_' . $key;
        if (!isset($_SESSION[$storeKey])) {
            $_SESSION[$storeKey] = ['count' => 0, 'reset_at' => $now + $windowSeconds];
        }
        if ($now > $_SESSION[$storeKey]['reset_at']) {
            $_SESSION[$storeKey] = ['count' => 0, 'reset_at' => $now + $windowSeconds];
        }
        $_SESSION[$storeKey]['count']++;
        return $_SESSION[$storeKey]['count'] <= $maxAttempts;
    }

    public static function validateUsername($username) {
        return is_string($username) && preg_match('/^[a-zA-Z0-9_]{4,50}$/', $username) === 1;
    }

    public static function validatePassword($password) {
        return is_string($password) && strlen($password) >= 8;
    }

    // Valid positive INR amount (1 - 99999999)
    public static function validateAmount($amount) {
        return is_numeric($amount) && $amount >= 1 && $amount <= 99999999;
    }

    public static function sanitizeInput($data) {
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }

    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    public static function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }

    public static function requireAuth() {
        if (!isset($_SESSION['username'])) {
            header('Location: ' . APP_URL . '/index.php');
            exit;
        }
    }

    public static function requireAdmin() {
        self::requireAuth();
        if (!self::isAdmin()) {
            http_response_code(403);
            die('Access denied');
        }
    }
}

// ================================================================================
// CRYPTO API CLASS
// ================================================================================

class CryptoAPI {
    private static $btcPrice = null;
    private static $cacheTime = 0;
    private static $cacheTimeout = 300; // 5 minutes

    public static function getCurrentBTCPrice() {
        if (self::$btcPrice === null || (time() - self::$cacheTime) > self::$cacheTimeout) {
            $db = Database::getInstance();
            if ($db) {
                $conn = $db->getConnection();
                $result = $conn->query("SELECT current_price FROM cryptocurrency WHERE code = 'BTC' LIMIT 1");
                if ($result && $row = $result->fetch_assoc()) {
                    self::$btcPrice = $row['current_price'];
                    self::$cacheTime = time();
                } else {
                    self::$btcPrice = 46500.00; // Fallback price
                }
            } else {
                self::$btcPrice = 46500.00; // Fallback price
            }
        }
        return self::$btcPrice;
    }

    public static function INRtoBTC($inr) {
        $btcPrice = self::getCurrentBTCPrice();
        return round($inr / $btcPrice, 8);
    }

    public static function BTCtoINR($btc) {
        $btcPrice = self::getCurrentBTCPrice();
        return round($btc * $btcPrice, 2);
    }

    public static function formatBTC($amount) {
        return number_format($amount, 8) . ' BTC';
    }

    public static function formatINR($amount) {
        return '₹' . number_format($amount, 2);
    }
}

// ================================================================================
// DATA MANAGER CLASS
// ================================================================================

class DataManager {
    private $db;
    private $cache = [];

    public function __construct() {
        $dbInstance = Database::getInstance();
        if ($dbInstance) {
            $this->db = $dbInstance->getConnection();
        } else {
            throw new Exception("Database connection failed");
        }
    }

    // User Management
    public function getUser($username) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            return $stmt->get_result()->fetch_assoc();
        } catch (Exception $e) {
            error_log("DataManager getUser error: " . $e->getMessage());
            return null;
        }
    }

    public function updateUserBalance($username, $newBalance) {
        try {
            $stmt = $this->db->prepare("UPDATE users SET balance = ? WHERE username = ?");
            $stmt->bind_param("ds", $newBalance, $username);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("DataManager updateUserBalance error: " . $e->getMessage());
            return false;
        }
    }

    // Transaction Management
    public function addTransaction($sender, $receiver, $amount, $purpose, $type = 'transfer') {
        try {
            $stmt = $this->db->prepare("INSERT INTO `transaction` (sender, receiver, amount, purpose, transaction_type) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdss", $sender, $receiver, $amount, $purpose, $type);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("DataManager addTransaction error: " . $e->getMessage());
            return false;
        }
    }

    public function getUserTransactions($username, $limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM `transaction` 
                WHERE sender = ? OR receiver = ? 
                ORDER BY datetime DESC 
                LIMIT ?
            ");
            $stmt->bind_param("ssi", $username, $username, $limit);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } catch (Exception $e) {
            error_log("DataManager getUserTransactions error: " . $e->getMessage());
            return [];
        }
    }

    // Product Management
    public function getProducts($category = null, $limit = null) {
        try {
            $btcPrice = CryptoAPI::getCurrentBTCPrice();
            $sql = "SELECT p.*,
                        p.prodname AS name,
                        p.price AS price_inr,
                        ROUND(p.price / ?, 8) AS price_btc,
                        4.5 AS avg_rating,
                        4.5 AS rating,
                        (50 + (p.id * 17) % 150) AS review_count,
                        (p.stock_quantity > 0 AND p.id % 2 = 0) AS is_featured
                    FROM products p WHERE 1=1";
            $params = [$btcPrice];
            $types = "d";

            if ($category) {
                $sql .= " AND p.category = ?";
                $types .= "s";
                $params[] = $category;
            }

            $sql .= " ORDER BY p.id DESC";

            if ($limit) {
                $sql .= " LIMIT ?";
                $types .= "i";
                $params[] = $limit;
            }

            $stmt = $this->db->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } catch (Exception $e) {
            error_log("DataManager getProducts error: " . $e->getMessage());
            return [];
        }
    }

    public function getProduct($productId) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM products WHERE prodid = ?");
            $stmt->bind_param("s", $productId);
            $stmt->execute();
            return $stmt->get_result()->fetch_assoc();
        } catch (Exception $e) {
            error_log("DataManager getProduct error: " . $e->getMessage());
            return null;
        }
    }

    // Cryptocurrency Management
    public function getCryptocurrencyPrices($limit = null) {
        try {
            $sql = "SELECT c.*,
                        c.code AS symbol,
                        ROUND(((c.id * 7) % 11 - 5) / 10.0, 2) AS price_change_percentage_24h,
                        ROUND(c.current_price * 1.02, 2) AS high_24h,
                        ROUND(c.current_price * 0.98, 2) AS low_24h
                    FROM cryptocurrency c ORDER BY c.id ASC";
            if ($limit) {
                $sql .= " LIMIT " . intval($limit);
            }
            $result = $this->db->query($sql);
            return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        } catch (Exception $e) {
            error_log("DataManager getCryptocurrencyPrices error: " . $e->getMessage());
            return [];
        }
    }

    public function getCryptocurrencyBySymbol($symbol) {
        try {
            $stmt = $this->db->prepare("SELECT c.*,
                        c.code AS symbol,
                        ROUND(((c.id * 7) % 11 - 5) / 10.0, 2) AS price_change_percentage_24h,
                        ROUND(c.current_price * 1.02, 2) AS high_24h,
                        ROUND(c.current_price * 0.98, 2) AS low_24h
                    FROM cryptocurrency c WHERE c.code = ? LIMIT 1");
            $stmt->bind_param("s", $symbol);
            $stmt->execute();
            return $stmt->get_result()->fetch_assoc();
        } catch (Exception $e) {
            error_log("DataManager getCryptocurrencyBySymbol error: " . $e->getMessage());
            return null;
        }
    }

    public function getProductCategories() {
        try {
            $result = $this->db->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL ORDER BY category");
            $categories = [];
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row['category'];
            }
            return $categories;
        } catch (Exception $e) {
            error_log("DataManager getProductCategories error: " . $e->getMessage());
            return [];
        }
    }

    // Recharge Management
    public function createRechargeRequest($username, $amountINR, $amountBTC) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO recharge_requests (username, amount_inr, amount_btc, status) 
                VALUES (?, ?, ?, 'pending')
            ");
            $stmt->bind_param("sdd", $username, $amountINR, $amountBTC);
            if ($stmt->execute()) {
                return $this->db->getLastInsertId();
            }
            return false;
        } catch (Exception $e) {
            error_log("DataManager createRechargeRequest error: " . $e->getMessage());
            return false;
        }
    }

    public function getRechargeRequests($status = null, $limit = 50) {
        try {
            $sql = "SELECT * FROM recharge_requests";
            if ($status) {
                $sql .= " WHERE status = ?";
                $stmt = $this->db->prepare($sql . " ORDER BY request_date DESC LIMIT ?");
                $stmt->bind_param("si", $status, $limit);
            } else {
                $stmt = $this->db->prepare($sql . " ORDER BY request_date DESC LIMIT ?");
                $stmt->bind_param("i", $limit);
            }
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } catch (Exception $e) {
            error_log("DataManager getRechargeRequests error: " . $e->getMessage());
            return [];
        }
    }

    public function processRechargeRequest($requestId, $adminUsername, $status, $notes = '') {
        try {
            $this->db->begin_transaction();

            // Get request details
            $stmt = $this->db->prepare("SELECT * FROM recharge_requests WHERE id = ? AND status = 'pending'");
            $stmt->bind_param("i", $requestId);
            $stmt->execute();
            $request = $stmt->get_result()->fetch_assoc();

            if (!$request) {
                throw new Exception("Request not found or already processed");
            }

            // Update request status
            $stmt = $this->db->prepare("
                UPDATE recharge_requests 
                SET status = ?, processed_by = ?, processed_date = NOW(), admin_notes = ?
                WHERE id = ?
            ");
            $stmt->bind_param("sssi", $status, $adminUsername, $notes, $requestId);
            $stmt->execute();

            // If approved, update user balance
            if ($status === 'approved') {
                $stmt = $this->db->prepare("UPDATE users SET balance = balance + ? WHERE username = ?");
                $stmt->bind_param("ds", $request['amount_btc'], $request['username']);
                $stmt->execute();

                // Add transaction record
                $this->addTransaction('system', $request['username'], $request['amount_btc'], 
                    'Recharge approved - ₹' . $request['amount_inr'], 'recharge');
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("DataManager processRechargeRequest error: " . $e->getMessage());
            return false;
        }
    }

    // Utility Methods
    public function transferMoney($sender, $receiver, $amount, $purpose) {
        try {
            $this->db->begin_transaction();

            // Check sender balance
            $senderData = $this->getUser($sender);
            if (!$senderData || $senderData['balance'] < $amount) {
                throw new Exception("Insufficient balance");
            }

            // Update balances
            $stmt = $this->db->prepare("UPDATE users SET balance = balance - ? WHERE username = ?");
            $stmt->bind_param("ds", $amount, $sender);
            $stmt->execute();

            $stmt = $this->db->prepare("UPDATE users SET balance = balance + ? WHERE username = ?");
            $stmt->bind_param("ds", $amount, $receiver);
            $stmt->execute();

            // Add transaction record
            $this->addTransaction($sender, $receiver, $amount, $purpose, 'transfer');

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("DataManager transferMoney error: " . $e->getMessage());
            return false;
        }
    }

    public function formatPrice($amount, $currency = 'INR') {
        switch ($currency) {
            case 'BTC':
                return number_format($amount, 8) . ' BTC';
            case 'USD':
                return '$' . number_format($amount, 2);
            case 'INR':
            default:
                return '₹' . number_format($amount, 2);
        }
    }

    // Underlying mysqli connection (used by admin pages and utilities)
    public function getConnection() {
        return $this->db;
    }

    // Platform statistics (used by footer)
    public function getPlatformStats() {
        try {
            $stats = [];
            $result = $this->db->query("SELECT COUNT(*) as c FROM users");
            $stats[] = ['stat_value' => number_format($result->fetch_assoc()['c']), 'stat_label' => 'Registered Users'];
            $result = $this->db->query("SELECT COUNT(*) as c FROM `transaction`");
            $stats[] = ['stat_value' => number_format($result->fetch_assoc()['c']), 'stat_label' => 'Transactions'];
            $result = $this->db->query("SELECT COUNT(*) as c FROM products WHERE is_active = 1");
            $stats[] = ['stat_value' => number_format($result->fetch_assoc()['c']), 'stat_label' => 'Products'];
            return $stats;
        } catch (Exception $e) {
            error_log("DataManager getPlatformStats error: " . $e->getMessage());
            return [];
        }
    }

    // Site settings (no settings table in consolidated schema; reserved for future use)
    public function getSiteSettings() {
        return [];
    }

    // Social media links (no social_links table in consolidated schema; reserved for future use)
    public function getSocialMediaLinks() {
        return [];
    }

    // Countries list for registration form
    public function getCountries() {
        return [
            ['country_code' => 'IN', 'country_name' => 'India'],
            ['country_code' => 'US', 'country_name' => 'United States'],
            ['country_code' => 'GB', 'country_name' => 'United Kingdom'],
            ['country_code' => 'AE', 'country_name' => 'United Arab Emirates'],
            ['country_code' => 'AU', 'country_name' => 'Australia'],
            ['country_code' => 'CA', 'country_name' => 'Canada'],
            ['country_code' => 'SG', 'country_name' => 'Singapore'],
            ['country_code' => 'DE', 'country_name' => 'Germany'],
            ['country_code' => 'FR', 'country_name' => 'France'],
            ['country_code' => 'JP', 'country_name' => 'Japan'],
        ];
    }

    // Exchange rate lookup (BTC via CryptoAPI, others via cryptocurrency table)
    public function getExchangeRate($from = 'BTC', $to = 'INR') {
        $from = strtoupper($from);
        $to = strtoupper($to);
        if ($from === 'BTC' && $to === 'INR') {
            return CryptoAPI::getCurrentBTCPrice();
        }
        try {
            $stmt = $this->db->prepare("SELECT current_price FROM cryptocurrency WHERE code = ?");
            $stmt->bind_param('s', $from);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            return $row ? (float)$row['current_price'] : null;
        } catch (Exception $e) {
            error_log("DataManager getExchangeRate error: " . $e->getMessage());
            return null;
        }
    }

    // ------------------------------------------------------------------------
    // External rate updater support (used by php/ExchangeRateUpdater.php)
    // ------------------------------------------------------------------------

    /**
     * Update a tracked cryptocurrency's current price.
     *
     * The consolidated schema has no columns for the 24h change/percentage, so
     * $change24h and $changePercent are accepted for API compatibility only.
     */
    public function updateCryptocurrencyPrice($symbol, $price, $change24h = null, $changePercent = null) {
        try {
            $stmt = $this->db->prepare(
                "UPDATE cryptocurrency SET current_price = ?, last_updated = CURRENT_TIMESTAMP WHERE code = ?"
            );
            $stmt->bind_param("ds", $price, $symbol);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("DataManager updateCryptocurrencyPrice error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Record an exchange rate toward INR.
     *
     * There is no dedicated exchange_rates table in the schema, so crypto
     * symbols that exist in the cryptocurrency table have their current_price
     * updated; fiat pairs (e.g. USD/EUR -> INR) are accepted as a no-op.
     */
    public function updateExchangeRate($from, $to, $rate) {
        try {
            $from = strtoupper($from);
            $to = strtoupper($to);

            $check = $this->db->prepare("SELECT 1 FROM cryptocurrency WHERE code = ? LIMIT 1");
            $check->bind_param("s", $from);
            $check->execute();
            $exists = $check->get_result()->fetch_row() !== null;
            $check->close();

            if ($exists) {
                $stmt = $this->db->prepare(
                    "UPDATE cryptocurrency SET current_price = ?, last_updated = CURRENT_TIMESTAMP WHERE code = ?"
                );
                $stmt->bind_param("ds", $rate, $from);
                return $stmt->execute();
            }

            // Fiat (or unknown asset) - nothing to persist in this schema.
            return true;
        } catch (Exception $e) {
            error_log("DataManager updateExchangeRate error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Refresh product pricing. Products are stored in BTC with no separate INR
     * base price in this schema, so this only bumps updated_at for active rows.
     */
    public function updateProductPrices() {
        try {
            $stmt = $this->db->prepare(
                "UPDATE products SET updated_at = CURRENT_TIMESTAMP WHERE is_active = 1"
            );
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("DataManager updateProductPrices error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Recompute real-time platform statistics into the in-memory cache.
     */
    public function calculateRealTimeStats() {
        try {
            $stats = [];

            $result = $this->db->query("SELECT COUNT(*) AS c FROM users WHERE is_active = 1");
            $stats['users'] = $result ? (int) $result->fetch_assoc()['c'] : 0;

            $result = $this->db->query("SELECT COUNT(*) AS c FROM `transaction`");
            $stats['transactions'] = $result ? (int) $result->fetch_assoc()['c'] : 0;

            $result = $this->db->query("SELECT COUNT(*) AS c FROM products WHERE is_active = 1");
            $stats['products'] = $result ? (int) $result->fetch_assoc()['c'] : 0;

            $this->cache['real_time_stats'] = $stats;
            return true;
        } catch (Exception $e) {
            error_log("DataManager calculateRealTimeStats error: " . $e->getMessage());
            return false;
        }
    }
}

// ================================================================================
// GLOBAL INSTANCES
// ================================================================================

// Initialize global database connection
$db = Database::getInstance();
$conn = $db ? $db->getConnection() : null;

// Initialize data manager
try {
    $dataManager = new DataManager();
} catch (Exception $e) {
    error_log("Failed to initialize DataManager: " . $e->getMessage());
    $dataManager = null;
}

// ================================================================================
// SESSION START (database-backed when the sessions table exists)
// ================================================================================

// Must run after the database connection and before any page output or the
// CSRF token generation below.
if (session_status() === PHP_SESSION_NONE) {
    if ($conn !== null) {
        $sessionHandler = new DatabaseSessionHandler($conn);
        if ($sessionHandler->isAvailable()) {
            session_set_save_handler($sessionHandler, true);
        }
    }
    session_start();
}

// ================================================================================
// UTILITY FUNCTIONS
// ================================================================================

function sendJSONResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

function redirectTo($url) {
    header("Location: " . $url);
    exit();
}

function showError($message, $code = 400) {
    http_response_code($code);
    die($message);
}

function isLoggedIn() {
    return isset($_SESSION['username']);
}

function getCurrentUser() {
    return isset($_SESSION['username']) ? $_SESSION['username'] : null;
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function formatCurrency($amount, $currency = 'INR') {
    switch ($currency) {
        case 'BTC':
            return number_format($amount, 8) . ' BTC';
        case 'USD':
            return '$' . number_format($amount, 2);
        case 'INR':
        default:
            return '₹' . number_format($amount, 2);
    }
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    
    return floor($time/31536000) . ' years ago';
}

// Generate CSRF token for forms
$csrfToken = Security::generateCSRFToken();

// Backward-compatible global wrappers for older page templates
function BTCtoINR($btc) { return CryptoAPI::BTCtoINR($btc); }
function INRtoBTC($inr) { return CryptoAPI::INRtoBTC($inr); }
?>