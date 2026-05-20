<?php
// ============================================================
// includes/get_stats.php
// Called by JS dashboard auto-refresh every 60 seconds
// Returns latest counts as JSON
// ============================================================

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/db.php';
require_role(['system_admin', 'admin']);

header('Content-Type: application/json');

echo json_encode([
    'total_users'     => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'total_solutions' => (int)$pdo->query("SELECT COUNT(*) FROM solutions WHERE status='approved'")->fetchColumn(),
    'pending_sol'     => (int)$pdo->query("SELECT COUNT(*) FROM solutions WHERE status='pending'")->fetchColumn(),
    'open_flags'      => (int)$pdo->query("SELECT COUNT(*) FROM flags WHERE status='open'")->fetchColumn(),
    'total_cats'      => (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
    'active_ann'      => (int)$pdo->query("SELECT COUNT(*) FROM announcements WHERE is_active=1")->fetchColumn(),
]);