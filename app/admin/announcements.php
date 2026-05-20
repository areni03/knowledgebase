<?php
// ============================================================
// admin/announcements.php
// Add, edit, delete announcements and change their priority order
// Accessible by: system_admin, admin
// ============================================================

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/db.php';
require_role(['system_admin', 'admin']);

$message = '';
$error   = '';
$edit    = null; // holds the announcement being edited

// ── Handle POST actions ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ADD
    if ($action === 'add') {
        $title   = trim($_POST['title']   ?? '');
        $content = trim($_POST['content'] ?? '');

        if (empty($title) || empty($content)) {
            $error = "Title and content are required.";
        } else {
            // New announcement gets lowest priority (shown last)
            $stmt = $pdo->query("SELECT COALESCE(MAX(priority), 0) + 1 FROM announcements");
            $next_priority = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("
                INSERT INTO announcements (title, content, priority, is_active, created_by)
                VALUES (?, ?, ?, 1, ?)
            ");
            $stmt->execute([$title, $content, $next_priority, current_user_id()]);
            $message = "Announcement <strong>" . htmlspecialchars($title) . "</strong> added.";
        }
    }

    // SAVE EDIT
    elseif ($action === 'save_edit') {
        $id      = (int)($_POST['id']      ?? 0);
        $title   = trim($_POST['title']    ?? '');
        $content = trim($_POST['content']  ?? '');

        if (empty($title) || empty($content) || $id <= 0) {
            $error = "Title and content are required.";
        } else {
            $stmt = $pdo->prepare("UPDATE announcements SET title = ?, content = ? WHERE id = ?");
            $stmt->execute([$title, $content, $id]);
            $message = "Announcement updated.";
        }
    }

    // DELETE
    elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Announcement deleted.";
    }

    // TOGGLE ACTIVE
    elseif ($action === 'toggle_active') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE announcements SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Announcement status updated.";
    }

    // MOVE UP — swap priority with the item above
    elseif ($action === 'move_up') {
        $id       = (int)($_POST['id']       ?? 0);
        $priority = (int)($_POST['priority'] ?? 0);

        // Find the item just above (lower priority number)
        $stmt = $pdo->prepare("
            SELECT id, priority FROM announcements
            WHERE priority < ?
            ORDER BY priority DESC
            LIMIT 1
        ");
        $stmt->execute([$priority]);
        $above = $stmt->fetch();

        if ($above) {
            // Swap priorities
            $pdo->prepare("UPDATE announcements SET priority = ? WHERE id = ?")->execute([$above['priority'], $id]);
            $pdo->prepare("UPDATE announcements SET priority = ? WHERE id = ?")->execute([$priority, $above['id']]);
            $message = "Priority updated.";
        }
    }

    // MOVE DOWN — swap priority with the item below
    elseif ($action === 'move_down') {
        $id       = (int)($_POST['id']       ?? 0);
        $priority = (int)($_POST['priority'] ?? 0);

        $stmt = $pdo->prepare("
            SELECT id, priority FROM announcements
            WHERE priority > ?
            ORDER BY priority ASC
            LIMIT 1
        ");
        $stmt->execute([$priority]);
        $below = $stmt->fetch();

        if ($below) {
            $pdo->prepare("UPDATE announcements SET priority = ? WHERE id = ?")->execute([$below['priority'], $id]);
            $pdo->prepare("UPDATE announcements SET priority = ? WHERE id = ?")->execute([$priority, $below['id']]);
            $message = "Priority updated.";
        }
    }
}

// Load edit form if requested
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM announcements WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

// Fetch all announcements ordered by priority
$announcements = $pdo->query("
    SELECT a.*, u.full_name AS created_by_name
    FROM announcements a
    LEFT JOIN users u ON u.id = a.created_by
    ORDER BY a.priority ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcement Management</title>
    <style>
        body { font-family: sans-serif; background: #f5f5f5; margin: 0; padding: 24px; }
        h2 { color: #1a56db; margin-top: 0; }
        .card { background: white; border-radius: 8px; padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .message { background: #ecfdf5; border: 1px solid #6ee7b7; color: #065f46; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
        .error   { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
        label { display: block; font-size: 14px; font-weight: bold; margin-bottom: 4px; color: #333; }
        input[type=text], textarea { width: 100%; padding: 10px; font-size: 15px; border: 1px solid #ccc; border-radius: 6px; margin-bottom: 14px; box-sizing: border-box; }
        textarea { height: 100px; resize: vertical; }
        .btn { padding: 10px 22px; font-size: 15px; border: none; border-radius: 6px; cursor: pointer; }
        .btn-primary { background: #1a56db; color: white; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { background: #f1f5f9; text-align: left; padding: 10px 12px; border-bottom: 2px solid #e2e8f0; }
        td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .priority-num { display: inline-block; width: 28px; height: 28px; background: #1a56db; color: white; border-radius: 50%; text-align: center; line-height: 28px; font-size: 13px; font-weight: bold; }
        .inactive-row { opacity: 0.5; }
        .nav { margin-bottom: 20px; }
        .nav a { margin-right: 16px; color: #1a56db; text-decoration: none; font-size: 14px; }
        .arrow-btn { padding: 3px 8px; font-size: 14px; background: #f1f5f9; border: 1px solid #ccc; border-radius: 4px; cursor: pointer; }
        .arrow-btn:hover { background: #e2e8f0; }
    </style>
</head>
<body>

<div class="nav">
    <a href="/admin/system_dashboard.php">← Dashboard</a>
    <a href="/admin/categories.php">Categories</a>
    <a href="/admin/users.php">Users</a>
    <a href="/admin/solutions.php">Solutions</a>
    <a href="/includes/logout.php" style="color:#dc2626">Logout</a>
</div>

<h2>Announcement Management</h2>

<?php if ($message): ?><div class="message"><?= $message ?></div><?php endif; ?>
<?php if ($error):   ?><div class="error"><?= $error ?></div><?php endif; ?>

<!-- ADD / EDIT FORM -->
<div class="card">
    <h3 style="margin-top:0"><?= $edit ? 'Edit Announcement' : 'Add New Announcement' ?></h3>
    <form method="POST">
        <input type="hidden" name="action" value="<?= $edit ? 'save_edit' : 'add' ?>">
        <?php if ($edit): ?>
            <input type="hidden" name="id" value="<?= $edit['id'] ?>">
        <?php endif; ?>

        <label>Title</label>
        <input type="text" name="title" placeholder="Announcement title" required
               value="<?= htmlspecialchars($edit['title'] ?? '') ?>">

        <label>Content</label>
        <textarea name="content" placeholder="Announcement content" required><?= htmlspecialchars($edit['content'] ?? '') ?></textarea>

        <button type="submit" class="btn btn-primary">
            <?= $edit ? 'Save Changes' : 'Add Announcement' ?>
        </button>
        <?php if ($edit): ?>
            <a href="/admin/announcements.php" style="margin-left:12px;color:#888;font-size:14px">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<!-- ANNOUNCEMENTS TABLE -->
<div class="card">
    <h3 style="margin-top:0">
        All Announcements
        <span style="font-size:13px;font-weight:normal;color:#888;margin-left:8px">
            Lower priority number = shown first to users
        </span>
    </h3>
    <?php if (empty($announcements)): ?>
        <p style="color:#888">No announcements yet.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th style="width:60px">Priority</th>
                <th>Title</th>
                <th>Content</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($announcements as $i => $ann): ?>
            <tr class="<?= $ann['is_active'] ? '' : 'inactive-row' ?>">
                <td>
                    <span class="priority-num"><?= $ann['priority'] ?></span>
                    <!-- Move up/down arrows -->
                    <div style="display:inline-block;margin-left:6px;vertical-align:middle">
                        <?php if ($i > 0): ?>
                        <form method="POST" style="display:block;margin:1px 0">
                            <input type="hidden" name="action" value="move_up">
                            <input type="hidden" name="id" value="<?= $ann['id'] ?>">
                            <input type="hidden" name="priority" value="<?= $ann['priority'] ?>">
                            <button type="submit" class="arrow-btn" title="Move up">▲</button>
                        </form>
                        <?php endif; ?>
                        <?php if ($i < count($announcements) - 1): ?>
                        <form method="POST" style="display:block;margin:1px 0">
                            <input type="hidden" name="action" value="move_down">
                            <input type="hidden" name="id" value="<?= $ann['id'] ?>">
                            <input type="hidden" name="priority" value="<?= $ann['priority'] ?>">
                            <button type="submit" class="arrow-btn" title="Move down">▼</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
                <td><strong><?= htmlspecialchars($ann['title']) ?></strong></td>
                <td style="max-width:300px;color:#555"><?= htmlspecialchars(substr($ann['content'], 0, 100)) ?>...</td>
                <td><?= $ann['is_active'] ? '<span style="color:green">Active</span>' : '<span style="color:#888">Inactive</span>' ?></td>
                <td>
                    <!-- Edit -->
                    <a href="/admin/announcements.php?edit=<?= $ann['id'] ?>"
                       style="padding:4px 10px;font-size:12px;background:#1a56db;color:white;border-radius:4px;text-decoration:none">Edit</a>

                    <!-- Toggle active -->
                    <form method="POST" style="display:inline;margin-left:4px">
                        <input type="hidden" name="action" value="toggle_active">
                        <input type="hidden" name="id" value="<?= $ann['id'] ?>">
                        <button type="submit" style="padding:4px 8px;font-size:12px;background:<?= $ann['is_active'] ? '#f59e0b' : '#16a34a' ?>;color:white;border:none;border-radius:4px;cursor:pointer">
                            <?= $ann['is_active'] ? 'Deactivate' : 'Activate' ?>
                        </button>
                    </form>

                    <!-- Delete -->
                    <form method="POST" style="display:inline;margin-left:4px" onsubmit="return confirm('Delete this announcement?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $ann['id'] ?>">
                        <button type="submit" style="padding:4px 8px;font-size:12px;background:#dc2626;color:white;border:none;border-radius:4px;cursor:pointer">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

</body>
</html>