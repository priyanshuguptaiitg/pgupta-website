<?php
/**
 * BitPe - Environment Configuration
 *
 * This file holds every environment-specific value used by the application.
 * Edit the values below to match your local machine / server before running.
 *
 * SECURITY: this file is protected from direct web access by .htaccess
 * (see the <FilesMatch="^(config|database|settings)\.(php|inc)$"> rule) and by
 * being non-executable on its own. Never commit real production secrets.
 *
 * Every constant is wrapped in `defined() ?: define()` so a deployment can
 * pre-define (or override) any value from an external bootstrap file.
 */

// Local development overrides: copy this file to config.local.php, put your
// real credentials there, and keep that file out of git (.gitignore covers it).
// Vercel / Docker / CI never create config.local.php, so they always use env vars.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
    return;
}

// -----------------------------------------------------------------------------
// Database
// -----------------------------------------------------------------------------
// Values read from the process environment first (Vercel / Docker / CI), then
// fall back to the local development defaults below.
defined('DB_HOST')            ?: define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
defined('DB_PORT')            ?: define('DB_PORT', getenv('DB_PORT') ?: '3306');
defined('DB_NAME')            ?: define('DB_NAME', getenv('DB_NAME') ?: 'bitpe_wallet');
defined('DB_USER')            ?: define('DB_USER', getenv('DB_USER') ?: 'root');
defined('DB_PASS')            ?: define('DB_PASS', getenv('DB_PASS') ?: '');
defined('DB_CHARSET')         ?: define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');
// Path to a CA bundle for TLS connections. Required by hosted MySQL providers
// such as TiDB Cloud (set to /etc/ssl/certs/ca-certificates.crt in the Vercel
// container). Empty = no TLS, which is correct for local MySQL.
defined('DB_SSL_CA')          ?: define('DB_SSL_CA', getenv('DB_SSL_CA') ?: '');

// -----------------------------------------------------------------------------
// Application
// -----------------------------------------------------------------------------
defined('APP_NAME')           ?: define('APP_NAME', 'BitPe');
defined('APP_VERSION')        ?: define('APP_VERSION', '2.0.0');
defined('APP_URL')            ?: define('APP_URL', getenv('APP_URL') ?: 'http://localhost:8000');
defined('APP_ENV')            ?: define('APP_ENV', 'development');
// Keep APP_DEBUG off by default so stack traces / errors never leak to users.
defined('APP_DEBUG')          ?: define('APP_DEBUG', false);

// -----------------------------------------------------------------------------
// Mail / notifications
// -----------------------------------------------------------------------------
defined('MAIL_FROM')          ?: define('MAIL_FROM', 'noreply@bitpe.com');
defined('MAIL_FROM_NAME')     ?: define('MAIL_FROM_NAME', 'BitPe Support');
defined('ADMIN_EMAIL')        ?: define('ADMIN_EMAIL', 'admin@bitpe.com');

// -----------------------------------------------------------------------------
// Behaviour / limits
// -----------------------------------------------------------------------------
defined('MAX_LOGIN_ATTEMPTS') ?: define('MAX_LOGIN_ATTEMPTS', 5);
defined('SESSION_TIMEOUT')    ?: define('SESSION_TIMEOUT', 3600);
defined('API_CACHE_DURATION') ?: define('API_CACHE_DURATION', 300);

// -----------------------------------------------------------------------------
// Locale / timezone
// -----------------------------------------------------------------------------
defined('TIMEZONE')           ?: define('TIMEZONE', 'Asia/Kolkata');

// -----------------------------------------------------------------------------
// External data APIs
// -----------------------------------------------------------------------------
defined('COINGECKO_API_URL')      ?: define('COINGECKO_API_URL', 'https://api.coingecko.com/api/v3/simple/price');
defined('EXCHANGERATE_API_URL')   ?: define('EXCHANGERATE_API_URL', 'https://api.exchangerate-api.com/v4/latest/USD');
defined('BITPAY_API_URL')         ?: define('BITPAY_API_URL', 'https://bitpay.com/api/rates');
