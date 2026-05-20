<?php
// ============================================================
// includes/auth_guard.php
// Paste at the TOP of every page that requires login
//
// Usage — basic (any logged in user allowed):
//   require_once __DIR__ . '/auth_guard.php';
//
// Usage — restrict to specific roles:
//   require_once __DIR__ . '/auth_guard.php';
//   require_role(['system_admin', 'admin']);
// ============================================================

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Check if user is logged in ───────────────────────────────
// If no session exists, redirect to login page immediately
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: /index.php?error=Please+log+in+to+continue");
    exit();
}

// ── Role checker function ─────────────────────────────────────
// Call this after including auth_guard.php when you want to
// restrict a page to certain roles only
// Example: require_role(['system_admin']) — only system admin allowed
// Example: require_role(['system_admin','admin']) — both allowed
function require_role(array $allowed_roles) {
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        // User is logged in but does not have permission
        header("Location: /dashboard.php?error=You+do+not+have+permission+to+access+that+page");
        exit();
    }
}

// ── Helper functions available on every page ─────────────────

// Returns true if current user is system_admin
function is_system_admin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'system_admin';
}

// Returns true if current user is admin or system_admin
function is_admin(): bool {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'system_admin']);
}

// Returns current user's ID
function current_user_id(): int {
    return (int) $_SESSION['user_id'];
}

// Returns current user's role
function current_role(): string {
    return $_SESSION['role'] ?? '';
}

// Returns current user's full name
function current_user_name(): string {
    return $_SESSION['full_name'] ?? 'User';
}