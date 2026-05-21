<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/db.php';
require_role(['system_admin', 'admin']);

$page_title = 'Announcement Management';
$active_nav = 'announcements';
$message = '';
$error   = '';
$edit    = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title   = trim($_POST['title']   ?? '');
        $content = trim($_POST['content'] ?? '');
        if (empty($title) || empty($content)) {
            $error = "Title and content are required.";
        } else {
            $stmt = $pdo->query("SELECT COALESCE(MAX(priority),0)+1 FROM announcements");
            $next = (int)$stmt->fetchColumn();
            $pdo->prepare("INSERT INTO announcements (title,content,priority,is_active,created_by) VALUES (?,?,?,1,?)")
                ->execute([$title, $content, $next, current_user_id()]);
            $message = "Announcement <strong>" . htmlspecialchars($title) . "</strong> added.";
        }
    }
    elseif ($action === 'save_edit') {
        $id      = (int)($_POST['id']      ?? 0);
        $title   = trim($_POST['title']    ?? '');
        $content = trim($_POST['content']  ?? '');
        if (empty($title) || empty($content) || $id <= 0) {
            $error = "Title and content are required.";
        } else {
            $pdo->prepare("UPDATE announcements SET title=?, content=? WHERE id=?")
                ->execute([$title, $content, $id]);
            $message = "Announcement updated.";
        }
    }
    elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM announcements WHERE id=?")->execute([$id]);
        $message = "Announcement deleted.";
    }
    elseif ($action === 'toggle_active') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE announcements SET is_active = NOT is_active WHERE id=?")->execute([$id]);
        $message = "Status updated.";
    }
    elseif ($action === 'move_up') {
        $id = (int)($_POST['id'] ?? 0);
        $priority = (int)($_POST['priority'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, priority FROM announcements WHERE priority < ? ORDER BY priority DESC LIMIT 1");
        $stmt->execute([$priority]);
        $above = $stmt->fetch();
        if ($above) {
            $pdo->prepare("UPDATE announcements SET priority=? WHERE id=?")->execute([$above['priority'], $id]);
            $pdo->prepare("UPDATE announcements SET priority=? WHERE id=?")->execute([$priority, $above['id']]);
            $message = "Priority updated.";
        }
    }
    elseif ($action === 'move_down') {
        $id = (int)($_POST['id'] ?? 0);
        $priority = (int)($_POST['priority'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, priority FROM announcements WHERE priority > ? ORDER BY priority ASC LIMIT 1");
        $stmt->execute([$priority]);
        $below = $stmt->fetch();
        if ($below) {
            $pdo->prepare("UPDATE announcements SET priority=? WHERE id=?")->execute([$below['priority'], $id]);
            $pdo->prepare("UPDATE announcements SET priority=? WHERE id=?")->execute([$priority, $below['id']]);
            $message = "Priority updated.";
        }
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM announcements WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

$announcements = $pdo->query("
    SELECT a.*, u.full_name AS created_by_name
    FROM announcements a
    LEFT JOIN users u ON u.id = a.created_by
    ORDER BY a.priority ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-topbar">
    <div>
        <div class="page-title">Announcement Management</div>
        <div class="breadcrumb">
            <a href="/admin/system_dashboard.php">Dashboard</a>
            <span>›</span> Announcements
        </div>
    </div>
    <div style="font-size:0.85rem;color:#718096">
        <?= count($announcements) ?> announcement(s) total
    </div>
</div>

<?php if ($message): ?><div class="alert alert-success">✅ <?= $message ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error">⚠️ <?= $error ?></div><?php endif; ?>

<!-- ADD / EDIT FORM -->
<div class="card">
    <div class="card-title"><?= $edit ? '✏️ Edit Announcement' : '➕ Add New Announcement' ?></div>
    <form method="POST">
        <input type="hidden" name="action" value="<?= $edit ? 'save_edit' : 'add' ?>">
        <?php if ($edit): ?>
            <input type="hidden" name="id" value="<?= $edit['id'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label class="form-label">Title <span class="required">*</span></label>
            <input type="text" name="title" class="form-control"
                   placeholder="Announcement title" required
                   value="<?= htmlspecialchars($edit['title'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label class="form-label">Content <span class="required">*</span></label>
            <textarea name="content" class="form-control"
                      placeholder="Announcement content" required><?= htmlspecialchars($edit['content'] ?? '') ?></textarea>
            <div class="form-hint">This will appear in the notification bar for all users.</div>
        </div>

        <div style="display:flex;gap:12px;align-items:center">
            <button type="submit" class="btn btn-primary">
                <?= $edit ? '💾 Save Changes' : '📢 Add Announcement' ?>
            </button>
            <?php if ($edit): ?>
                <a href="/admin/announcements.php" class="btn btn-secondary">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- ANNOUNCEMENTS TABLE -->
<div class="card">
    <div class="card-title">
        All Announcements
        <span style="font-size:0.8rem;font-weight:400;color:#718096;margin-left:8px">
            Lower number = shown first to users
        </span>
    </div>

    <?php if (empty($announcements)): ?>
        <div class="alert alert-info">No announcements yet. Add one above.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:100px">Priority</th>
                    <th>Title</th>
                    <th>Content</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($announcements as $i => $ann): ?>
                <tr style="<?= !$ann['is_active'] ? 'opacity:0.5' : '' ?>">
                    <td>
                        <div style="display:flex;align-items:center;gap:8px">
                            <span style="display:inline-flex;align-items:center;justify-content:center;
                                         width:32px;height:32px;border-radius:50%;
                                         background:#1a56db;color:white;font-size:0.85rem;font-weight:700">
                                <?= $ann['priority'] ?>
                            </span>
                            <div style="display:flex;flex-direction:column;gap:2px">
                                <?php if ($i > 0): ?>
                                <form method="POST" style="margin:0">
                                    <input type="hidden" name="action" value="move_up">
                                    <input type="hidden" name="id" value="<?= $ann['id'] ?>">
                                    <input type="hidden" name="priority" value="<?= $ann['priority'] ?>">
                                    <button type="submit" title="Move up"
                                            style="background:#f1f5f9;border:1px solid #e2e8f0;border-radius:4px;
                                                   padding:1px 7px;cursor:pointer;font-size:0.75rem;line-height:1.4">▲</button>
                                </form>
                                <?php endif; ?>
                                <?php if ($i < count($announcements) - 1): ?>
                                <form method="POST" style="margin:0">
                                    <input type="hidden" name="action" value="move_down">
                                    <input type="hidden" name="id" value="<?= $ann['id'] ?>">
                                    <input type="hidden" name="priority" value="<?= $ann['priority'] ?>">
                                    <button type="submit" title="Move down"
                                            style="background:#f1f5f9;border:1px solid #e2e8f0;border-radius:4px;
                                                   padding:1px 7px;cursor:pointer;font-size:0.75rem;line-height:1.4">▼</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><strong><?= htmlspecialchars($ann['title']) ?></strong></td>
                    <td style="max-width:280px;color:#718096;font-size:0.88rem">
                        <?= htmlspecialchars(substr($ann['content'], 0, 90)) ?>...
                    </td>
                    <td>
                        <?php if ($ann['is_active']): ?>
                            <span class="badge badge-green">Active</span>
                        <?php else: ?>
                            <span class="badge badge-gray">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display:flex;gap:8px;flex-wrap:wrap">
                            <!-- Edit -->
                            <a href="?edit=<?= $ann['id'] ?>" class="btn btn-primary btn-sm">✏️ Edit</a>

                            <!-- Toggle -->
                            <form method="POST">
                                <input type="hidden" name="action" value="toggle_active">
                                <input type="hidden" name="id" value="<?= $ann['id'] ?>">
                                <button type="submit" class="btn btn-sm <?= $ann['is_active'] ? 'btn-warning' : 'btn-success' ?>">
                                    <?= $ann['is_active'] ? 'Deactivate' : 'Activate' ?>
                                </button>
                            </form>

                            <!-- Delete -->
                            <form method="POST"
                                  data-confirm="Delete announcement &quot;<?= htmlspecialchars($ann['title']) ?>&quot;? This cannot be undone.">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $ann['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">🗑️ Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>