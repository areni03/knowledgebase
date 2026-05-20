<?php
// ============================================================
// includes/submit_answer.php
// AJAX endpoint — called by JS answer form
// Returns JSON success or error
// ============================================================

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

$question    = trim($_POST['question']    ?? '');
$answer      = trim($_POST['answer_text'] ?? '');
$category_id = (int)($_POST['category_id'] ?? 0);

if (empty($question) || empty($answer)) {
    echo json_encode(['success' => false, 'message' => 'Question and answer are both required.']);
    exit();
}

if ($category_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Please select a category.']);
    exit();
}

$stmt = $pdo->prepare("
    INSERT INTO solutions (question, answer, category_id, submitted_by, status, requires_admin)
    VALUES (?, ?, ?, ?, 'pending', 0)
");
$stmt->execute([$question, $answer, $category_id, current_user_id()]);

echo json_encode([
    'success' => true,
    'message' => 'Your answer has been submitted for review. It will appear once approved by an admin.'
]);