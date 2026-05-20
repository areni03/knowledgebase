<?php
// ============================================================
// includes/upload_image.php
// Handles image uploads from TinyMCE editor
// Only accessible to logged-in admins
// ============================================================

require_once __DIR__ . '/auth_guard.php';
require_role(['system_admin', 'admin']);

$upload_dir = __DIR__ . '/../uploads/';

// Allowed image types
$allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];

    // Validate type
    if (!in_array($file['type'], $allowed)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid file type. Only JPG, PNG, GIF, WEBP allowed.']);
        exit();
    }

    // Validate size — max 2MB
    if ($file['size'] > 2 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(['error' => 'File too large. Maximum size is 2MB.']);
        exit();
    }

    // Generate unique filename to prevent overwrites
    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('img_', true) . '.' . strtolower($ext);
    $filepath = $upload_dir . $filename;

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        // TinyMCE expects this exact JSON response format
        echo json_encode(['location' => '/uploads/' . $filename]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Upload failed. Check folder permissions.']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'No file received.']);
}