<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/db.php';
require_role(['system_admin', 'admin']);

$page_title = 'Solution Management';
$active_nav = 'solutions';
$message = '';
$error   = '';
$edit    = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $question       = trim($_POST['question']      ?? '');
        $answer         = $_POST['answer']             ?? '';
        $category_id    = (int)($_POST['category_id'] ?? 0);
        $requires_admin = isset($_POST['requires_admin']) ? 1 : 0;

        if (empty($question) || empty($answer) || $category_id <= 0) {
            $error = "Question, answer and category are all required.";
        } else {
            $pdo->prepare("
                INSERT INTO solutions (question,answer,category_id,submitted_by,status,requires_admin,verified_by,verified_at)
                VALUES (?,?,?,?,'approved',?,?,NOW())
            ")->execute([$question, $answer, $category_id, current_user_id(), $requires_admin, current_user_id()]);
            $message = "Solution added and approved.";
        }
    }
    elseif ($action === 'save_edit') {
        $id             = (int)($_POST['id']           ?? 0);
        $question       = trim($_POST['question']      ?? '');
        $answer         = $_POST['answer']             ?? '';
        $category_id    = (int)($_POST['category_id'] ?? 0);
        $requires_admin = isset($_POST['requires_admin']) ? 1 : 0;

        if (empty($question) || empty($answer) || $category_id <= 0 || $id <= 0) {
            $error = "All fields are required.";
        } else {
            $pdo->prepare("
                UPDATE solutions SET question=?,answer=?,category_id=?,requires_admin=?,updated_at=NOW() WHERE id=?
            ")->execute([$question, $answer, $category_id, $requires_admin, $id]);
            $message = "Solution updated.";
        }
    }
    elseif ($action === 'approve') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE solutions SET status='approved', verified_by=?, verified_at=NOW() WHERE id=?")
            ->execute([current_user_id(), $id]);
        $message = "Solution approved and is now live.";
    }
    elseif ($action === 'reject') {
        $id   = (int)($_POST['id']        ?? 0);
        $note = trim($_POST['admin_note'] ?? '');
        $pdo->prepare("UPDATE solutions SET status='rejected', admin_note=? WHERE id=?")->execute([$note, $id]);
        $message = "Solution rejected.";
    }
    elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM solutions WHERE id=?")->execute([$id]);
        $message = "Solution deleted.";
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM solutions WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

// Pre-fill question from flag page
$prefill_question = htmlspecialchars($_GET['question'] ?? ($edit['question'] ?? ''));

// Flat category list for fallback select
$all_cats = $pdo->query("SELECT id, name, parent_id FROM categories ORDER BY parent_id ASC, name ASC")->fetchAll();

// Top-level only for chain dropdown
$top_cats = array_filter($all_cats, fn($c) => $c['parent_id'] === null);

