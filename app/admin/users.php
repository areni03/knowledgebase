<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/db.php';
require_role(['system_admin']);

$page_title = 'User Management';
$active_nav = 'users';
$message = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $full_name = trim($_POST['full_name'] ?? '');
        $username  = trim($_POST['username']  ?? '');
        $email     = trim($_POST['email']     ?? '');
        $password  = $_POST['password']       ?? '';
        $role      = $_POST['role']           ?? 'user';

        if (empty($full_name) || empty($username) || empty($email) || empty($password)) {
            $error = "All fields are required.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } elseif (!in_array($role, ['system_admin','admin','user'])) {
            $error = "Invalid role selected.";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $error = "Username or email already exists.";
            } else {
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $pdo->prepare("INSERT INTO users (full_name, username, email, password, role) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$full_name, $username, $email, $hashed, $role]);
                $message = "User <strong>" . htmlspecialchars($username) . "</strong> created successfully.";
            }
        }
    }
    elseif ($action === 'change_role') {
        $id   = (int)($_POST['id'] ?? 0);
        $role = $_POST['role'] ?? '';
        if ($id === current_user_id()) { $error = "You cannot change your own role."; }
        elseif (!in_array($role, ['system_admin','admin','user'])) { $error = "Invalid role."; }
        else {
            $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $id]);
            $message = "User role updated.";
        }
    }
    elseif ($action === 'toggle_active') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === current_user_id()) { $error = "You cannot deactivate your own account."; }
        else {
            $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
            $message = "User status updated.";
        }
    }
    elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === current_user_id()) { $error = "You cannot delete your own account."; }
        else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM solutions WHERE submitted_by = ?");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Cannot delete — this user has submitted solutions. Deactivate instead.";
            } else {
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
                $message = "User deleted successfully.";
            }
        }
    }
}

$users = $pdo->query("
    SELECT id, full_name, username, email, role, is_active, created_at
    FROM users ORDER BY role ASC, full_name ASC
")->fetchAll();

$role_badge = [
    'system_admin' => ['label' => 'System Admin', 'class' => 'badge-purple'],
    'admin'        => ['label' => 'Admin',         'class' => 'badge-blue'],
    'user'         => ['label' => 'User',          'class' => 'badge-green'],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-topbar">
    <div>
        <div class="page-title">User Management</div>
        <div class="breadcrumb">
            <a href="/admin/system_dashboard.php">Dashboard</a>
            <span>›</span> Users
        </div>
    </div>
    <div style="font-size:0.88rem;color:#718096"><?= count($users) ?> users total</div>
</div>

<?php if ($message): ?><div class="alert alert-success">✅ <?= $message ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error">⚠️ <?= $error ?></div><?php endif; ?>

<!-- ADD USER FORM -->
<div class="card">
    <div class="card-title">Add New User</div>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Full Name <span class="required">*</span></label>
                <input type="text" name="full_name" class="form-control" placeholder="Full name" required>
            </div>
            <div class="form-group">
                <label class="form-label">Username <span class="required">*</span></label>
                <input type="text" name="username" class="form-control" placeholder="Username" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email <span class="required">*</span></label>
                <input type="email" name="email" class="form-control" placeholder="Email address" required>
            </div>
            <div class="form-group">
                <label class="form-label">Password <span class="required">*</span></label>
                <input type="password" name="password" class="form-control" placeholder="Min 6 characters" required>
            </div>
        </div>
        <div class="form-group" style="max-width:300px">
            <label class="form-label">Role <span class="required">*</span></label>
            <select name="role" class="form-control">
                <option value="user">User</option>
                <option value="admin">Admin</option>
                <option value="system_admin">System Admin</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">➕ Create User</button>
    </form>
</div>

<!-- USERS TABLE -->
<div class="card">
    <div class="card-title">All Users</div>
    <div class="table-wrap">
        <table class="data-table">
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
                $rb    = $role_badge[$u['role']];
            ?>
                <tr style="<?= !$u['is_active'] ? 'opacity:0.5' : '' ?>">
                    <td>
                        <strong><?= htmlspecialchars($u['full_name']) ?></strong>
                        <?php if ($is_me): ?>
                            <span class="badge badge-gray" style="margin-left:6px">You</span>
                        <?php endif; ?>
                    </td>
                    <td style="color:#718096"><?= htmlspecialchars($u['username']) ?></td>
                    <td style="color:#718096;font-size:0.88rem"><?= htmlspecialchars($u['email']) ?></td>
                    <td>
                        <span class="badge <?= $rb['class'] ?>"><?= $rb['label'] ?></span>
                    </td>
                    <td>
                        <?php if ($u['is_active']): ?>
                            <span style="color:#16a34a;font-weight:600;font-size:0.88rem">● Active</span>
                        <?php else: ?>
                            <span style="color:#dc2626;font-weight:600;font-size:0.88rem">● Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$is_me): ?>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">

                            <!-- Change role -->
                            <form method="POST" style="display:flex;gap:6px;align-items:center">
                                <input type="hidden" name="action" value="change_role">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <select name="role" class="form-control" style="padding:6px 10px;font-size:0.85rem;min-height:auto;width:auto">
                                    <option value="user"         <?= $u['role']==='user'         ? 'selected':'' ?>>User</option>
                                    <option value="admin"        <?= $u['role']==='admin'        ? 'selected':'' ?>>Admin</option>
                                    <option value="system_admin" <?= $u['role']==='system_admin' ? 'selected':'' ?>>System Admin</option>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Update</button>
                            </form>

                            <!-- Toggle active -->
                            <form method="POST">
                                <input type="hidden" name="action" value="toggle_active">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-sm <?= $u['is_active'] ? 'btn-warning' : 'btn-success' ?>">
                                    <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
                                </button>
                            </form>

                            <!-- Delete -->
                            <form method="POST"
                                  data-confirm="Delete user <?= htmlspecialchars($u['full_name']) ?>? This cannot be undone.">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>

                        </div>
                        <?php else: ?>
                            <span style="color:#a0aec0;font-size:0.85rem">Cannot modify own account</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>