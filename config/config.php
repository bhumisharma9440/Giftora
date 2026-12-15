<?php
/**
 * Giftora – Global Application Configuration
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

// Database Driver: 'sqlite' (instant zero-config local DB) or 'mysql' (XAMPP)
define('DB_DRIVER', 'sqlite');
define('SQLITE_PATH', dirname(__DIR__) . '/database/giftora.sqlite');

// MySQL Credentials (used when DB_DRIVER === 'mysql')
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'giftora_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Constants
define('APP_NAME', 'Giftora');
define('APP_TAGLINE', 'Online Gift Shop Management System');
define('GIFTORA_CURRENCY', '₹');
define('FREE_SHIPPING_THRESHOLD', 2499.00);
define('STANDARD_SHIPPING_FEE', 99.00);

// Detect Base URL automatically for built-in PHP server or XAMPP subfolder
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$relativePath = '';
if ($docRoot && strpos($appRoot, $docRoot) === 0) {
    $relativePath = trim(substr($appRoot, strlen($docRoot)), '/');
}
define('BASE_URL', $relativePath !== '' ? '/' . $relativePath : '');
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PRODUCT_DIR', ROOT_PATH . '/uploads/products');

// Gift Wrap & Greeting Card Pricing Catalog
define('GIFT_WRAP_OPTIONS', [
    'None'                     => 0.00,
    'Cream Linen Ribbon'       => 99.00,
    'Lavender Satin Box'       => 149.00,
    'Luxury Gold Keepsake Box' => 199.00,
]);

define('GREETING_CARD_OPTIONS', [
    'None'                => 0.00,
    'Minimalist Cream'    => 49.00,
    'Pressed Floral Card' => 79.00,
    'Gold Foil Card'      => 99.00,
]);
