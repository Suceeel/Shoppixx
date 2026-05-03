<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'shoppixx');

// Site configuration
define('SITE_NAME', 'Shoppixx');
define('SITE_URL', 'http://localhost/shoppixx');
define('UPLOAD_DIR', 'assets/uploads/');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
$db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($db->connect_error) {
    die("Connection failed: " . $db->connect_error);
}

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set default timezone
date_default_timezone_set('UTC');

// Character encoding
$db->set_charset("utf8mb4");
header('Content-Type: text/html; charset=utf-8');

// Include helper functions
require_once 'functions.php';
?>
