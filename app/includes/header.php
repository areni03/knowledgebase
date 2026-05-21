<?php
// ============================================================
// includes/header.php
// Shared header and sidebar — include at top of every page
// Usage:
//   $page_title  = 'Category Management';   // shown in browser tab
//   $active_nav  = 'categories';            // highlights the correct nav item
//   require_once __DIR__ . '/header.php';
// ============================================================

// Determine which nav items to show based on role
$role = current_role();

// Build the user avatar initials from their name
$name_parts = explode(' ', current_user_name());
$initials   = strtoupper(substr($name_parts[0], 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));

$role_label = [
    'system_admin' => 'System Admin',
    'admin'        => 'Admin',
    'user'         => 'User',
][$role] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'Knowledge Base') ?> — Knowledge Base</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/main.js" defer></script>
</head>
<body>
<div class="layout">

<!-- ── SIDEBAR ──────────────────────────────────────────────── -->
<aside class="sidebar">

    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="brand-title">📚 Knowledge Base</div>
        <div class="brand-sub">Government Knowledge Portal</div>
    </div>

    <!-- Logged in user -->
    <div class="sidebar-user">
        <div class="avatar"><?= $initials ?></div>
        <div>
            <div class="user-name"><?= htmlspecialchars(current_user_name()) ?></div>
            <div class="user-role"><?= $role_label ?></div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">

        <?php if ($role === 'user'): ?>
            <!-- USER NAVIGATION -->
            <div class="nav-section-label">Menu</div>
            <a href="/user_home.php" class="nav-item <?= ($active_nav??'')==='home' ? 'active':'' ?>">
                <span class="nav-icon">🔍</span> Search Solutions
            </a>

        <?php elseif ($role === 'admin'): ?>
            <!-- ADMIN NAVIGATION -->
            <div class="nav-section-label">Admin Panel</div>
            <a href="/admin/dashboard.php" class="nav-item <?= ($active_nav??'')==='dashboard' ? 'active':'' ?>">
                <span class="nav-icon">🏠</span> Dashboard
            </a>
            <a href="/admin/categories.php" class="nav-item <?= ($active_nav??'')==='categories' ? 'active':'' ?>">
                <span class="nav-icon">🗂️</span> Categories
            </a>
            <a href="/admin/solutions.php" class="nav-item <?= ($active_nav??'')==='solutions' ? 'active':'' ?>">
                <span class="nav-icon">💡</span> Solutions
            </a>
            <a href="/admin/announcements.php" class="nav-item <?= ($active_nav??'')==='announcements' ? 'active':'' ?>">
                <span class="nav-icon">📢</span> Announcements
            </a>
            <a href="/admin/pending_flags.php" class="nav-item <?= ($active_nav??'')==='flags' ? 'active':'' ?>">
                <span class="nav-icon">🚩</span> Flagged Questions
            </a>
            <div class="nav-section-label" style="margin-top:8px">User View</div>
            <a href="/user_home.php" class="nav-item">
                <span class="nav-icon">👁️</span> View as User
            </a>

        <?php elseif ($role === 'system_admin'): ?>
            <!-- SYSTEM ADMIN NAVIGATION -->
            <div class="nav-section-label">System Admin</div>
            <a href="/admin/system_dashboard.php" class="nav-item <?= ($active_nav??'')==='dashboard' ? 'active':'' ?>">
                <span class="nav-icon">🏠</span> Dashboard
            </a>
            <a href="/admin/users.php" class="nav-item <?= ($active_nav??'')==='users' ? 'active':'' ?>">
                <span class="nav-icon">👥</span> User Management
            </a>
            <a href="/admin/categories.php" class="nav-item <?= ($active_nav??'')==='categories' ? 'active':'' ?>">
                <span class="nav-icon">🗂️</span> Categories
            </a>
            <a href="/admin/solutions.php" class="nav-item <?= ($active_nav??'')==='solutions' ? 'active':'' ?>">
                <span class="nav-icon">💡</span> Solutions
            </a>
            <a href="/admin/announcements.php" class="nav-item <?= ($active_nav??'')==='announcements' ? 'active':'' ?>">
                <span class="nav-icon">📢</span> Announcements
            </a>
            <a href="/admin/pending_flags.php" class="nav-item <?= ($active_nav??'')==='flags' ? 'active':'' ?>">
                <span class="nav-icon">🚩</span> Flagged Questions
            </a>
            <div class="nav-section-label" style="margin-top:8px">User View</div>
            <a href="/user_home.php" class="nav-item">
                <span class="nav-icon">👁️</span> View as User
            </a>
        <?php endif; ?>

    </nav>

    <!-- Logout -->
    <div class="sidebar-footer">
        <a href="/includes/logout.php">
            <span style="font-size:1rem">🚪</span> Logout
        </a>
    </div>

</aside>
<!-- ── END SIDEBAR ───────────────────────────────────────────── -->

<!-- ── MAIN CONTENT AREA starts here ────────────────────────── -->
<main class="main-content">