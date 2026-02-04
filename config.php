<?php
/**
 * Configuration File - Help Us Platform
 * Contains all application settings and credentials
 * 
 * SECURITY NOTE: This file contains sensitive information.
 * Make sure it's protected and not accessible via web browser.
 */

// Prevent direct access
if (!defined('APP_ACCESS')) {
    die('Direct access not permitted');
}

// =====================================================
// DATABASE CONFIGURATION
// =====================================================

// Database connection settings
// Support multiple DB hosts (IPs or hostnames) with automatic resolution.
// Example: add your primary and replica IPs or hostnames here.
// You can place private LAN IPs (e.g. '192.168.1.10') or public IPs.
define('DB_HOSTS', [
    'localhost'
]);
// Default MySQL port
define('DB_PORT', 3306);

/**
 * Resolve a reachable DB host from DB_HOSTS.
 * Tries each host on `DB_PORT` with a short timeout and returns the first reachable host.
 * Falls back to the first host in the list or 'localhost' if none are reachable.
 */
function resolve_db_host($timeout = 0.8)
{
    $hosts = defined('DB_HOSTS') ? DB_HOSTS : ['localhost'];
    $port = defined('DB_PORT') ? DB_PORT : 3306;

    foreach ($hosts as $host) {
        // skip empty entries
        if (!$host) {
            continue;
        }

        // Try to open a socket connection to test reachability
        $errno = 0;
        $errstr = '';
        $fp = @fsockopen($host, $port, $errno, $errstr, $timeout);
        if ($fp) {
            fclose($fp);
            return $host;
        }
    }

    // none reachable: return first configured host or 'localhost'
    return !empty($hosts[0]) ? $hosts[0] : 'localhost';
}

// Define DB_HOST for backward compatibility with existing code
define('DB_HOST', resolve_db_host());

define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'help_us');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATION', 'utf8mb4_unicode_ci');

// Database table prefix (optional, for security)
define('DB_PREFIX', '');

// =====================================================
// SITE CONFIGURATION
// =====================================================

// Site URL and paths
define('SITE_URL', 'http://localhost/HELP');
define('SITE_NAME', 'Help Us');
define('SITE_TAGLINE', 'PWD Assistance Platform');

// Admin email
define('ADMIN_EMAIL', 'admin@helpus.org');
define('SUPPORT_EMAIL', 'support@helpus.org');

// =====================================================
// PATH CONFIGURATION
// =====================================================

// Base paths
define('BASE_PATH', __DIR__);
define('UPLOAD_PATH', BASE_PATH . '/uploads/');
define('CSS_PATH', BASE_PATH . '/css/');

// URL paths
define('UPLOAD_URL', SITE_URL . '/uploads/');
define('CSS_URL', SITE_URL . '/css/');

// =====================================================
// UPLOAD SETTINGS
// =====================================================

// File upload settings
define('MAX_UPLOAD_SIZE', 5242880); // 5MB in bytes
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);
define('ALLOWED_DOC_TYPES', ['pdf', 'doc', 'docx']);

// =====================================================
// SECURITY SETTINGS
// =====================================================

// Session settings
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
define('SESSION_NAME', 'HELPUS_SESSION');

// Password requirements
define('MIN_PASSWORD_LENGTH', 6);
define('REQUIRE_STRONG_PASSWORD', false);

// Login attempts
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes

// CSRF protection
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_LENGTH', 32);

// =====================================================
// APPLICATION SETTINGS
// =====================================================

// Pagination
define('ITEMS_PER_PAGE', 10);
define('CASES_PER_PAGE', 12);
define('DONATIONS_PER_PAGE', 20);

// Minimum donation amount
define('MIN_DONATION_AMOUNT', 1000); // UGX

// Case categories
define('CASE_CATEGORIES', [
    'medical' => 'Medical',
    'education' => 'Education',
    'equipment' => 'Equipment',
    'livelihood' => 'Livelihood',
    'other' => 'Other'
]);

// User roles
define('USER_ROLES', [
    'admin' => 'Administrator',
    'pwd' => 'Person with Disability',
    'donor' => 'Donor / Supporter'
]);

// Case statuses
define('CASE_STATUSES', [
    'open' => 'Open',
    'verified' => 'Verified',
    'in_progress' => 'In Progress',
    'closed' => 'Closed'
]);

// Payment methods
define('PAYMENT_METHODS', [
    'mobile_money' => 'Mobile Money',
    'bank_transfer' => 'Bank Transfer',
    'cash' => 'Cash',
    'other' => 'Other'
]);

// =====================================================
// TIMEZONE & LOCALE
// =====================================================

