<?php

/**
 * Application configuration.
 * Keep this folder private (see config/.htaccess). Change DB_PASS if your WampServer MySQL root has a password.
 */
define('APP_NAME', 'NerfOps');
define('APP_FULL_NAME', 'Nerf Gun');
define('BASE_URL', '/nerfgun-management-system');   // folder name inside C:\wamp64\www
define('ROOT_PATH', dirname(__DIR__));

// Database (WampServer defaults: user root, empty password)
define('DB_HOST', 'localhost');
define('DB_NAME', 'nerfgun_management_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Security settings
define('SESSION_TIMEOUT', 1200);      // seconds of inactivity (20 min)
define('MAX_LOGIN_ATTEMPTS', 5);      // failed attempts per email before lockout
define('MAX_IP_ATTEMPTS', 20);        // failed attempts per IP before lockout
define('LOCKOUT_MINUTES', 15);

// Uploads
define('UPLOAD_DIR', ROOT_PATH . '/uploads/products/');
define('UPLOAD_URL', BASE_URL . '/uploads/products/');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB

define('DEBUG', false);               // never true on a shared server
date_default_timezone_set('Asia/Manila');
ini_set('display_errors', DEBUG ? '1' : '0');
ini_set('log_errors', '1');
