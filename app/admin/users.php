<?php
// ============================================================
// admin/users.php
// Manage users — add, change role, activate/deactivate, delete
// Accessible by: system_admin ONLY
// ============================================================

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/db.php';
require_role(['system_admin']);

$message = '';
$error   = '';

// ── Handle POST actions ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ADD new user
    if ($action === 'add') {
        $full_name = trim($_POST['full_name'] ?? '');
        $username  = trim($_POST['username']  ?? '');
        $email     = trim($_POST['email']     ?? '');
        $password  = $_POST['password']       ?? '';
        $role      = $_POST['role']           ?? 'user';

        // Validate
        if (empty($full_name) || empty($username) || empty($email) || empty($password)) {
            $error = "All fields are required.";
        } elseif (!in_array($role, ['system_admin', 'admin', 'user'])) {
            $error = "Invalid role selected.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } else {
            // Check username and email are unique
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $error = "Username or email already exists.";
            } else {
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (full_name, username, email, password, role)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$full_name, $username, $email, $hashed, $role]);
                $message = "User <strong>" . htmlspecialchars($username) . "</strong> created successfully.";
            }
        }
    }

    // CHANGE ROLE
    elseif ($action === 'change_role') {
        $id   = (int)($_POST['id'] ?? 0);
        $role = $_POST['role'] ?? '';

        // Prevent changing your own role
        if ($id === current_user_id()) {
            $error = "You cannot change your own role.";
        } elseif (!in_array($role, ['system_admin', 'admin', 'user'])) {
            $error = "Invalid role.";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$role, $id]);
            $message = "User role updated successfully.";
        }
    }

    // TOGGLE ACTIVE / INACTIVE
    elseif ($action === 'toggle_active') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id === current_user_id()) {
            $error = "You cannot deactivate your own account.";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
            $stmt->execute([$id]);
            $message = "User status updated.";
        }
    }

    // DELETE user
    elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id === current_user_id()) {
            $error = "You cannot delete your own account.";
        } else {
            // Check if user has submitted any solutions
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM solutions WHERE submitted_by = ?");
            $stmt->execute([$id]);
            $count = $stmt->fetchColumn();

            if ($count > 0) {
                $error = "Cannot delete — this user has submitted $count solution(s). Deactivate the account instead.";
            } else {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $message = "User deleted successfully.";
            }
        }
    }
}

