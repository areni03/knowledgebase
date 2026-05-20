<?php
// ============================================================
// includes/get_categories.php
// Called by JS category chain dropdown via fetch()
// Returns JSON array of child categories for a given parent_id
// ============================================================

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

$parent_id = isset($_GET['parent_id']) ? (int)$_GET['parent_id'] : 0;

if ($parent_id <= 0) {
    echo json_encode([]);
    exit();
}

$stmt = $pdo->prepare("
    SELECT id, name FROM categories
    WHERE parent_id = ?
    ORDER BY name ASC
");
$stmt->execute([$parent_id]);
$rows = $stmt->fetchAll();

echo json_encode($rows);