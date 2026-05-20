<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/db.php';
require_role(['system_admin']);

$page_title = 'Dashboard';
$active_nav = 'dashboard';

// Load counts for stat cards
$total_users     = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_solutions = $pdo->query("SELECT COUNT(*) FROM solutions WHERE status='approved'")->fetchColumn();
$pending_sol     = $pdo->query("SELECT COUNT(*) FROM solutions WHERE status='pending'")->fetchColumn();
$open_flags      = $pdo->query("SELECT COUNT(*) FROM flags WHERE status='open'")->fetchColumn();
$total_cats      = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$active_ann      = $pdo->query("SELECT COUNT(*) FROM announcements WHERE is_active=1")->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-topbar">
    <div>
        <div class="page-title">Dashboard</div>
        <div class="breadcrumb">Home</div>
    </div>
    <div style="font-size:0.85rem;color:#718096">
        <?= date('l, d F Y') ?>
    </div>
</div>

<!-- STAT CARDS -->
<div class="stat-grid">
    <a href="/admin/users.php" class="stat-card purple">
        <div class="stat-number"><?= $total_users ?></div>
        <div class="stat-label">👥 Total Users</div>
    </a>
    <a href="/admin/solutions.php?tab=approved" class="stat-card green">
        <div class="stat-number"><?= $total_solutions ?></div>
        <div class="stat-label">💡 Approved Solutions</div>
    </a>
    <a href="/admin/solutions.php?tab=pending" class="stat-card amber">
        <div class="stat-number"><?= $pending_sol ?></div>
        <div class="stat-label">⏳ Pending Review</div>
    </a>
    <a href="/admin/pending_flags.php" class="stat-card red">
        <div class="stat-number"><?= $open_flags ?></div>
        <div class="stat-label">🚩 Open Flags</div>
    </a>
    <a href="/admin/categories.php" class="stat-card">
        <div class="stat-number"><?= $total_cats ?></div>
        <div class="stat-label">🗂️ Categories</div>
    </a>
    <a href="/admin/announcements.php" class="stat-card green">
        <div class="stat-number"><?= $active_ann ?></div>
        <div class="stat-label">📢 Active Announcements</div>
    </a>
</div>

<!-- QUICK ACTIONS -->
<div class="card">
    <div class="card-title">Quick Actions</div>
    <div style="display:flex;flex-wrap:wrap;gap:12px">
        <a href="/admin/solutions.php" class="btn btn-primary">💡 Add Solution</a>
        <a href="/admin/users.php" class="btn btn-secondary">👥 Add User</a>
        <a href="/admin/categories.php" class="btn btn-secondary">🗂️ Add Category</a>
        <a href="/admin/announcements.php" class="btn btn-secondary">📢 Add Announcement</a>
        <a href="/admin/pending_flags.php" class="btn btn-warning">🚩 View Flags</a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>