-- ================================================================================
-- BitPe - Deployment Schema (TiDB / serverless MySQL compatible)
-- ================================================================================
-- Import this file when deploying to a hosted MySQL-compatible provider such
-- as TiDB Cloud Starter (the Vercel deployment target). Differences from
-- database.sql (the local full version):
--   * No stored procedures, triggers, or views: TiDB does not support them.
--     That logic already lives in PHP (see core.php / DataManager).
--   * CHECK constraints are kept for documentation, but TiDB does not enforce
--     them by default (tidb_enable_check_constraint is OFF on Starter).
--     The PHP layer validates the same rules before writing.
--   * Database collation normalized to utf8mb4_general_ci (TiDB defaults to
--     utf8mb4_bin, which changes username lookups to case-sensitive).
--   * Includes the `sessions` table used by the database-backed PHP sessions.
--
-- Import example (macOS, adjust host/user/CA path from the TiDB Connect dialog):
--   mysql --connect-timeout=150 \
--     -u '<prefix>.root' -h <host> -P 4000 \
--     --ssl-mode=VERIFY_IDENTITY --ssl-ca=/etc/ssl/cert.pem \
--     --default-character-set=utf8mb4 -p < database.deploy.sql
-- ================================================================================

CREATE DATABASE IF NOT EXISTS bitpe_wallet DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE bitpe_wallet;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS sessions;
DROP TABLE IF EXISTS email_logs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS recharge_requests;
DROP TABLE IF EXISTS `transaction`;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS cryptocurrency;
DROP TABLE IF EXISTS users;

-- ================================================================================
-- CORE TABLES
-- ================================================================================

-- Users table (main user accounts including admin)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    balance DECIMAL(20, 8) DEFAULT 0.00000000,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,

    -- Constraints (parsed by TiDB, enforced only when check constraints are enabled;
    -- PHP validates the same rules)
    CONSTRAINT chk_username_length CHECK (CHAR_LENGTH(username) >= 4),
    CONSTRAINT chk_email_format CHECK (email REGEXP '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\\.[A-Za-z]{2,}$'),
    CONSTRAINT chk_balance_positive CHECK (balance >= 0),

    INDEX idx_users_username (username),
    INDEX idx_users_email (email),
    INDEX idx_users_role (role),
    INDEX idx_users_active (is_active)
);

-- Cryptocurrency table (for API data and rates)
CREATE TABLE cryptocurrency (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    current_price DECIMAL(15, 2) DEFAULT 0.00,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,

    CONSTRAINT chk_price_positive CHECK (current_price >= 0),

    INDEX idx_cryptocurrency_code (code),
    INDEX idx_cryptocurrency_active (is_active),
    INDEX idx_cryptocurrency_updated (last_updated DESC)
);

-- Products table (for shopping functionality)
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prodid VARCHAR(50) NOT NULL UNIQUE,
    prodname VARCHAR(200) NOT NULL,
    price DECIMAL(15, 8) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    image_url VARCHAR(255),
    stock_quantity INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT chk_price_positive_products CHECK (price > 0),
    CONSTRAINT chk_stock_non_negative CHECK (stock_quantity >= 0),

    INDEX idx_products_category (category),
    INDEX idx_products_active (is_active),
    INDEX idx_products_prodid (prodid)
);

-- Transaction table (for all financial transactions)
CREATE TABLE `transaction` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender VARCHAR(50) NOT NULL,
    receiver VARCHAR(50) NOT NULL,
    amount DECIMAL(20, 8) NOT NULL,
    purpose VARCHAR(500) NOT NULL,
    datetime TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    transaction_type ENUM('transfer', 'recharge', 'purchase', 'crypto_buy', 'crypto_sell') DEFAULT 'transfer',
    status ENUM('pending', 'completed', 'failed', 'cancelled') DEFAULT 'completed',
    transaction_hash VARCHAR(64),

    CONSTRAINT fk_sender FOREIGN KEY (sender) REFERENCES users(username) ON UPDATE CASCADE,
    CONSTRAINT fk_receiver FOREIGN KEY (receiver) REFERENCES users(username) ON UPDATE CASCADE,

    CONSTRAINT chk_amount_positive CHECK (amount > 0),

    INDEX idx_transaction_sender (sender),
    INDEX idx_transaction_receiver (receiver),
    INDEX idx_transaction_datetime (datetime DESC),
    INDEX idx_transaction_type (transaction_type),
    INDEX idx_transaction_status (status),
    INDEX idx_transaction_hash (transaction_hash)
);

-- ================================================================================
-- RECHARGE SYSTEM TABLES
-- ================================================================================

