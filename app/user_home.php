<?php
require_once __DIR__ . '/includes/auth_guard.php';
// No require_role here — all logged in users can access this
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Knowledge Base</title>
    <style>
        body { font-family: sans-serif; padding: 40px; background: #f5f5f5; }
        .card { background: white; padding: 30px; border-radius: 8px; max-width: 700px; }
        h2 { color: #16a34a; }
        .role-badge { display: inline-block; background: #16a34a; color: white; padding: 4px 12px; border-radius: 20px; font-size: 13px; margin-left: 10px; }
        .logout { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #dc2626; color: white; text-decoration: none; border-radius: 6px; }
        p { font-size: 16px; line-height: 1.6; }
    </style>
</head>
<body>
<div class="card">
    <h2>
        Welcome, <?= htmlspecialchars(current_user_name()) ?>
        <span class="role-badge">User</span>
    </h2>
    <p>You are logged in as: <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></p>
    <p>The full search and solution page will be built in Phase 5.</p>

    <a href="/includes/logout.php" class="logout">Logout</a>
</div>
</body>
</html>