// Fetch all users
$users = $pdo->query("
    SELECT id, full_name, username, email, role, is_active, created_at
    FROM users
    ORDER BY role ASC, full_name ASC
")->fetchAll();

$role_colors = [
    'system_admin' => '#7c3aed',
    'admin'        => '#0891b2',
    'user'         => '#16a34a',
];
$role_labels = [
    'system_admin' => 'System Admin',
    'admin'        => 'Admin',
    'user'         => 'User',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management</title>
    <style>
        body { font-family: sans-serif; background: #f5f5f5; margin: 0; padding: 24px; }
        h2 { color: #1a56db; margin-top: 0; }
        .card { background: white; border-radius: 8px; padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .message { background: #ecfdf5; border: 1px solid #6ee7b7; color: #065f46; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
        .error   { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        label { display: block; font-size: 14px; font-weight: bold; margin-bottom: 4px; color: #333; }
        input, select { width: 100%; padding: 10px; font-size: 15px; border: 1px solid #ccc; border-radius: 6px; margin-bottom: 14px; box-sizing: border-box; }
        .btn { padding: 10px 22px; font-size: 15px; border: none; border-radius: 6px; cursor: pointer; }
        .btn-primary { background: #1a56db; color: white; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { background: #f1f5f9; text-align: left; padding: 10px 12px; border-bottom: 2px solid #e2e8f0; }
        td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        tr:hover td { background: #f8fafc; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; color: white; }
        .inactive { opacity: 0.5; }
        .nav { margin-bottom: 20px; }
        .nav a { margin-right: 16px; color: #1a56db; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>

<div class="nav">
    <a href="/admin/system_dashboard.php">← Dashboard</a>
    <a href="/admin/categories.php">Category Management</a>
    <a href="/admin/solutions.php">Solution Management</a>
    <a href="/admin/announcements.php">Announcement Management</a>
    <a href="/includes/logout.php" style="color:#dc2626">Logout</a>
</div>

<h2>User Management</h2>

<?php if ($message): ?><div class="message"><?= $message ?></div><?php endif; ?>
<?php if ($error):   ?><div class="error"><?= $error ?></div><?php endif; ?>

<!-- ADD USER FORM -->
<div class="card">
    <h3 style="margin-top:0">Add New User</h3>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
            <div>
                <label>Full Name</label>
                <input type="text" name="full_name" placeholder="Full name" required>
            </div>
            <div>
                <label>Username</label>
                <input type="text" name="username" placeholder="Username" required>
            </div>
            <div>
                <label>Email</label>
                <input type="email" name="email" placeholder="Email address" required>
            </div>
            <div>
                <label>Password</label>
                <input type="password" name="password" placeholder="Min 6 characters" required>
            </div>
        </div>
        <label>Role</label>
        <select name="role" style="max-width:300px">
            <option value="user">User</option>
            <option value="admin">Admin</option>
            <option value="system_admin">System Admin</option>
        </select><br>
        <button type="submit" class="btn btn-primary">Create User</button>
    </form>
</div>

<!-- USERS TABLE -->
<div class="card">
    <h3 style="margin-top:0">All Users (<?= count($users) ?>)</h3>
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u):
            $is_me = ($u['id'] === current_user_id());
        ?>
            <tr class="<?= $u['is_active'] ? '' : 'inactive' ?>">
                <td><?= htmlspecialchars($u['full_name']) ?> <?= $is_me ? '<span style="font-size:11px;color:#888">(you)</span>' : '' ?></td>
                <td><?= htmlspecialchars($u['username']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td>
                    <span class="badge" style="background:<?= $role_colors[$u['role']] ?>">
                        <?= $role_labels[$u['role']] ?>
                    </span>
                </td>
                <td><?= $u['is_active'] ? '<span style="color:green">Active</span>' : '<span style="color:red">Inactive</span>' ?></td>
                <td>
                    <?php if (!$is_me): ?>
                    <!-- Change role -->
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="change_role">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <select name="role" style="padding:4px;font-size:13px;width:auto;margin:0">
                            <option value="user"         <?= $u['role']==='user'         ? 'selected':'' ?>>User</option>
                            <option value="admin"        <?= $u['role']==='admin'        ? 'selected':'' ?>>Admin</option>
                            <option value="system_admin" <?= $u['role']==='system_admin' ? 'selected':'' ?>>System Admin</option>
                        </select>
                        <button type="submit" style="padding:4px 8px;font-size:12px;background:#1a56db;color:white;border:none;border-radius:4px;cursor:pointer">Update</button>
                    </form>

                    <!-- Toggle active -->
                    <form method="POST" style="display:inline;margin-left:4px">
                        <input type="hidden" name="action" value="toggle_active">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <button type="submit" style="padding:4px 8px;font-size:12px;background:<?= $u['is_active'] ? '#f59e0b' : '#16a34a' ?>;color:white;border:none;border-radius:4px;cursor:pointer">
                            <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
                        </button>
                    </form>

                    <!-- Delete -->
                    <form method="POST" style="display:inline;margin-left:4px" onsubmit="return confirm('Delete this user permanently?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <button type="submit" style="padding:4px 8px;font-size:12px;background:#dc2626;color:white;border:none;border-radius:4px;cursor:pointer">Delete</button>
                    </form>
                    <?php else: ?>
                        <span style="color:#888;font-size:12px">Cannot modify own account</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>