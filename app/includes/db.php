<?php
// ============================================================
// includes/db.php
// Database connection using PDO
// Include this file at the top of every PHP file that
// needs to talk to the database
// ============================================================

// Load security headers on every page
//require_once __DIR__ . '/security_headers.php';

// These match the environment variables in docker-compose.yml
define('DB_HOST', 'mysql-db');        // container name = hostname inside Docker
define('DB_NAME', 'knowledgebase');
define('DB_USER', 'kbuser');
define('DB_PASS', 'kbpassword');
define('DB_CHARSET', 'utf8mb4');

// PDO connection options
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // throw errors as exceptions
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // return rows as associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                   // use real prepared statements
];

// Build the DSN (data source name) string
$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

try {
    // Create the PDO connection — stored in $pdo
    // Any file that includes db.php can use $pdo directly
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // If connection fails, stop everything and show a safe error
    // Never show the real error message to end users in production
    error_log("Database connection failed: " . $e->getMessage());
    die("<h2 style='font-family:sans-serif;color:red;padding:40px'>
         Database connection failed. Please contact the system administrator.
         </h2>");
}