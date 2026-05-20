<?php
// ============================================================
// admin/solutions.php
// Add, edit, verify, delete solutions
// Accessible by: system_admin, admin
// ============================================================

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/db.php';
require_role(['system_admin', 'admin']);

$message = '';
$error   = '';
$edit    = null;

// ── Handle POST ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ADD solution
    if ($action === 'add') {
        $question      = trim($_POST['question']      ?? '');
        $answer        = $_POST['answer']             ?? '';   // TinyMCE HTML
        $category_id   = (int)($_POST['category_id'] ?? 0);
        $requires_admin = isset($_POST['requires_admin']) ? 1 : 0;

        if (empty($question) || empty($answer) || $category_id <= 0) {
            $error = "Question, answer and category are all required.";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO solutions
                    (question, answer, category_id, submitted_by, status, requires_admin, verified_by, verified_at)
                VALUES
                    (?, ?, ?, ?, 'approved', ?, ?, NOW())
            ");
            $stmt->execute([
                $question,
                $answer,
                $category_id,
                current_user_id(),
                $requires_admin,
                current_user_id()
            ]);
            $message = "Solution added and approved successfully.";
        }
    }

    // SAVE EDIT
    elseif ($action === 'save_edit') {
        $id             = (int)($_POST['id']           ?? 0);
        $question       = trim($_POST['question']      ?? '');
        $answer         = $_POST['answer']             ?? '';
        $category_id    = (int)($_POST['category_id'] ?? 0);
        $requires_admin = isset($_POST['requires_admin']) ? 1 : 0;

        if (empty($question) || empty($answer) || $category_id <= 0 || $id <= 0) {
            $error = "All fields are required.";
        } else {
            $stmt = $pdo->prepare("
                UPDATE solutions
                SET question = ?, answer = ?, category_id = ?, requires_admin = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$question, $answer, $category_id, $requires_admin, $id]);
            $message = "Solution updated.";
        }
    }

    // APPROVE
    elseif ($action === 'approve') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("
            UPDATE solutions
            SET status = 'approved', verified_by = ?, verified_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([current_user_id(), $id]);
        $message = "Solution approved and is now visible.";
    }

    // REJECT
    elseif ($action === 'reject') {
        $id   = (int)($_POST['id']         ?? 0);
        $note = trim($_POST['admin_note']  ?? '');
        $stmt = $pdo->prepare("
            UPDATE solutions SET status = 'rejected', admin_note = ? WHERE id = ?
        ");
        $stmt->execute([$note, $id]);
        $message = "Solution rejected.";
    }

    // DELETE
    elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM solutions WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Solution deleted.";
    }
}

// Load edit data
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM solutions WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

// Get all categories for dropdown (flat list with depth info)
function get_flat_categories(PDO $pdo): array {
    $stmt = $pdo->query("SELECT id, name, parent_id FROM categories ORDER BY parent_id ASC, name ASC");
    $all = $stmt->fetchAll();
    $lookup = [];
    foreach ($all as $row) $lookup[$row['id']] = $row;

    $flat = [];
    function flatten(array $lookup, ?int $parent, int $depth, array &$flat) {
        foreach ($lookup as $row) {
            if ($row['parent_id'] === $parent) {
                $row['depth'] = $depth;
                $flat[] = $row;
                flatten($lookup, $row['id'], $depth + 1, $flat);
            }
        }
    }
    flatten($lookup, null, 0, $flat);
    return $flat;
}

$categories = get_flat_categories($pdo);

// Get current tab filter
$tab = $_GET['tab'] ?? 'all';
$where = match($tab) {
    'pending'  => "WHERE s.status = 'pending'",
    'approved' => "WHERE s.status = 'approved'",
    'rejected' => "WHERE s.status = 'rejected'",
    default    => ""
};