$tab   = $_GET['tab'] ?? 'all';
$where = match($tab) {
    'pending'  => "WHERE s.status='pending'",
    'approved' => "WHERE s.status='approved'",
    'rejected' => "WHERE s.status='rejected'",
    default    => ''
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
    ORDER BY CASE s.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END, s.created_at DESC
")->fetchAll();

$counts = $pdo->query("SELECT status, COUNT(*) FROM solutions GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

require_once __DIR__ . '/../includes/header.php';
?>
<!-- TinyMCE -->
<script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>

<div class="page-topbar">
    <div>
        <div class="page-title">Solution Management</div>
        <div class="breadcrumb">
            <a href="/admin/system_dashboard.php">Dashboard</a>
            <span>›</span> Solutions
        </div>
    </div>
</div>

<?php if ($message): ?><div class="alert alert-success">✅ <?= $message ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error">⚠️ <?= $error ?></div><?php endif; ?>

<!-- ADD / EDIT FORM -->
<div class="card">
    <div class="card-title"><?= $edit ? '✏️ Edit Solution' : '➕ Add New Solution' ?></div>
    <form method="POST" id="solution-form">
        <input type="hidden" name="action" value="<?= $edit ? 'save_edit' : 'add' ?>">
        <?php if ($edit): ?>
            <input type="hidden" name="id" value="<?= $edit['id'] ?>">
        <?php endif; ?>

        <!-- Hidden input that holds the final selected category_id -->
        <input type="hidden" name="category_id" id="category_id"
               value="<?= $edit ? $edit['category_id'] : '' ?>">

        <!-- CATEGORY CHAIN DROPDOWNS -->
        <div class="form-row" style="margin-bottom:0">
            <div class="form-group">
                <label class="form-label">Category <span class="required">*</span></label>
                <select id="chain_category" class="form-control">
                    <option value="">-- Select Category --</option>
                    <?php foreach ($top_cats as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Sub-category</label>
                <select id="chain_subcategory" class="form-control" disabled>
                    <option value="">-- Select Category first --</option>
                </select>
            </div>
        </div>
        <div class="form-group" style="max-width:50%">
            <label class="form-label">Sub-title</label>
            <select id="chain_subsubtitle" class="form-control" disabled>
                <option value="">-- Select Sub-category first --</option>
            </select>
            <div class="form-hint">Select the most specific level available.</div>
        </div>

        <div class="form-group">
            <label class="form-label">Question <span class="required">*</span></label>
            <input type="text" name="question" id="question-input" class="form-control"
                   placeholder="What question does this solution answer?"
                   value="<?= $prefill_question ?>" required>
        </div>

        <div class="form-group">
            <label class="form-label">Answer <span class="required">*</span></label>
            <textarea id="answer" name="answer"><?= htmlspecialchars($edit['answer'] ?? '') ?></textarea>
        </div>

        <!-- ADMIN ONLY FLAG -->
        <div class="admin-only-box">
            <p style="font-weight:700;color:#92400e;margin-bottom:8px">⚠️ Admin Credentials Flag</p>
            <p style="margin-bottom:14px">
                Tick this if solving this issue requires admin username or password
                (e.g. licence activation, system settings).
                <strong>Ticking this hides the solution from regular users.</strong>
            </p>
            <label style="display:flex;align-items:center;gap:12px;cursor:pointer">
                <input type="checkbox" name="requires_admin" id="requires_admin"
                       style="width:20px;height:20px;margin:0"
                       <?= ($edit && $edit['requires_admin']) ? 'checked' : '' ?>>
                <span style="font-size:0.95rem;color:#92400e;font-weight:600">
                    This solution requires admin credentials — hide from regular users
                </span>
            </label>
        </div>

        <div style="display:flex;gap:12px;align-items:center;margin-top:4px">
            <button type="submit" class="btn btn-primary">
                <?= $edit ? '💾 Save Changes' : '💡 Add Solution' ?>
            </button>
            <?php if ($edit): ?>
                <a href="/admin/solutions.php" class="btn btn-secondary">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- SOLUTIONS TABLE -->
<div class="card">
    <div class="card-title">All Solutions</div>

    <div class="tabs">
        <a href="?tab=all"      class="tab-link <?= $tab==='all'      ? 'active':'' ?>">All (<?= array_sum($counts) ?>)</a>
        <a href="?tab=pending"  class="tab-link <?= $tab==='pending'  ? 'active':'' ?>">⏳ Pending (<?= $counts['pending']  ?? 0 ?>)</a>
        <a href="?tab=approved" class="tab-link <?= $tab==='approved' ? 'active':'' ?>">✅ Approved (<?= $counts['approved'] ?? 0 ?>)</a>
        <a href="?tab=rejected" class="tab-link <?= $tab==='rejected' ? 'active':'' ?>">❌ Rejected (<?= $counts['rejected'] ?? 0 ?>)</a>
    </div>

    <?php if (empty($solutions)): ?>
        <div class="alert alert-info">No solutions found in this category.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Question &amp; Preview</th>
                    <th>Category</th>
                    <th>Submitted By</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($solutions as $sol): ?>
                <tr>
                    <td style="max-width:280px">
                        <div style="font-weight:600;color:#1e293b;margin-bottom:4px">
                            <?= htmlspecialchars($sol['question']) ?>
                        </div>
                        <div style="font-size:0.82rem;color:#94a3b8;
                                    overflow:hidden;max-height:40px">
                            <?= htmlspecialchars(strip_tags(substr($sol['answer'], 0, 100))) ?>...
                        </div>
                        <?php if ($sol['requires_admin']): ?>
                            <span class="badge badge-amber" style="margin-top:6px">🔒 Admin only</span>
                        <?php endif; ?>
                        <?php if ($sol['admin_note']): ?>
                            <div style="font-size:0.8rem;color:#dc2626;margin-top:4px">
                                Note: <?= htmlspecialchars($sol['admin_note']) ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:0.88rem;color:#718096">
                        <?= htmlspecialchars($sol['category_name'] ?? '—') ?>
                    </td>
                    <td style="font-size:0.88rem;color:#718096">
                        <?= htmlspecialchars($sol['submitted_by_name'] ?? '—') ?>
                    </td>
                    <td>
                        <?php
                        $status_badge = [
                            'pending'  => 'badge-amber',
                            'approved' => 'badge-green',
                            'rejected' => 'badge-red',
                        ];
                        ?>
                        <span class="badge <?= $status_badge[$sol['status']] ?? 'badge-gray' ?>">
                            <?= ucfirst($sol['status']) ?>
                        </span>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap">

                            <?php if ($sol['status'] !== 'approved'): ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="id" value="<?= $sol['id'] ?>">
                                <button type="submit" class="btn btn-success btn-sm">✅ Approve</button>
                            </form>
                            <?php endif; ?>

                            <?php if ($sol['status'] === 'pending'): ?>
                            <form method="POST" id="reject-form-<?= $sol['id'] ?>">
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="id" value="<?= $sol['id'] ?>">
                                <input type="hidden" name="admin_note" id="note-<?= $sol['id'] ?>" value="">
                                <button type="button" class="btn btn-warning btn-sm"
                                        onclick="rejectSolution(<?= $sol['id'] ?>)">
                                    ❌ Reject
                                </button>
                            </form>
                            <?php endif; ?>

                            <a href="?edit=<?= $sol['id'] ?>" class="btn btn-primary btn-sm">✏️ Edit</a>

                            <form method="POST"
                                  data-confirm="Delete this solution permanently? This cannot be undone.">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $sol['id'] ?>">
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

<script>
// Inline reject prompt — asks for optional reason
function rejectSolution(id) {
    const note = prompt('Reason for rejection (optional — leave blank and click OK to reject without reason):');
    if (note === null) return; // user clicked Cancel
    document.getElementById('note-' + id).value = note;
    document.getElementById('reject-form-' + id).submit();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>