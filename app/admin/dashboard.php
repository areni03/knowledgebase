<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_role(['system_admin', 'admin']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <style>
        body { font-family: sans-serif; padding: 40px; background: #f5f5f5; }
        .card { background: white; padding: 30px; border-radius: 8px; max-width: 700px; }
        h2 { color: #0891b2; }
        .role-badge { display: inline-block; background: #0891b2; color: white; padding: 4px 12px; border-radius: 20px; font-size: 13px; margin-left: 10px; }
        ul { margin-top: 20px; line-height: 2; font-size: 16px; }
        a { color: #0891b2; }
        .logout { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #dc2626; color: white; text-decoration: none; border-radius: 6px; }
    </style>
</head>
<body>
<div class="card">
    <h2>
        Welcome, <?= htmlspecialchars(current_user_name()) ?>
        <span class="role-badge">Admin</span>
    </h2>
    <p>You are logged in as: <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></p>

    <p><strong>Modules available to you:</strong></p>
    <ul>
        <li><a href="/admin/categories.php">Category Management</a></li>
        <li><a href="/admin/solutions.php">Solution Management</a></li>
        <li><a href="/admin/announcements.php">Announcement Management</a></li>
    </ul>

    <a href="/includes/logout.php" class="logout">Logout</a>
</div>
</body>
</html>