-- Recharge requests table (for admin approval system)
CREATE TABLE recharge_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    amount_inr DECIMAL(15, 2) NOT NULL,
    amount_btc DECIMAL(20, 8) NOT NULL,
    request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
    admin_notes TEXT,
    processed_by VARCHAR(50),
    processed_date TIMESTAMP NULL,

    CONSTRAINT fk_recharge_username FOREIGN KEY (username) REFERENCES users(username) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_recharge_admin FOREIGN KEY (processed_by) REFERENCES users(username) ON UPDATE CASCADE,

    CONSTRAINT chk_recharge_amount_inr CHECK (amount_inr > 0),
    CONSTRAINT chk_recharge_amount_btc CHECK (amount_btc > 0),

    INDEX idx_recharge_username (username),
    INDEX idx_recharge_status (status),
    INDEX idx_recharge_date (request_date DESC),
    INDEX idx_recharge_processed_by (processed_by)
);

-- ================================================================================
-- NOTIFICATION SYSTEM TABLES
-- ================================================================================

-- Notifications table (for system-wide notifications)
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    related_type ENUM('recharge', 'transfer', 'purchase', 'system') DEFAULT 'system',
    related_id INT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,

    CONSTRAINT fk_notification_username FOREIGN KEY (username) REFERENCES users(username) ON UPDATE CASCADE ON DELETE CASCADE,

    INDEX idx_notifications_username (username),
    INDEX idx_notifications_unread (username, is_read),
    INDEX idx_notifications_type (related_type, related_id),
    INDEX idx_notifications_created (created_at DESC)
);

-- Email logs table (to track email notifications)
CREATE TABLE email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    type ENUM('recharge_submitted', 'recharge_approved', 'recharge_rejected', 'recharge_cancelled', 'admin_alert', 'system') DEFAULT 'system',
    status ENUM('sent', 'failed', 'pending') DEFAULT 'pending',
    subject VARCHAR(500),
    content TEXT,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    error_message TEXT,

    INDEX idx_email_logs_email (email),
    INDEX idx_email_logs_type (type),
    INDEX idx_email_logs_status (status),
    INDEX idx_email_logs_sent_at (sent_at DESC)
);

-- ================================================================================
-- SESSION STORAGE (database-backed PHP sessions; see core.php)
-- ================================================================================

CREATE TABLE sessions (
    id VARCHAR(128) NOT NULL PRIMARY KEY,
    data MEDIUMTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_sessions_updated (updated_at)
);

SET FOREIGN_KEY_CHECKS = 1;

-- ================================================================================
-- SAMPLE DATA
-- ================================================================================

-- Insert default admin user
INSERT INTO users (username, email, password, role, balance) VALUES
('admin', 'admin@bitpe.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1000000.00000000);

-- Insert the internal 'system' user.
-- Transaction rows use sender='system' for credits/deposits (recharge approvals),
-- and `transaction` has FKs to users(username), so this row must exist.
-- The password is a hash of a long random string, so the account cannot be
-- logged into. role reuses the existing 'user' enum value.
INSERT INTO users (username, email, password, role, balance) VALUES
('system', 'system@bootstrap.invalid', '$2y$12$NSvUuAyN00B88WfP2BanfesBYxV6/yQK0x/mW2w8Q04sXMM9H7KYi', 'user', 0.00000000);

-- Insert sample cryptocurrency data
INSERT INTO cryptocurrency (code, name, current_price) VALUES
('BTC', 'Bitcoin', 46499.00),
('ETH', 'Ethereum', 3200.00),
('ADA', 'Cardano', 1.25),
('DOT', 'Polkadot', 28.50),
('BNB', 'Binance Coin', 380.00),
('XRP', 'Ripple', 0.75),
('SOL', 'Solana', 95.00),
('DOGE', 'Dogecoin', 0.08);

-- Insert sample products
INSERT INTO products (prodid, prodname, price, description, category, image_url, stock_quantity) VALUES
('PHONE001', 'iPhone 15 Pro', 0.02500000, 'Latest iPhone with advanced camera system and A17 chip', 'Electronics', 'mobile.png', 25),
('LAPTOP001', 'MacBook Air M3', 0.03200000, 'Ultra-thin laptop with M3 chip and 18-hour battery life', 'Electronics', 'laptop.png', 15),
('WATCH001', 'Apple Watch Series 9', 0.00850000, 'Advanced health monitoring and fitness tracking', 'Electronics', 'watch.png', 40),
('TABLET001', 'iPad Air', 0.01800000, 'Powerful tablet with M1 chip and stunning display', 'Electronics', 'tablet.png', 30),
('HEADPHONE001', 'AirPods Pro 2', 0.00620000, 'Active noise cancellation with spatial audio', 'Electronics', 'headphones.png', 60);

-- ================================================================================
-- ADDITIONAL INDEXES
-- ================================================================================

CREATE INDEX idx_transactions_user_date ON `transaction`(sender, datetime DESC);
CREATE INDEX idx_transactions_type_status ON `transaction`(transaction_type, status);
CREATE INDEX idx_recharge_status_date ON recharge_requests(status, request_date DESC);
CREATE INDEX idx_notifications_user_unread_date ON notifications(username, is_read, created_at DESC);

-- ================================================================================
-- END OF DEPLOYMENT SCHEMA
-- ================================================================================
