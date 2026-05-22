<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/db.php';
require_role(['system_admin', 'admin']);

$page_title = 'Dashboard';
$active_nav = 'dashboard';

$total_solutions = (int)$pdo->query("SELECT COUNT(*) FROM solutions WHERE status='approved'")->fetchColumn();
$pending_sol     = (int)$pdo->query("SELECT COUNT(*) FROM solutions WHERE status='pending'")->fetchColumn();
$open_flags      = (int)$pdo->query("SELECT COUNT(*) FROM flags WHERE status='open'")->fetchColumn();
$active_ann      = (int)$pdo->query("SELECT COUNT(*) FROM announcements WHERE is_active=1")->fetchColumn();
$total_cats      = (int)$pdo->query("SELECT COUNT(*) FROM categories WHERE parent_id IS NULL")->fetchColumn();

$recent_pending = $pdo->query("
    SELECT s.id, s.question, s.created_at, u.full_name AS submitted_by
    FROM solutions s
    LEFT JOIN users u ON u.id = s.submitted_by
    WHERE s.status = 'pending'
    ORDER BY s.created_at DESC LIMIT 5
")->fetchAll();

$recent_flags = $pdo->query("
    SELECT f.id, f.question, f.created_at, u.full_name AS raised_by
    FROM flags f
    LEFT JOIN users u ON u.id = f.raised_by
    WHERE f.status = 'open'
    ORDER BY f.created_at DESC LIMIT 5
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div id="dashboard-stats">

<!-- WELCOME BANNER -->
<div class="welcome-banner">
    <div class="welcome-text">
        <h2>Welcome back, <?= htmlspecialchars(current_user_name()) ?> 👋</h2>
        <p>G&amp;G Support Portal — <?= date('l, d F Y') ?></p>
    </div>
    <div class="welcome-actions">
        <a href="/admin/solutions.php" class="btn btn-white">💡 Add Solution</a>
        <a href="/admin/announcements.php" class="btn btn-white">📢 Announcement</a>
    </div>
</div>

<!-- PAGE TOPBAR -->
<div class="page-topbar" style="margin-bottom:20px">
    <div>
        <div class="page-title">Dashboard</div>
        <div class="breadcrumb">Home</div>
    </div>
    <div class="global-search">
        <span class="search-icon">🔍</span>
        <input type="text" id="global-search-input"
               placeholder="Search solutions..." autocomplete="off">
        <div class="global-search-results" id="global-search-results"></div>
    </div>
</div>

<!-- STAT CARDS -->
<div class="stat-grid">
    <a href="/admin/solutions.php?tab=approved" class="stat-card green" style="text-decoration:none">
        <div class="stat-icon">💡</div>
        <div class="stat-number" id="stat-total_solutions"><?= $total_solutions ?></div>
        <div class="stat-label">Approved Solutions</div>
    </a>
    <a href="/admin/solutions.php?tab=pending" class="stat-card amber" style="text-decoration:none">
        <div class="stat-icon">⏳</div>
        <div class="stat-number" id="stat-pending_sol"><?= $pending_sol ?></div>
        <div class="stat-label">Pending Review</div>
        <?php if ($pending_sol > 0): ?>
        <div class="stat-trend" style="color:var(--warning)">Needs attention</div>
        <?php endif; ?>
    </a>
    <a href="/admin/pending_flags.php" class="stat-card red" style="text-decoration:none">
        <div class="stat-icon">🚩</div>
        <div class="stat-number" id="stat-open_flags"><?= $open_flags ?></div>
        <div class="stat-label">Open Flags</div>
    </a>
    <a href="/admin/announcements.php" class="stat-card" style="text-decoration:none">
        <div class="stat-icon">📢</div>
        <div class="stat-number" id="stat-active_ann"><?= $active_ann ?></div>
        <div class="stat-label">Active Announcements</div>
    </a>
    <a href="/admin/categories.php" class="stat-card" style="text-decoration:none">
        <div class="stat-icon">🗂️</div>
        <div class="stat-number"><?= $total_cats ?></div>
        <div class="stat-label">Top Categories</div>
    </a>
</div>

<!-- TWO COLUMN GRID -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;margin-bottom:22px">

    <!-- Pending solutions -->
    <div class="card" style="margin-bottom:0">
        <div class="card-title">
            ⏳ Pending Solutions
            <?php if ($pending_sol > 0): ?>
            <span class="badge badge-amber" style="margin-left:auto"><?= $pending_sol ?></span>
            <?php endif; ?>
        </div>
        <?php if (empty($recent_pending)): ?>
            <div class="alert alert-success" style="margin:0">✅ All caught up!</div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Question</th><th>By</th><th>Date</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($recent_pending as $sol): ?>
                <tr>
                    <td style="max-width:160px">
                        <div style="font-weight:600;color:var(--text-primary);
                                    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:160px"
                             title="<?= htmlspecialchars($sol['question']) ?>">
                            <?= htmlspecialchars($sol['question']) ?>
                        </div>
                    </td>
                    <td style="font-size:0.8rem;color:var(--text-muted)"><?= htmlspecialchars($sol['submitted_by'] ?? '—') ?></td>
                    <td style="font-size:0.78rem;color:var(--text-muted);white-space:nowrap"><?= date('d M', strtotime($sol['created_at'])) ?></td>
                    <td><a href="/admin/solutions.php?tab=pending" class="btn btn-primary btn-sm">Review</a></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px">
            <a href="/admin/solutions.php?tab=pending" class="btn btn-secondary btn-sm">View all →</a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Open flags -->
    <div class="card" style="margin-bottom:0">
        <div class="card-title">
            🚩 Open Flags
            <?php if ($open_flags > 0): ?>
            <span class="badge badge-red" style="margin-left:auto"><?= $open_flags ?></span>
            <?php endif; ?>
        </div>
        <?php if (empty($recent_flags)): ?>
            <div class="alert alert-success" style="margin:0">🎉 No open flags!</div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Question</th><th>By</th><th>Date</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($recent_flags as $flag): ?>
                <tr>
                    <td style="max-width:160px">
                        <div style="font-weight:600;color:var(--text-primary);
                                    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:160px"
                             title="<?= htmlspecialchars($flag['question']) ?>">
                            <?= htmlspecialchars($flag['question']) ?>
                        </div>
                    </td>
                    <td style="font-size:0.8rem;color:var(--text-muted)"><?= htmlspecialchars($flag['raised_by'] ?? '—') ?></td>
                    <td style="font-size:0.78rem;color:var(--text-muted);white-space:nowrap"><?= date('d M', strtotime($flag['created_at'])) ?></td>
                    <td><a href="/admin/pending_flags.php" class="btn btn-danger btn-sm">View</a></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px">
            <a href="/admin/pending_flags.php" class="btn btn-secondary btn-sm">View all →</a>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- QUICK ACTIONS -->
<div class="card" style="margin-bottom:0">
    <div class="card-title">⚡ Quick Actions</div>
    <div style="display:flex;flex-wrap:wrap;gap:10px">
        <a href="/admin/solutions.php"     class="btn btn-primary">💡 Add Solution</a>
        <a href="/admin/categories.php"    class="btn btn-secondary">🗂️ Add Category</a>
        <a href="/admin/announcements.php" class="btn btn-secondary">📢 Add Announcement</a>
        <a href="/admin/pending_flags.php" class="btn btn-warning">
            🚩 View Flags
            <?php if ($open_flags > 0): ?>
                <span class="nav-badge"><?= $open_flags ?></span>
            <?php endif; ?>
        </a>
        <a href="/user_home.php" class="btn btn-ghost">👁️ Preview as User</a>
    </div>
</div>

</div>

<!-- GLOBAL SEARCH JS -->
<script>
(function(){
    const input   = document.getElementById('global-search-input');
    const results = document.getElementById('global-search-results');
    if (!input || !results) return;
    let timer = null;
    input.addEventListener('input', function(){
        clearTimeout(timer);
        const q = this.value.trim();
        if (q.length < 2) { results.style.display='none'; return; }
        results.style.display='block';
        results.innerHTML='<div class="sr-item"><span>🔍 Searching...</span></div>';
        timer = setTimeout(function(){
            fetch('/includes/search.php?q='+encodeURIComponent(q))
            .then(r=>r.json()).then(data=>{
                if(!data.length){ results.innerHTML='<div class="sr-item"><span>No results found</span></div>'; return; }
                results.innerHTML=data.slice(0,6).map(s=>`
                    <div class="sr-item" onclick="window.location='/admin/solutions.php?edit=${s.id}'">
                        <strong>${s.question}</strong>
                        <span>📁 ${s.category_name||'—'}</span>
                    </div>`).join('');
            }).catch(()=>{results.innerHTML='<div class="sr-item"><span style="color:red">Error</span></div>';});
        }, 350);
    });
    document.addEventListener('click',function(e){
        if(!input.contains(e.target)&&!results.contains(e.target)) results.style.display='none';
    });
    setInterval(function(){
        fetch('/includes/get_stats.php').then(r=>r.json()).then(data=>{
            Object.keys(data).forEach(k=>{const el=document.getElementById('stat-'+k);if(el)el.textContent=data[k];});
        }).catch(()=>{});
    },60000);
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>