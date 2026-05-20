<?php
// ============================================================
// admin/categories.php
// Manage categories, sub-categories and sub-titles
// Accessible by: system_admin, admin
// ============================================================

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/db.php';
require_role(['system_admin', 'admin']);

$message = '';
$error   = '';

// ── Helper: get all categories as a nested tree ──────────────
// Returns array of top-level categories, each with ->children
// children can also have their own children (sub-titles)
function get_category_tree(PDO $pdo): array {
    $stmt = $pdo->query("
        SELECT c.id, c.name, c.parent_id, u.full_name AS created_by_name
        FROM categories c
        LEFT JOIN users u ON u.id = c.created_by
        ORDER BY c.parent_id ASC, c.name ASC
    ");
    $all = $stmt->fetchAll();

    // Build a lookup array indexed by id
    $lookup = [];
    foreach ($all as $row) {
        $row['children'] = [];
        $lookup[$row['id']] = $row;
    }

    // Build tree — attach children to their parent
    $tree = [];
    foreach ($lookup as $id => $row) {
        if ($row['parent_id'] === null) {
            $tree[] = &$lookup[$id];
        } else {
            if (isset($lookup[$row['parent_id']])) {
                $lookup[$row['parent_id']]['children'][] = &$lookup[$id];
            }
        }
    }
    return $tree;
}

// ── Handle POST actions ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ADD category
    if ($action === 'add') {
        $name      = trim($_POST['name'] ?? '');
        $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;

        if (empty($name)) {
            $error = "Category name cannot be empty.";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO categories (name, parent_id, created_by)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$name, $parent_id, current_user_id()]);
            $message = "Category <strong>" . htmlspecialchars($name) . "</strong> added successfully.";
        }
    }

    // RENAME category
    elseif ($action === 'rename') {
        $id   = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');

        if (empty($name) || $id <= 0) {
            $error = "Please provide a valid name.";
        } else {
            $stmt = $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?");
            $stmt->execute([$name, $id]);
            $message = "Category renamed to <strong>" . htmlspecialchars($name) . "</strong>.";
        }
    }

    // DELETE category
    elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            $error = "Invalid category.";
        } else {
            // Check if any solutions use this category
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM solutions WHERE category_id = ?");
            $stmt->execute([$id]);
            $count = $stmt->fetchColumn();

            if ($count > 0) {
                $error = "Cannot delete — $count solution(s) are using this category. Reassign or delete those solutions first.";
            } else {
                // ON DELETE CASCADE in DB will remove sub-categories too
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                $message = "Category deleted successfully.";
            }
        }
    }
}

// Get all top-level categories for the Add form dropdown
$stmt = $pdo->query("SELECT id, name, parent_id FROM categories ORDER BY name ASC");
$all_cats = $stmt->fetchAll();

// Build tree for display
$tree = get_category_tree($pdo);

// ── Recursive function to display the tree as HTML ────────────
function render_tree(array $nodes, int $depth = 0): void {
    $indent_labels = ['Category', 'Sub-category', 'Sub-title'];
    foreach ($nodes as $node) {
        $label = $indent_labels[min($depth, 2)];
        $padding = $depth * 28;
        echo "<tr>";
        echo "<td style='padding-left:{$padding}px'>";
        if ($depth > 0) echo "<span style='color:#aaa;margin-right:6px'>└</span>";
        echo "<strong>" . htmlspecialchars($node['name']) . "</strong>";
        echo " <span style='font-size:12px;color:#888;margin-left:6px'>({$label})</span>";
        echo "</td>";
        echo "<td>" . htmlspecialchars($node['created_by_name'] ?? '—') . "</td>";
        echo "<td>";
        // Rename form inline
        echo "<form method='POST' style='display:inline'>
                <input type='hidden' name='action' value='rename'>
                <input type='hidden' name='id' value='{$node['id']}'>
                <input type='text' name='name' value='" . htmlspecialchars($node['name']) . "' style='width:160px;padding:4px 8px;font-size:13px;border:1px solid #ccc;border-radius:4px'>
                <button type='submit' style='padding:4px 10px;font-size:13px;background:#1a56db;color:white;border:none;border-radius:4px;cursor:pointer'>Rename</button>
              </form>";
        echo " &nbsp; ";
        // Delete form
        echo "<form method='POST' style='display:inline' onsubmit=\"return confirm('Delete this category and all its sub-categories?')\">
                <input type='hidden' name='action' value='delete'>
                <input type='hidden' name='id' value='{$node['id']}'>
                <button type='submit' style='padding:4px 10px;font-size:13px;background:#dc2626;color:white;border:none;border-radius:4px;cursor:pointer'>Delete</button>
              </form>";
        echo "</td>";
        echo "</tr>";

        // Render children recursively
        if (!empty($node['children'])) {
            render_tree($node['children'], $depth + 1);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management</title>
    <style>
        body { font-family: sans-serif; background: #f5f5f5; margin: 0; padding: 24px; }
        h2 { color: #1a56db; margin-top: 0; }
        .card { background: white; border-radius: 8px; padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .message { background: #ecfdf5; border: 1px solid #6ee7b7; color: #065f46; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
        .error   { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
        label { display: block; font-size: 14px; font-weight: bold; margin-bottom: 4px; color: #333; }
        select, input[type=text] { width: 100%; padding: 10px; font-size: 15px; border: 1px solid #ccc; border-radius: 6px; margin-bottom: 14px; box-sizing: border-box; }
        .btn { padding: 10px 22px; font-size: 15px; border: none; border-radius: 6px; cursor: pointer; }
        .btn-primary { background: #1a56db; color: white; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { background: #f1f5f9; text-align: left; padding: 10px 12px; border-bottom: 2px solid #e2e8f0; }
        td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        tr:hover td { background: #f8fafc; }
        .nav { margin-bottom: 20px; }
        .nav a { margin-right: 16px; color: #1a56db; text-decoration: none; font-size: 14px; }
        .nav a:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="nav">
    <a href="/admin/system_dashboard.php">← Dashboard</a>
    <a href="/admin/users.php">User Management</a>
    <a href="/admin/solutions.php">Solution Management</a>
    <a href="/admin/announcements.php">Announcement Management</a>
    <a href="/includes/logout.php" style="color:#dc2626">Logout</a>
</div>

<h2>Category Management</h2>

<?php if ($message): ?><div class="message"><?= $message ?></div><?php endif; ?>
<?php if ($error):   ?><div class="error"><?= $error ?></div><?php endif; ?>

<!-- ADD CATEGORY FORM -->
<div class="card">
    <h3 style="margin-top:0">Add New Category / Sub-category / Sub-title</h3>
    <form method="POST">
        <input type="hidden" name="action" value="add">

        <label for="name">Name</label>
        <input type="text" id="name" name="name" placeholder="Enter category name" required>

        <label for="parent_id">Parent (leave blank for top-level category)</label>
        <select id="parent_id" name="parent_id">
            <option value="">-- None (Top-level Category) --</option>
            <?php foreach ($all_cats as $cat): ?>
                <option value="<?= $cat['id'] ?>">
                    <?= str_repeat('&nbsp;&nbsp;&nbsp;', $cat['parent_id'] ? 1 : 0) ?>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-primary">Add Category</button>
    </form>
</div>

<!-- CATEGORY TREE TABLE -->
<div class="card">
    <h3 style="margin-top:0">All Categories</h3>
    <?php if (empty($tree)): ?>
        <p style="color:#888">No categories yet. Add one above.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Created By</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php render_tree($tree); ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

</body>
</html>