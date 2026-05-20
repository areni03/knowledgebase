<?php
// ============================================================
// includes/submit_flag.php
// AJAX endpoint — called by JS flag form
// Returns JSON success or error
// ============================================================

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

$question = trim($_POST['flag_question'] ?? '');

if (empty($question)) {
    echo json_encode(['success' => false, 'message' => 'Please enter your question.']);
    exit();
}

// Check if same user already flagged the same question recently
$stmt = $pdo->prepare("
    SELECT id FROM flags
    WHERE raised_by = ? AND question = ? AND status = 'open'
    LIMIT 1
");
$stmt->execute([current_user_id(), $question]);

if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'You have already raised a flag for this question.']);
    exit();
}

$stmt = $pdo->prepare("INSERT INTO flags (question, raised_by) VALUES (?, ?)");
$stmt->execute([$question, current_user_id()]);

echo json_encode([
    'success' => true,
    'message' => 'Your question has been flagged. Our team will respond within 24 hours.'
]);