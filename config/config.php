<?php
/**
 * Configuration File
 * Loads environment variables and sets up application configuration
 */

// Prevent direct access
if (!defined('APP_ACCESS')) {
    die('Direct access not permitted');
}

// Load environment variables
function loadEnv($path) {
    if (!file_exists($path)) {
        return false;
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
    return true;
}

// Load .env file
loadEnv(__DIR__ . '/../.env');

// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'climate_smart_agriculture');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

// Weather API Configuration
define('OPENWEATHER_API_KEY', getenv('OPENWEATHER_API_KEY') ?: '');
define('OPENWEATHER_API_URL', getenv('OPENWEATHER_API_URL') ?: 'https://api.openweathermap.org/data/2.5');

// Email Configuration
define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', getenv('SMTP_PORT') ?: 587);
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('SMTP_FROM', getenv('SMTP_FROM') ?: 'noreply@climatesmart.local');
define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME') ?: 'Climate-Smart Agriculture');

// Application Configuration
define('APP_NAME', getenv('APP_NAME') ?: 'Climate-Smart Agriculture Advisory System');
define('APP_URL', getenv('APP_URL') ?: 'http://localhost/climate-smart-agriculture');
define('APP_ENV', getenv('APP_ENV') ?: 'development');
define('DEBUG', getenv('DEBUG') === 'true');

// Security Configuration
define('SESSION_LIFETIME', getenv('SESSION_LIFETIME') ?: 7200);
define('CSRF_TOKEN_LENGTH', getenv('CSRF_TOKEN_LENGTH') ?: 32);
define('MAX_LOGIN_ATTEMPTS', getenv('MAX_LOGIN_ATTEMPTS') ?: 5);
define('LOGIN_LOCKOUT_TIME', getenv('LOGIN_LOCKOUT_TIME') ?: 900);

// File Upload Configuration
define('MAX_UPLOAD_SIZE', getenv('MAX_UPLOAD_SIZE') ?: 5242880);
define('ALLOWED_IMAGE_TYPES', explode(',', getenv('ALLOWED_IMAGE_TYPES') ?: 'image/jpeg,image/png,image/gif,image/webp'));

// Cache Configuration
define('CACHE_DRIVER', getenv('CACHE_DRIVER') ?: 'file');
define('CACHE_TTL', getenv('CACHE_TTL') ?: 3600);

// Timezone
date_default_timezone_set(getenv('TIMEZONE') ?: 'Africa/Nairobi');

// Error Reporting
if (DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Define paths
define('ROOT_PATH', dirname(__DIR__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('LOGS_PATH', ROOT_PATH . '/logs');
define('CONFIG_PATH', __DIR__);

// Define URLs
define('ASSETS_URL', APP_URL . '/assets');
define('UPLOADS_URL', APP_URL . '/uploads');

// User Roles
define('ROLE_FARMER', 'farmer');
define('ROLE_EXTENSION_OFFICER', 'extension_officer');
define('ROLE_ADMIN', 'admin');
define('ROLE_COOPERATIVE_ADMIN', 'cooperative_admin');
define('ROLE_AGRIBUSINESS', 'agribusiness');
define('ROLE_RESEARCHER', 'researcher');

// Advisory Priority Levels
define('PRIORITY_CRITICAL', 'critical');
define('PRIORITY_HIGH', 'high');
define('PRIORITY_MEDIUM', 'medium');
define('PRIORITY_LOW', 'low');

// Advisory Types
define('ADVISORY_IRRIGATION', 'irrigation');
define('ADVISORY_FERTILIZER', 'fertilizer');
define('ADVISORY_PEST', 'pest');
define('ADVISORY_PLANTING', 'planting');
define('ADVISORY_HARVEST', 'harvest');
define('ADVISORY_GENERAL', 'general');

// Notification Channels
define('CHANNEL_EMAIL', 'email');
define('CHANNEL_APP', 'app');
define('CHANNEL_PUSH', 'push');

// Notification Status
define('NOTIFICATION_PENDING', 'pending');
define('NOTIFICATION_SENT', 'sent');
define('NOTIFICATION_DELIVERED', 'delivered');
define('NOTIFICATION_FAILED', 'failed');
