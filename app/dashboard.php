<?php
// ============================================================
// dashboard.php
// Role-based router — redirects user to their correct home page
// Every role lands here first, then gets sent to the right place
// ============================================================

require_once __DIR__ . '/includes/auth_guard.php';

switch (current_role()) {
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