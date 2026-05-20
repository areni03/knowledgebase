<?php
// ============================================================
// index.php — Login page
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If already logged in, go to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: /dashboard.php");
    exit();
}

// Grab error message from URL if any
$error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Knowledge Base — Login</title>
    <style>
        body { font-family: sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .box { background: white; padding: 40px; border-radius: 8px; width: 100%; max-width: 400px; box-shadow: 0 2px 12px rgba(0,0,0,0.1); }
        h2 { margin: 0 0 24px; font-size: 22px; color: #333; }
        label { display: block; margin-bottom: 6px; font-size: 15px; color: #444; font-weight: bold; }
        input { width: 100%; padding: 12px; font-size: 16px; border: 1px solid #ccc; border-radius: 6px; margin-bottom: 18px; box-sizing: border-box; }
        button { width: 100%; padding: 14px; font-size: 17px; background: #1a56db; color: white; border: none; border-radius: 6px; cursor: pointer; }
        button:hover { background: #1447b5; }
        .error { background: #fee; border: 1px solid #f99; color: #c00; padding: 12px; border-radius: 6px; margin-bottom: 18px; font-size: 14px; }
    </style>
</head>
<body>
<div class="box">
    <h2>Knowledge Base Login</h2>

    <?php if ($error): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>

    <form action="/includes/auth.php" method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= $_SESSION['csrf_token'] = bin2hex(random_bytes(32)) ?>">

        <label for="username">Username</label>
        <input type="text" id="username" name="username"
               placeholder="Enter your username" required autocomplete="username">

        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               placeholder="Enter your password" required autocomplete="current-password">

        <button type="submit">Login</button>
    </form>
</div>
</body>
</html>