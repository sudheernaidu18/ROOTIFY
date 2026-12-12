<?php
/**
 * ROOTIFY - Global Configuration
 */

declare(strict_types=1);

// Prevent direct CLI/browser leakage of errors in API responses
ini_set('display_errors', '0');
error_reporting(E_ALL);

define('APP_NAME', 'ROOTIFY');
define('APP_TAGLINE', 'Your Hair Journey, Your Confidence.');

function rootifyEnv(array $keys, string $default = ''): string
{
    foreach ($keys as $key) {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return (string)$val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string)$_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return (string)$_SERVER[$key];
        }
    }
    return $default;
}

// Database configuration (supports XAMPP defaults, ROOTIFY_DB_*, and Railway MYSQL*)
define('DB_HOST', rootifyEnv(['ROOTIFY_DB_HOST', 'MYSQLHOST'], '127.0.0.1'));
define('DB_PORT', rootifyEnv(['ROOTIFY_DB_PORT', 'MYSQLPORT'], '3306'));
define('DB_NAME', rootifyEnv(['ROOTIFY_DB_NAME', 'MYSQLDATABASE', 'MYSQL_DATABASE'], 'rootify_db'));
define('DB_USER', rootifyEnv(['ROOTIFY_DB_USER', 'MYSQLUSER'], 'root'));
define('DB_PASS', rootifyEnv(['ROOTIFY_DB_PASS', 'MYSQLPASSWORD', 'MYSQL_ROOT_PASSWORD'], ''));

// JWT configuration (override ROOTIFY_JWT_SECRET in production)
define('JWT_SECRET', getenv('ROOTIFY_JWT_SECRET') ?: 'rootify_dev_secret_change_in_production_2026_!@#987');
define('JWT_TTL_SECONDS', 60 * 60 * 24 * 7); // 7 days

// File upload configuration
define('BACKEND_ROOT', dirname(__DIR__));
define('UPLOAD_BASE_DIR', BACKEND_ROOT . DIRECTORY_SEPARATOR . 'uploads');
define('CLINICAL_UPLOAD_DIR', UPLOAD_BASE_DIR . DIRECTORY_SEPARATOR . 'clinical_images');
define('PROFILE_UPLOAD_DIR', UPLOAD_BASE_DIR . DIRECTORY_SEPARATOR . 'profiles');
define('MAX_UPLOAD_SIZE_BYTES', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_IMAGE_MIMES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
]);

// Clinical disclaimer
define(
    'CLINICAL_DISCLAIMER',
    'This is a preliminary AI-inspired risk assessment and not a medical diagnosis. Please consult a qualified dermatologist for clinical evaluation.'
);