$solutions = $pdo->query("
    SELECT s.*, c.name AS category_name,
           u.full_name AS submitted_by_name,
           v.full_name AS verified_by_name
    FROM solutions s
    LEFT JOIN categories c ON c.id = s.category_id
    LEFT JOIN users u ON u.id = s.submitted_by
    LEFT JOIN users v ON v.id = s.verified_by
    $where
    ORDER BY
        CASE s.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END,
        s.created_at DESC
")->fetchAll();

// Count by status for tab badges
$counts = $pdo->query("
    SELECT status, COUNT(*) as cnt FROM solutions GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solution Management</title>
    <!-- TinyMCE rich text editor -->
    <script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>
    <style>
        body { font-family: sans-serif; background: #f5f5f5; margin: 0; padding: 24px; }
        h2 { color: #1a56db; margin-top: 0; }
        .card { background: white; border-radius: 8px; padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .message { background: #ecfdf5; border: 1px solid #6ee7b7; color: #065f46; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
        .error   { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
        label { display: block; font-size: 14px; font-weight: bold; margin-bottom: 4px; color: #333; }
        input[type=text], select, textarea { width: 100%; padding: 10px; font-size: 15px; border: 1px solid #ccc; border-radius: 6px; margin-bottom: 14px; box-sizing: border-box; }
        .btn { padding: 10px 22px; font-size: 15px; border: none; border-radius: 6px; cursor: pointer; }
        .btn-primary { background: #1a56db; color: white; }
        .admin-box { background: #fff7ed; border: 2px solid #f59e0b; border-radius: 8px; padding: 16px; margin-bottom: 16px; }
        .admin-box label { color: #92400e; }
        .checkbox-row { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
        .checkbox-row input[type=checkbox] { width: 20px; height: 20px; margin: 0; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { background: #f1f5f9; text-align: left; padding: 10px 12px; border-bottom: 2px solid #e2e8f0; }
        td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .badge-pending  { background: #fef3c7; color: #92400e; }
        .badge-approved { background: #dcfce7; color: #166534; }
        .badge-rejected { background: #fee2e2; color: #991b1b; }
        .badge-admin    { background: #fff7ed; color: #92400e; border: 1px solid #f59e0b; }
        .tabs { display: flex; gap: 8px; margin-bottom: 16px; }
        .tab { padding: 8px 18px; border-radius: 6px; text-decoration: none; font-size: 14px; background: #f1f5f9; color: #333; border: 1px solid #e2e8f0; }
        .tab.active { background: #1a56db; color: white; border-color: #1a56db; }
        .nav { margin-bottom: 20px; }
        .nav a { margin-right: 16px; color: #1a56db; text-decoration: none; font-size: 14px; }
        .q-text { font-weight: 500; color: #1e293b; margin-bottom: 4px; }
        .a-text { font-size: 13px; color: #64748b; max-height: 60px; overflow: hidden; }
    </style>
</head>
<body>

<div class="nav">
    <a href="/admin/system_dashboard.php">← Dashboard</a>
    <a href="/admin/categories.php">Categories</a>
    <a href="/admin/users.php">Users</a>
    <a href="/admin/announcements.php">Announcements</a>
    <a href="/includes/logout.php" style="color:#dc2626">Logout</a>
</div>

<h2>Solution Management</h2>

<?php if ($message): ?><div class="message"><?= $message ?></div><?php endif; ?>
<?php if ($error):   ?><div class="error"><?= $error ?></div><?php endif; ?>

<!-- ADD / EDIT FORM -->
<div class="card">
    <h3 style="margin-top:0"><?= $edit ? 'Edit Solution' : 'Add New Solution' ?></h3>
    <form method="POST">
        <input type="hidden" name="action" value="<?= $edit ? 'save_edit' : 'add' ?>">
        <?php if ($edit): ?>
            <input type="hidden" name="id" value="<?= $edit['id'] ?>">
        <?php endif; ?>

        <!-- Category drill-down -->
        <label for="category_id">Category / Sub-category / Sub-title</label>
        <select id="category_id" name="category_id" required>
            <option value="">-- Select a category --</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"
                    <?= ($edit && $edit['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                    <?= str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $cat['depth']) ?>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="question">Question</label>
        <input type="text" id="question" name="question"
               placeholder="What is the question this solution answers?"
               value="<?= htmlspecialchars($edit['question'] ?? '') ?>" required>

        <label>Answer</label>
        <!-- TinyMCE replaces this textarea with a full rich text editor -->
        <textarea id="answer" name="answer"><?= htmlspecialchars($edit['answer'] ?? '') ?></textarea>

        <!-- ADMIN-ONLY FLAG BOX -->
        <div class="admin-box">
            <p style="margin:0 0 10px;font-size:14px;font-weight:bold;color:#92400e">
                ⚠️ Admin Credentials Required
            </p>
            <p style="margin:0 0 12px;font-size:13px;color:#78350f">
                Tick this box if solving this issue requires admin username/password
                (e.g. licence activation, system configuration).
                Ticking this will <strong>hide this solution from regular users</strong>.
            </p>
            <div class="checkbox-row">
                <input type="checkbox" id="requires_admin" name="requires_admin"
                       <?= ($edit && $edit['requires_admin']) ? 'checked' : '' ?>>
                <label for="requires_admin" style="font-size:15px;color:#92400e;margin:0">
                    This solution requires admin credentials — hide from regular users
                </label>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">
            <?= $edit ? 'Save Changes' : 'Add Solution' ?>
        </button>
        <?php if ($edit): ?>
            <a href="/admin/solutions.php" style="margin-left:12px;color:#888;font-size:14px">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<!-- SOLUTIONS TABLE WITH TABS -->
<div class="card">
    <h3 style="margin-top:0">All Solutions</h3>

    <!-- Status tabs -->
    <div class="tabs">
        <a href="?tab=all"      class="tab <?= $tab==='all'      ? 'active':'' ?>">All (<?= array_sum($counts) ?>)</a>
        <a href="?tab=pending"  class="tab <?= $tab==='pending'  ? 'active':'' ?>">Pending (<?= $counts['pending']  ?? 0 ?>)</a>
        <a href="?tab=approved" class="tab <?= $tab==='approved' ? 'active':'' ?>">Approved (<?= $counts['approved'] ?? 0 ?>)</a>
        <a href="?tab=rejected" class="tab <?= $tab==='rejected' ? 'active':'' ?>">Rejected (<?= $counts['rejected'] ?? 0 ?>)</a>
    </div>

    <?php if (empty($solutions)): ?>
        <p style="color:#888">No solutions found.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Question &amp; Answer preview</th>
                <th>Category</th>
                <th>Submitted by</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($solutions as $sol): ?>
            <tr>
                <td style="max-width:300px">
                    <div class="q-text"><?= htmlspecialchars($sol['question']) ?></div>
                    <div class="a-text"><?= strip_tags(substr($sol['answer'], 0, 120)) ?>...</div>
                    <?php if ($sol['requires_admin']): ?>
                        <span class="badge badge-admin" style="margin-top:4px">🔒 Admin only</span>
                    <?php endif; ?>
                    <?php if ($sol['admin_note']): ?>
                        <div style="font-size:12px;color:#991b1b;margin-top:4px">
                            Note: <?= htmlspecialchars($sol['admin_note']) ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($sol['category_name'] ?? '—') ?></td>
                <td><?= htmlspecialchars($sol['submitted_by_name'] ?? '—') ?></td>
                <td>
                    <span class="badge badge-<?= $sol['status'] ?>">
                        <?= ucfirst($sol['status']) ?>
                    </span>
                </td>
                <td>
                    <!-- Approve (if pending or rejected) -->
                    <?php if ($sol['status'] !== 'approved'): ?>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="id" value="<?= $sol['id'] ?>">
                        <button type="submit" style="padding:4px 8px;font-size:12px;background:#16a34a;color:white;border:none;border-radius:4px;cursor:pointer">Approve</button>
                    </form>
                    <?php endif; ?>

                    <!-- Reject (if pending) -->
                    <?php if ($sol['status'] === 'pending'): ?>
                    <form method="POST" style="display:inline;margin-left:4px"
                          onsubmit="document.getElementById('note_<?= $sol['id'] ?>').style.display='block'; return false;">
                        <button type="button" style="padding:4px 8px;font-size:12px;background:#f59e0b;color:white;border:none;border-radius:4px;cursor:pointer"
                                onclick="document.getElementById('reject_<?= $sol['id'] ?>').style.display='block'">Reject</button>
                    </form>
                    <div id="reject_<?= $sol['id'] ?>" style="display:none;margin-top:6px">
                        <form method="POST">
                            <input type="hidden" name="action" value="reject">
                            <input type="hidden" name="id" value="<?= $sol['id'] ?>">
                            <input type="text" name="admin_note" placeholder="Reason (optional)"
                                   style="width:180px;padding:4px 8px;font-size:12px;margin-bottom:4px">
                            <button type="submit" style="padding:4px 8px;font-size:12px;background:#dc2626;color:white;border:none;border-radius:4px;cursor:pointer">Confirm Reject</button>
                        </form>
                    </div>
                    <?php endif; ?>

                    <!-- Edit -->
                    <a href="?edit=<?= $sol['id'] ?>"
                       style="display:inline-block;margin-left:4px;padding:4px 8px;font-size:12px;background:#1a56db;color:white;border-radius:4px;text-decoration:none">Edit</a>

                    <!-- Delete -->
                    <form method="POST" style="display:inline;margin-left:4px"
                          onsubmit="return confirm('Delete this solution permanently?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $sol['id'] ?>">
                        <button type="submit" style="padding:4px 8px;font-size:12px;background:#dc2626;color:white;border:none;border-radius:4px;cursor:pointer">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- TinyMCE initialisation -->
<script>
tinymce.init({
    selector: '#answer',
    height: 350,
    plugins: 'lists link image table code wordcount',
    toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | link image table | code',
    menubar: false,
    branding: false,
    promotion: false,
    content_style: 'body { font-family: sans-serif; font-size: 15px; }',
    // Allow image uploads to the uploads folder
    images_upload_url: '/includes/upload_image.php',
    automatic_uploads: true,
});
</script>

</body>
</html>