<?php
// ============================================================
// includes/logout.php
// Destroys the session completely and sends user to login
// Link to this from every page header: /includes/logout.php
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear all session variables
$_SESSION = [];

// Destroy the session cookie in the browser
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session on the server
session_destroy();

// Send user back to login page
header("Location: /index.php?error=You+have+been+logged+out+successfully.");
exit();