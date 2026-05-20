<?php
// ============================================================
// includes/auth.php
// Handles the login form POST request
// Checks username + password → sets session → redirects
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

// ── Only allow POST requests ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /index.php");
    exit();
}

// ── CSRF token check ─────────────────────────────────────────
// Makes sure the form was submitted from YOUR site,
// not from a malicious external site
if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    header("Location: /index.php?error=Invalid+request.+Please+try+again.");
    exit();
}

// ── Grab and sanitise form input ─────────────────────────────
// trim() removes accidental spaces before/after
// htmlspecialchars() prevents XSS
$username = trim(htmlspecialchars($_POST['username'] ?? ''));
$password = $_POST['password'] ?? '';   // do NOT htmlspecialchars the password

// ── Basic validation ─────────────────────────────────────────
if (empty($username) || empty($password)) {
    header("Location: /index.php?error=Please+enter+both+username+and+password.");
    exit();
}

// ── Look up user in database ──────────────────────────────────
// We only fetch by username — password check is done in PHP
// NEVER put the password directly in the SQL query
$stmt = $pdo->prepare("
    SELECT id, full_name, username, password, role, is_active
    FROM users
    WHERE username = ?
    LIMIT 1
");
$stmt->execute([$username]);
$user = $stmt->fetch();

// ── Check user exists and password is correct ─────────────────
// password_verify() safely compares the entered password
// against the bcrypt hash stored in the database
if (!$user || !password_verify($password, $user['password'])) {
    // Intentionally vague message — don't tell attacker
    // whether username or password was wrong
    header("Location: /index.php?error=Invalid+username+or+password.");
    exit();
}

// ── Check account is active ───────────────────────────────────
if (!$user['is_active']) {
    header("Location: /index.php?error=Your+account+has+been+disabled.+Contact+the+administrator.");
    exit();
}

// ── Login successful — create session ────────────────────────
// Regenerate session ID to prevent session fixation attacks
session_regenerate_id(true);

// Store user info in session — available on every page
$_SESSION['user_id']   = $user['id'];
$_SESSION['role']      = $user['role'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['username']  = $user['username'];

// Clear the CSRF token — will be regenerated on next form
unset($_SESSION['csrf_token']);

// ── Redirect based on role ────────────────────────────────────
switch ($user['role']) {
    case 'system_admin':
        header("Location: /admin/system_dashboard.php");
        break;
    case 'admin':
        header("Location: /admin/dashboard.php");
        break;
    case 'user':
    default:
        header("Location: /user_home.php");
        break;
}
exit();