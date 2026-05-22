<?php
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/db.php';

$page_title   = 'Search Solutions';
$active_nav   = 'home';
$search_query = trim($_GET['q'] ?? '');
$solutions    = [];
$no_results   = false;
$flag_done    = false;
$answer_done  = false;

// Handle red flag
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'raise_flag') {
    $question = trim($_POST['flag_question'] ?? '');
    if (!empty($question)) {
        $pdo->prepare("INSERT INTO flags (question, raised_by) VALUES (?, ?)")
            ->execute([$question, current_user_id()]);
        $flag_done = true;
    }
}

// Handle answer submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_answer') {
    $question    = trim($_POST['question']    ?? '');
    $answer      = trim($_POST['answer_text'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    if (!empty($question) && !empty($answer) && $category_id > 0) {
        $pdo->prepare("INSERT INTO solutions (question, answer, category_id, submitted_by, status, requires_admin) VALUES (?, ?, ?, ?, 'pending', 0)")
            ->execute([$question, $answer, $category_id, current_user_id()]);
        $answer_done = true;
    }
}

// Search
if (!empty($search_query)) {
    $admin_filter = is_admin() ? '' : 'AND s.requires_admin = 0';
    $stmt = $pdo->prepare("
        SELECT s.id, s.question, s.answer, c.name AS category_name
        FROM solutions s
        LEFT JOIN categories c ON c.id = s.category_id
        WHERE s.status = 'approved' $admin_filter
        AND (s.question LIKE ? OR s.answer LIKE ?)
        ORDER BY s.created_at DESC LIMIT 20
    ");
    $stmt->execute(['%'.$search_query.'%', '%'.$search_query.'%']);
    $solutions  = $stmt->fetchAll();
    $no_results = empty($solutions);
}

// Announcements
$announcements = $pdo->query("SELECT title, content FROM announcements WHERE is_active=1 ORDER BY priority ASC LIMIT 3")->fetchAll();

// Categories for submit form
$categories = $pdo->query("SELECT id, name, parent_id FROM categories ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Solutions — G&G Support Portal</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">

<?php
// include sidebar manually here since user page has different top layout
$role = current_role();
$name_parts = explode(' ', current_user_name());
$initials = strtoupper(substr($name_parts[0],0,1).(isset($name_parts[1])?substr($name_parts[1],0,1):''));
$role_label = ['system_admin'=>'System Admin','admin'=>'Admin','user'=>'User'][$role]??'User';
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-title">🛡️ G&G Support Portal</div>
        <div class="brand-sub">Government Support System</div>
    </div>
    <div class="sidebar-user">
        <div class="avatar"><?= $initials ?></div>
        <div>
            <div class="user-name"><?= htmlspecialchars(current_user_name()) ?></div>
            <div class="user-role"><?= $role_label ?></div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-label">Menu</div>
        <a href="/user_home.php" class="nav-item active">
            <span class="nav-icon">🔍</span> Search Solutions
        </a>
        <?php if (is_admin()): ?>
        <div class="nav-section-label" style="margin-top:8px">Admin</div>
        <a href="/dashboard.php" class="nav-item">
            <span class="nav-icon">⚙️</span> Admin Panel
        </a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <a href="/includes/logout.php"><span>🚪</span> Logout</a>
    </div>
</aside>

<main class="main-content" style="padding:0">

    <!-- Announcements bar -->
    <?php if (!empty($announcements)): ?>
    <div class="ann-bar">
        <?php foreach ($announcements as $ann): ?>
        <div class="ann-item">
            <span class="ann-badge">Notice</span>
            <div>
                <div class="ann-title"><?= htmlspecialchars($ann['title']) ?></div>
                <div class="ann-content"><?= htmlspecialchars($ann['content']) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Search hero -->
    <div class="search-hero">
        <h1>What do you need help with?</h1>
        <p>Search thousands of solutions or raise a flag if you cannot find an answer.</p>
        <form method="GET">
            <div class="search-bar">
                <input type="text" name="q"
                       placeholder="Type your question here..."
                       value="<?= htmlspecialchars($search_query) ?>"
                       autofocus>
                <button type="submit">🔍 Search</button>
            </div>
        </form>
    </div>

    <!-- Results area -->
    <div style="padding:28px">

        <?php if ($flag_done): ?>
            <div class="alert alert-success">✅ Your question has been flagged. Our team will respond within 24 hours.</div>
        <?php endif; ?>
        <?php if ($answer_done): ?>
            <div class="alert alert-success">✅ Your answer has been submitted for review and will appear once approved.</div>
        <?php endif; ?>

        <?php if (!empty($search_query)): ?>

            <?php if (!empty($solutions)): ?>
                <p style="color:#718096;font-size:0.9rem;margin-bottom:16px">
                    Found <strong><?= count($solutions) ?></strong> result(s) for
                    "<strong><?= htmlspecialchars($search_query) ?></strong>"
                </p>
                <?php foreach ($solutions as $sol): ?>
                <div class="result-card">
                    <h3><?= htmlspecialchars($sol['question']) ?></h3>
                    <div class="result-answer"><?= $sol['answer'] ?></div>
                    <div class="result-meta">📁 <?= htmlspecialchars($sol['category_name'] ?? '—') ?></div>
                </div>
                <?php endforeach; ?>

            <?php elseif ($no_results): ?>
                <div class="no-results-box">
                    <h3>🚩 No answer found</h3>
                    <p>We could not find an answer for "<strong><?= htmlspecialchars($search_query) ?></strong>".</p>
                    <p style="font-size:0.88rem;margin-top:8px">You can raise a flag so our team investigates, or submit an answer if you know one.</p>
                </div>

                <!-- Red flag form -->
                <div class="card" style="border-left:5px solid #dc2626">
                    <div class="card-title">🚩 Raise a Flag — Ask Our Team</div>
                    <form method="POST">
                        <input type="hidden" name="action" value="raise_flag">
                        <div class="form-group">
                            <label class="form-label">Your Question</label>
                            <input class="form-control" type="text" name="flag_question"
                                   value="<?= htmlspecialchars($search_query) ?>"
                                   placeholder="Describe your question">
                        </div>
                        <button type="submit" class="btn btn-danger">🚩 Raise Flag</button>
                    </form>
                </div>

                <!-- Submit answer form -->
                <div class="card" style="border-left:5px solid #16a34a">
                    <div class="card-title">💡 Know the Answer? Submit It for Review</div>
                    <form method="POST">
                        <input type="hidden" name="action" value="submit_answer">
                        <div class="form-group">
                            <label class="form-label">Category <span class="required">*</span></label>
                            <select class="form-control" name="category_id" required>
                                <option value="">-- Select category --</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>">
                                    <?= str_repeat('&nbsp;&nbsp;', $cat['parent_id'] ? 1 : 0) ?>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Question <span class="required">*</span></label>
                            <input class="form-control" type="text" name="question"
                                   value="<?= htmlspecialchars($search_query) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Your Answer <span class="required">*</span></label>
                            <textarea class="form-control" name="answer_text"
                                      placeholder="Type your answer here..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-success">💡 Submit for Review</button>
                    </form>
                    <p style="font-size:0.82rem;color:#718096;margin-top:12px">
                        Your answer will be reviewed by an admin before it goes live.
                    </p>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="alert alert-info">
                💡 Type a question in the search box above to find answers.
                If no answer is found you can raise a flag or submit your own answer for review.
            </div>
        <?php endif; ?>

    </div>
</main>
</div>
</body>
</html>