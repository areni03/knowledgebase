<?php
// ============================================================
// admin/pending_flags.php
// Shows all red flags raised by users
// Admin can mark as resolved or ignored
// ============================================================

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/db.php';
require_role(['system_admin', 'admin']);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'resolve') {
        $stmt = $pdo->prepare("
            UPDATE flags SET status='resolved', resolved_by=?, resolved_at=NOW() WHERE id=?
        ");
        $stmt->execute([current_user_id(), $id]);
        $message = "Flag marked as resolved.";
    } elseif ($action === 'ignore') {
        $stmt = $pdo->prepare("UPDATE flags SET status='ignored' WHERE id=?");
        $stmt->execute([$id]);
        $message = "Flag ignored.";
    }
}

$tab   = $_GET['tab'] ?? 'open';
$where = $tab === 'all' ? '' : "WHERE f.status = '$tab'";

$flags = $pdo->query("
    SELECT f.*, u.full_name AS raised_by_name
    FROM flags f
    LEFT JOIN users u ON u.id = f.raised_by
    $where
    ORDER BY f.created_at DESC
")->fetchAll();

$counts = $pdo->query("SELECT status, COUNT(*) FROM flags GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Flagged Questions</title>
    <style>
        body { font-family: sans-serif; background: #f5f5f5; padding: 24px; }
        h2 { color: #dc2626; }
        .card { background: white; border-radius: 8px; padding: 24px; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .message { background: #ecfdf5; border: 1px solid #6ee7b7; color: #065f46; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { background: #f1f5f9; padding: 10px 12px; text-align: left; border-bottom: 2px solid #e2e8f0; }
        td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .badge-open     { background: #fee2e2; color: #991b1b; }
        .badge-resolved { background: #dcfce7; color: #166534; }
        .badge-ignored  { background: #f1f5f9; color: #64748b; }
        .tabs { display: flex; gap: 8px; margin-bottom: 16px; }
        .tab { padding: 8px 18px; border-radius: 6px; text-decoration: none; font-size: 14px; background: #f1f5f9; color: #333; border: 1px solid #e2e8f0; }
        .tab.active { background: #dc2626; color: white; border-color: #dc2626; }
        .nav { margin-bottom: 20px; }
        .nav a { margin-right: 16px; color: #1a56db; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>

<div class="nav">
    <a href="/admin/system_dashboard.php">← Dashboard</a>
    <a href="/admin/solutions.php">Solution Management</a>
    <a href="/includes/logout.php" style="color:#dc2626">Logout</a>
</div>

<h2>🚩 Flagged Questions</h2>

<?php if ($message): ?><div class="message"><?= $message ?></div><?php endif; ?>

<div class="card">
    <div class="tabs">
        <a href="?tab=open"     class="tab <?= $tab==='open'     ? 'active':'' ?>">Open (<?= $counts['open']     ?? 0 ?>)</a>
        <a href="?tab=resolved" class="tab <?= $tab==='resolved' ? 'active':'' ?>">Resolved (<?= $counts['resolved'] ?? 0 ?>)</a>
        <a href="?tab=ignored"  class="tab <?= $tab==='ignored'  ? 'active':'' ?>">Ignored (<?= $counts['ignored']  ?? 0 ?>)</a>
        <a href="?tab=all"      class="tab <?= $tab==='all'      ? 'active':'' ?>">All</a>
    </div>

    <?php if (empty($flags)): ?>
        <p style="color:#888">No flags found.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Question raised</th>
                <th>Raised by</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($flags as $flag): ?>
            <tr>
                <td><strong><?= htmlspecialchars($flag['question']) ?></strong></td>
                <td><?= htmlspecialchars($flag['raised_by_name'] ?? '—') ?></td>
                <td style="white-space:nowrap;color:#888;font-size:13px"><?= date('d M Y', strtotime($flag['created_at'])) ?></td>
                <td><span class="badge badge-<?= $flag['status'] ?>"><?= ucfirst($flag['status']) ?></span></td>
                <td>
                    <?php if ($flag['status'] === 'open'): ?>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="resolve">
                        <input type="hidden" name="id" value="<?= $flag['id'] ?>">
                        <button type="submit" style="padding:4px 8px;font-size:12px;background:#16a34a;color:white;border:none;border-radius:4px;cursor:pointer">Mark Resolved</button>
                    </form>
                    <form method="POST" style="display:inline;margin-left:4px">
                        <input type="hidden" name="action" value="ignore">
                        <input type="hidden" name="id" value="<?= $flag['id'] ?>">
                        <button type="submit" style="padding:4px 8px;font-size:12px;background:#94a3b8;color:white;border:none;border-radius:4px;cursor:pointer">Ignore</button>
                    </form>
                    <!-- Add solution directly from flag -->
                    <a href="/admin/solutions.php?question=<?= urlencode($flag['question']) ?>"
                       style="display:inline-block;margin-left:4px;padding:4px 8px;font-size:12px;background:#1a56db;color:white;border-radius:4px;text-decoration:none">
                        Add Solution
                    </a>
                    <?php else: ?>
                        <span style="color:#888;font-size:12px">—</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
</body>
</html>