// Timezone
define('TIMEZONE', 'Africa/Kampala');
date_default_timezone_set(TIMEZONE);

// Locale
define('LOCALE', 'en_US');

// Currency
define('CURRENCY', 'UGX');
define('CURRENCY_SYMBOL', 'UGX');

// =====================================================
// EMAIL SETTINGS (Optional - for future use)
// =====================================================

define('SMTP_ENABLED', false);
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('SMTP_ENCRYPTION', 'tls');

// =====================================================
// ERROR REPORTING
// =====================================================

// Development mode
define('DEVELOPMENT_MODE', true);

// Error reporting based on mode
if (DEVELOPMENT_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', BASE_PATH . '/logs/error.log');
}

// =====================================================
// MAINTENANCE MODE
// =====================================================

define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', 'We are currently performing scheduled maintenance. Please check back soon.');

// =====================================================
// API SETTINGS
// =====================================================
// Enable or disable the JSON API. When enabled, endpoints are available under /api/
define('API_ENABLED', true);

// API authentication key (simple shared secret). Replace with a secure random value
// before deploying to production. Example: bin2hex(random_bytes(32))
define('API_KEY', 'replace_with_secure_token');

// API version identifier used in responses or URL versioning
define('API_VERSION', 'v1');

// =====================================================
// SOCIAL MEDIA LINKS
// =====================================================

define('FACEBOOK_URL', '#');
define('TWITTER_URL', '#');
define('INSTAGRAM_URL', '#');
define('LINKEDIN_URL', '#');

// =====================================================
// CACHE SETTINGS
// =====================================================

define('CACHE_ENABLED', false);
define('CACHE_TIME', 3600); // 1 hour

// =====================================================
// LOGGING SETTINGS
// =====================================================

define('ENABLE_ACTIVITY_LOG', true);
define('LOG_LOGIN_ATTEMPTS', true);
define('LOG_ADMIN_ACTIONS', true);

// =====================================================
// VERIFICATION SETTINGS
// =====================================================

define('AUTO_VERIFY_USERS', false);
define('AUTO_VERIFY_CASES', false);
define('REQUIRE_EMAIL_VERIFICATION', false);

// =====================================================
// NOTIFICATION SETTINGS
// =====================================================

define('NOTIFY_ADMIN_NEW_USER', true);
define('NOTIFY_ADMIN_NEW_CASE', true);
define('NOTIFY_ADMIN_NEW_DONATION', true);
define('NOTIFY_PWD_DONATION', true);
define('NOTIFY_DONOR_CONFIRMATION', true);

// =====================================================
// FEATURE FLAGS
// =====================================================

define('FEATURE_MESSAGING', false);
define('FEATURE_COMMENTS', false);
define('FEATURE_RATINGS', false);
define('FEATURE_SHARING', false);

// =====================================================
// CUSTOM FUNCTIONS
// =====================================================

/**
 * Get configuration value
 * 
 * @param string $key Configuration key
 * @param mixed $default Default value if key doesn't exist
 * @return mixed Configuration value
 */
function config($key, $default = null) {
    return defined($key) ? constant($key) : $default;
}

/**
 * Check if feature is enabled
 * 
 * @param string $feature Feature name (without FEATURE_ prefix)
 * @return bool True if enabled
 */
function feature_enabled($feature) {
    $key = 'FEATURE_' . strtoupper($feature);
    return defined($key) ? constant($key) : false;
}

/**
 * Get site URL
 * 
 * @param string $path Optional path to append
 * @return string Full URL
 */
function site_url($path = '') {
    return SITE_URL . ($path ? '/' . ltrim($path, '/') : '');
}

/**
 * Get upload URL
 * 
 * @param string $file Filename
 * @return string Full upload URL
 */
function upload_url($file = '') {
    return UPLOAD_URL . $file;
}

// =====================================================
// ENVIRONMENT CHECK
// =====================================================

// Check if uploads directory exists
if (!file_exists(UPLOAD_PATH)) {
    @mkdir(UPLOAD_PATH, 0755, true);
}

// Check if uploads directory is writable
if (!is_writable(UPLOAD_PATH)) {
    if (DEVELOPMENT_MODE) {
        trigger_error('Upload directory is not writable: ' . UPLOAD_PATH, E_USER_WARNING);
    }
}

// =====================================================
// VERSION INFO
// =====================================================

define('APP_VERSION', '2.0');
define('APP_BUILD', '2025.01');
define('APP_AUTHOR', 'Help Us Development Team');

// =====================================================
// END OF CONFIGURATION
// =====================================================
?>
