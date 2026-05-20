<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/db.php';
require_role(['system_admin', 'admin']);

$page_title = 'Dashboard';
$active_nav = 'dashboard';

$total_solutions = (int)$pdo->query("SELECT COUNT(*) FROM solutions WHERE status='approved'")->fetchColumn();
$pending_sol     = (int)$pdo->query("SELECT COUNT(*) FROM solutions WHERE status='pending'")->fetchColumn();
$open_flags      = (int)$pdo->query("SELECT COUNT(*) FROM flags WHERE status='open'")->fetchColumn();
$active_ann      = (int)$pdo->query("SELECT COUNT(*) FROM announcements WHERE is_active=1")->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<div id="dashboard-stats">

<div class="page-topbar">
    <div>
        <div class="page-title">Dashboard</div>
        <div class="breadcrumb">Home</div>
    </div>
    <div style="font-size:0.85rem;color:#718096"><?= date('l, d F Y') ?></div>
</div>

<div class="stat-grid">
    <a href="/admin/solutions.php?tab=approved" class="stat-card green">
        <div class="stat-number" id="stat-total_solutions"><?= $total_solutions ?></div>
        <div class="stat-label">💡 Approved Solutions</div>
    </a>
    <a href="/admin/solutions.php?tab=pending" class="stat-card amber">
        <div class="stat-number" id="stat-pending_sol"><?= $pending_sol ?></div>
        <div class="stat-label">⏳ Pending Review</div>
    </a>
    <a href="/admin/pending_flags.php" class="stat-card red">
        <div class="stat-number" id="stat-open_flags"><?= $open_flags ?></div>
        <div class="stat-label">🚩 Open Flags</div>
    </a>
    <a href="/admin/announcements.php" class="stat-card">
        <div class="stat-number" id="stat-active_ann"><?= $active_ann ?></div>
        <div class="stat-label">📢 Active Announcements</div>
    </a>
</div>

<div class="card">
    <div class="card-title">Quick Actions</div>
    <div style="display:flex;flex-wrap:wrap;gap:12px">
        <a href="/admin/solutions.php"    class="btn btn-primary">💡 Add Solution</a>
        <a href="/admin/categories.php"   class="btn btn-secondary">🗂️ Add Category</a>
        <a href="/admin/announcements.php" class="btn btn-secondary">📢 Add Announcement</a>
        <a href="/admin/pending_flags.php" class="btn btn-warning">🚩 View Flags</a>
    </div>
</div>

</div><!-- end dashboard-stats -->

<?php require_once __DIR__ . '/../includes/footer.php'; ?>