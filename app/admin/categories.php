<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/db.php';
require_role(['system_admin', 'admin']);

$page_title = 'Category Management';
$active_nav = 'categories';
$message = '';
$error   = '';

function get_category_tree(PDO $pdo): array {
    $stmt = $pdo->query("
        SELECT c.id, c.name, c.parent_id, u.full_name AS created_by_name
        FROM categories c
        LEFT JOIN users u ON u.id = c.created_by
        ORDER BY c.parent_id ASC, c.name ASC
    ");
    $all = $stmt->fetchAll();
    $lookup = [];
    foreach ($all as $row) { $row['children'] = []; $lookup[$row['id']] = $row; }
    $tree = [];
    foreach ($lookup as $id => $row) {
        if ($row['parent_id'] === null) $tree[] = &$lookup[$id];
        elseif (isset($lookup[$row['parent_id']])) $lookup[$row['parent_id']]['children'][] = &$lookup[$id];
    }
    return $tree;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name      = trim($_POST['name'] ?? '');
        $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        if (empty($name)) { $error = "Category name cannot be empty."; }
        else {
            $pdo->prepare("INSERT INTO categories (name, parent_id, created_by) VALUES (?, ?, ?)")
                ->execute([$name, $parent_id, current_user_id()]);
            $message = "Category <strong>" . htmlspecialchars($name) . "</strong> added successfully.";
        }
    }
    elseif ($action === 'rename') {
        $id = (int)($_POST['id'] ?? 0); $name = trim($_POST['name'] ?? '');
        if (empty($name) || $id <= 0) { $error = "Please provide a valid name."; }
        else {
            $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?")->execute([$name, $id]);
            $message = "Category renamed to <strong>" . htmlspecialchars($name) . "</strong>.";
        }
    }
    elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM solutions WHERE category_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            $error = "Cannot delete — solutions are using this category. Reassign them first.";
        } else {
            $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
            $message = "Category deleted successfully.";
        }
    }
}

$all_cats = $pdo->query("SELECT id, name, parent_id FROM categories ORDER BY name ASC")->fetchAll();
$tree     = get_category_tree($pdo);

function render_tree(array $nodes, int $depth = 0): void {
    $labels = ['Category', 'Sub-category', 'Sub-title'];
    foreach ($nodes as $node) {
        $label   = $labels[min($depth, 2)];
        $padding = $depth * 32;
        echo "<tr>";
        echo "<td style='padding-left:" . ($padding + 16) . "px'>";
        if ($depth > 0) echo "<span style='color:#cbd5e1;margin-right:8px'>└</span>";
        echo "<strong>" . htmlspecialchars($node['name']) . "</strong>";
        echo " <span class='badge badge-gray' style='margin-left:6px;font-size:0.7rem'>{$label}</span>";
        echo "</td>";
        echo "<td style='color:#718096;font-size:0.85rem'>" . htmlspecialchars($node['created_by_name'] ?? '—') . "</td>";
        echo "<td>";
        echo "<form method='POST' style='display:inline;margin-right:6px'>
                <input type='hidden' name='action' value='rename'>
                <input type='hidden' name='id' value='{$node['id']}'>
                <input type='text' name='name' value='" . htmlspecialchars($node['name']) . "'
                       class='form-control' style='width:180px;display:inline;padding:7px 10px;font-size:0.88rem;min-height:auto'>
                <button type='submit' class='btn btn-primary btn-sm' style='margin-left:6px'>Rename</button>
              </form>";
        echo "<form method='POST' style='display:inline'
                    data-confirm='Delete \"" . htmlspecialchars($node['name']) . "\" and all its sub-categories? This cannot be undone.'>
                <input type='hidden' name='action' value='delete'>
                <input type='hidden' name='id' value='{$node['id']}'>
                <button type='submit' class='btn btn-danger btn-sm'>Delete</button>
              </form>";
        echo "</td></tr>";
        if (!empty($node['children'])) render_tree($node['children'], $depth + 1);
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-topbar">
    <div>
        <div class="page-title">Category Management</div>
        <div class="breadcrumb">
            <a href="/admin/system_dashboard.php">Dashboard</a>
            <span>›</span> Categories
        </div>
    </div>
</div>

<?php if ($message): ?><div class="alert alert-success">✅ <?= $message ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error">⚠️ <?= $error ?></div><?php endif; ?>

<!-- ADD FORM -->
<div class="card">
    <div class="card-title">Add New Category / Sub-category / Sub-title</div>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Name <span class="required">*</span></label>
                <input type="text" name="name" class="form-control" placeholder="Enter name" required>
            </div>
            <div class="form-group">
                <label class="form-label">
                    Parent
                    <span style="font-weight:400;color:#718096;font-size:0.82rem">(leave blank for top-level)</span>
                </label>
                <select name="parent_id" class="form-control">
                    <option value="">-- None (Top-level Category) --</option>
                    <?php foreach ($all_cats as $cat): ?>
                        <option value="<?= $cat['id'] ?>">
                            <?= str_repeat('&nbsp;&nbsp;&nbsp;', $cat['parent_id'] ? 1 : 0) ?>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">➕ Add Category</button>
    </form>
</div>

<!-- TREE TABLE -->
<div class="card">
    <div class="card-title">
        All Categories
        <span style="font-size:0.82rem;font-weight:400;color:#718096;margin-left:8px">
            (<?= count($all_cats) ?> total)
        </span>
    </div>
    <?php if (empty($tree)): ?>
        <div class="alert alert-info">No categories yet. Add one above to get started.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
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
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>