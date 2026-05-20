<?php
// ============================================================
// includes/search.php
// Called by JS live search via fetch()
// Returns matching approved solutions as JSON
// ============================================================

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

$query = trim($_GET['q'] ?? '');

if (strlen($query) < 2) {
    echo json_encode([]);
    exit();
}

// Regular users never see requires_admin solutions
$admin_filter = in_array(current_role(), ['system_admin', 'admin'])
    ? ''
    : 'AND s.requires_admin = 0';

$stmt = $pdo->prepare("
    SELECT s.id, s.question, s.answer, c.name AS category_name
    FROM solutions s
    LEFT JOIN categories c ON c.id = s.category_id
    WHERE s.status = 'approved'
    $admin_filter
    AND (s.question LIKE ? OR s.answer LIKE ?)
    ORDER BY s.created_at DESC
    LIMIT 10
");

$like = '%' . $query . '%';
$stmt->execute([$like, $like]);
$results = $stmt->fetchAll();

echo json_encode($results);