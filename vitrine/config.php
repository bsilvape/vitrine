<?php
/**
 * Vitrine Online - Configuration
 * Database, environment, and core settings
 */

// Set default timezone
date_default_timezone_set('America/Sao_Paulo');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'vitrine_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Site Configuration
define('SITE_URL', '/vitrine');
define('UPLOADS_DIR', dirname(__FILE__) . '/uploads/');
define('UPLOADS_URL', SITE_URL . '/uploads/');

// Error Logging
define('LOG_DIR', dirname(__FILE__) . '/logs/');
define('LOG_FILE', LOG_DIR . 'error.log');

// Ensure log directory exists
if (!is_dir(LOG_DIR)) {
    mkdir(LOG_DIR, 0755, true);
}

// Set error handling
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', LOG_FILE);

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', 86400);
    session_start();
}

// Set default charset
header('Content-Type: text/html; charset=utf-8');
