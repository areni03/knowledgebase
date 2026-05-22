<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (isset($_SESSION['user_id'])) { header("Location: /dashboard.php"); exit(); }
$error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — G&G Support Portal</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        body { background: linear-gradient(135deg, #1e3a5f 0%, #1a56db 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .login-wrap { width: 100%; max-width: 460px; }
        .login-logo { text-align: center; margin-bottom: 28px; }
        .login-logo h1 { color: white; font-size: 1.7rem; margin-bottom: 6px; }
        .login-logo p  { color: rgba(255,255,255,0.75); font-size: 0.95rem; }
        .login-card { background: white; border-radius: 16px; padding: 40px; box-shadow: 0 20px 60px rgba(0,0,0,0.25); }
        .login-card h2 { font-size: 1.3rem; color: #1a202c; margin-bottom: 28px; text-align: center; }
        .login-footer { text-align: center; margin-top: 20px; font-size: 0.82rem; color: rgba(255,255,255,0.6); }
    </style>
</head>
<body>
<div class="login-wrap">

    <div class="login-logo">
        <h1>🛡️ G&G Support Portal</h1>
        <p>Government Support & Solutions Portal</p>
    </div>

    <div class="login-card">
        <h2>Sign in to your account</h2>

        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= $error ?></div>
        <?php endif; ?>

        <form action="/includes/auth.php" method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= $_SESSION['csrf_token'] = bin2hex(random_bytes(32)) ?>">

            <div class="form-group">
                <label class="form-label" for="username">
                    Username <span class="required">*</span>
                </label>
                <input class="form-control" type="text" id="username" name="username"
                       placeholder="Enter your username" required autocomplete="username" autofocus>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">
                    Password <span class="required">*</span>
                </label>
                <input class="form-control" type="password" id="password" name="password"
                       placeholder="Enter your password" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;margin-top:8px;font-size:1.05rem">
                🔑 Login
            </button>
        </form>
    </div>

    <div class="login-footer">
        If you cannot log in, contact your system administrator.
    </div>

</div>
</body>
</html>