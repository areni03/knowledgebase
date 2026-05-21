<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/db.php';
require_role(['system_admin', 'admin']);

$page_title = 'Flagged Questions';
$active_nav = 'flags';
$message    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'resolve') {
        $pdo->prepare("UPDATE flags SET status='resolved', resolved_by=?, resolved_at=NOW() WHERE id=?")
            ->execute([current_user_id(), $id]);
        $message = "Flag marked as resolved.";
    } elseif ($action === 'ignore') {
        $pdo->prepare("UPDATE flags SET status='ignored' WHERE id=?")->execute([$id]);
        $message = "Flag ignored.";
    }
}

$tab   = $_GET['tab'] ?? 'open';
$where = in_array($tab, ['open','resolved','ignored']) ? "WHERE f.status = '$tab'" : '';

$flags = $pdo->query("
    SELECT f.*, u.full_name AS raised_by_name
    FROM flags f
    LEFT JOIN users u ON u.id = f.raised_by
    $where
    ORDER BY f.created_at DESC
")->fetchAll();

$counts = $pdo->query("
    SELECT status, COUNT(*) as cnt FROM flags GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-topbar">
    <div>
        <div class="page-title">🚩 Flagged Questions</div>
        <div class="breadcrumb">
            <a href="/admin/system_dashboard.php">Dashboard</a>
            <span>›</span> Flagged Questions
        </div>
    </div>
    <div>
        <?php if (($counts['open'] ?? 0) > 0): ?>
            <span class="badge badge-red" style="font-size:0.88rem;padding:6px 14px">
                <?= $counts['open'] ?> open flag(s) need attention
            </span>
        <?php endif; ?>
    </div>
</div>

<?php if ($message): ?><div class="alert alert-success">✅ <?= $message ?></div><?php endif; ?>

<!-- TABS -->
<div class="tabs">
    <a href="?tab=open"     class="tab-link <?= $tab==='open'     ? 'active':'' ?>">
        🔴 Open (<?= $counts['open']     ?? 0 ?>)
    </a>
    <a href="?tab=resolved" class="tab-link <?= $tab==='resolved' ? 'active':'' ?>">
        ✅ Resolved (<?= $counts['resolved'] ?? 0 ?>)
    </a>
    <a href="?tab=ignored"  class="tab-link <?= $tab==='ignored'  ? 'active':'' ?>">
        ⚫ Ignored (<?= $counts['ignored']  ?? 0 ?>)
    </a>
    <a href="?tab=all"      class="tab-link <?= $tab==='all'      ? 'active':'' ?>">
        All
    </a>
</div>

<div class="card">
    <?php if (empty($flags)): ?>
        <div class="alert alert-info">
            <?= $tab === 'open' ? '🎉 No open flags. All questions have been answered.' : 'No flags found in this category.' ?>
        </div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Question Raised</th>
                    <th>Raised By</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($flags as $flag): ?>
                <tr>
                    <td>
                        <strong style="font-size:0.95rem;color:#1e293b">
                            <?= htmlspecialchars($flag['question']) ?>
                        </strong>
                    </td>
                    <td style="color:#718096;font-size:0.88rem">
                        <?= htmlspecialchars($flag['raised_by_name'] ?? '—') ?>
                    </td>
                    <td style="white-space:nowrap;color:#718096;font-size:0.85rem">
                        <?= date('d M Y', strtotime($flag['created_at'])) ?>
                    </td>
                    <td>
                        <?php
                        $badge_map = [
                            'open'     => 'badge-red',
                            'resolved' => 'badge-green',
                            'ignored'  => 'badge-gray',
                        ];
                        ?>
                        <span class="badge <?= $badge_map[$flag['status']] ?? 'badge-gray' ?>">
                            <?= ucfirst($flag['status']) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($flag['status'] === 'open'): ?>
                        <div style="display:flex;gap:8px;flex-wrap:wrap">

                            <!-- Mark resolved -->
                            <form method="POST">
                                <input type="hidden" name="action" value="resolve">
                                <input type="hidden" name="id" value="<?= $flag['id'] ?>">
                                <button type="submit" class="btn btn-success btn-sm">
                                    ✅ Mark Resolved
                                </button>
                            </form>

                            <!-- Ignore -->
                            <form method="POST"
                                  data-confirm="Ignore this flag? It will be moved out of the open queue.">
                                <input type="hidden" name="action" value="ignore">
                                <input type="hidden" name="id" value="<?= $flag['id'] ?>">
                                <button type="submit" class="btn btn-secondary btn-sm">
                                    ⚫ Ignore
                                </button>
                            </form>

                            <!-- Add solution directly -->
                            <a href="/admin/solutions.php?question=<?= urlencode($flag['question']) ?>"
                               class="btn btn-primary btn-sm">
                                💡 Add Solution
                            </a>

                        </div>
                        <?php else: ?>
                            <span style="color:#a0aec0;font-size:0.85rem">No actions available</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>