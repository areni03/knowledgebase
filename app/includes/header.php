<?php
// includes/header.php — G&G Support Portal
// Usage: set $page_title and $active_nav before including

if (session_status() === PHP_SESSION_NONE) session_start();

$role       = current_role();
$name_parts = explode(' ', current_user_name());
$initials   = strtoupper(substr($name_parts[0],0,1).(isset($name_parts[1])?substr($name_parts[1],0,1):''));
$role_label = ['system_admin'=>'System Admin','admin'=>'Admin','user'=>'User'][$role]??'User';

// Count open flags for badge
$open_flags = 0;
if (is_admin()) {
    try { $open_flags = (int)$pdo->query("SELECT COUNT(*) FROM flags WHERE status='open'")->fetchColumn(); } catch(Exception $e){}
}
$pending_sol = 0;
if (is_admin()) {
    try { $pending_sol = (int)$pdo->query("SELECT COUNT(*) FROM solutions WHERE status='pending'")->fetchColumn(); } catch(Exception $e){}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'G&G Support Portal') ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/main.js" defer></script>
</head>
<body>
<div class="layout">
<aside class="sidebar">

    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="brand-logo">
            <div class="brand-icon">🛡️</div>
            <div class="brand-title">G&amp;G Support Portal</div>
        </div>
        <div class="brand-sub">G&G Support System</div>
    </div>

    <!-- Sidebar quick search -->
    <div class="sidebar-search">
        <input type="text" id="sidebar-quick-search"
               placeholder="🔍 Quick search..."
               onkeydown="if(event.key==='Enter'){window.location='/user_home.php?q='+encodeURIComponent(this.value)}">
    </div>

    <!-- User info -->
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
        <div class="nav-section-label">Menu</div>
        <a href="/user_home.php" class="nav-item <?= ($active_nav??'')==='home'?'active':'' ?>">
            <span class="nav-icon">🔍</span> Search Solutions
        </a>

    <?php elseif ($role === 'admin'): ?>
        <div class="nav-section-label">Overview</div>
        <a href="/admin/dashboard.php" class="nav-item <?= ($active_nav??'')==='dashboard'?'active':'' ?>">
            <span class="nav-icon">🏠</span> Dashboard
        </a>
        <div class="nav-section-label">Content</div>
        <a href="/admin/solutions.php" class="nav-item <?= ($active_nav??'')==='solutions'?'active':'' ?>">
            <span class="nav-icon">💡</span> Solutions
            <?php if ($pending_sol > 0): ?><span class="nav-badge"><?= $pending_sol ?></span><?php endif; ?>
        </a>
        <a href="/admin/categories.php" class="nav-item <?= ($active_nav??'')==='categories'?'active':'' ?>">
            <span class="nav-icon">🗂️</span> Categories
        </a>
        <a href="/admin/announcements.php" class="nav-item <?= ($active_nav??'')==='announcements'?'active':'' ?>">
            <span class="nav-icon">📢</span> Announcements
        </a>
        <div class="nav-section-label">Support</div>
        <a href="/admin/pending_flags.php" class="nav-item <?= ($active_nav??'')==='flags'?'active':'' ?>">
            <span class="nav-icon">🚩</span> Flagged Questions
            <?php if ($open_flags > 0): ?><span class="nav-badge"><?= $open_flags ?></span><?php endif; ?>
        </a>
        <div class="nav-section-label">Preview</div>
        <a href="/user_home.php" class="nav-item">
            <span class="nav-icon">👁️</span> View as User
        </a>

    <?php elseif ($role === 'system_admin'): ?>
        <div class="nav-section-label">Overview</div>
        <a href="/admin/system_dashboard.php" class="nav-item <?= ($active_nav??'')==='dashboard'?'active':'' ?>">
            <span class="nav-icon">🏠</span> Dashboard
        </a>
        <div class="nav-section-label">Management</div>
        <a href="/admin/users.php" class="nav-item <?= ($active_nav??'')==='users'?'active':'' ?>">
            <span class="nav-icon">👥</span> Users
        </a>
        <a href="/admin/solutions.php" class="nav-item <?= ($active_nav??'')==='solutions'?'active':'' ?>">
            <span class="nav-icon">💡</span> Solutions
            <?php if ($pending_sol > 0): ?><span class="nav-badge"><?= $pending_sol ?></span><?php endif; ?>
        </a>
        <a href="/admin/categories.php" class="nav-item <?= ($active_nav??'')==='categories'?'active':'' ?>">
            <span class="nav-icon">🗂️</span> Categories
        </a>
        <a href="/admin/announcements.php" class="nav-item <?= ($active_nav??'')==='announcements'?'active':'' ?>">
            <span class="nav-icon">📢</span> Announcements
        </a>
        <div class="nav-section-label">Support</div>
        <a href="/admin/pending_flags.php" class="nav-item <?= ($active_nav??'')==='flags'?'active':'' ?>">
            <span class="nav-icon">🚩</span> Flagged Questions
            <?php if ($open_flags > 0): ?><span class="nav-badge"><?= $open_flags ?></span><?php endif; ?>
        </a>
        <div class="nav-section-label">Preview</div>
        <a href="/user_home.php" class="nav-item">
            <span class="nav-icon">👁️</span> View as User
        </a>
    <?php endif; ?>

    </nav>

    <div class="sidebar-footer">
        <a href="/includes/logout.php">
            <span class="nav-icon">🚪</span> Logout
        </a>
    </div>
</aside>
<main class="main-content">