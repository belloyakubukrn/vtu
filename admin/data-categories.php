<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/data-helper.php';
admin_require_login();
admin_ensure_data_tables($conn);

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_category'])) {
        $result = admin_save_category($conn, $_POST, (int) ($_POST['id'] ?? 0));
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    } elseif (isset($_POST['delete_category'])) {
        $result = admin_delete_category($conn, (int) ($_POST['id'] ?? 0));
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    }
}

$search = trim($_GET['q'] ?? '');
$network_filter = trim($_GET['network'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$categories = admin_fetch_categories($conn, [
    'search' => $search,
    'network' => $network_filter,
    'status' => $status_filter,
]);

$network_options = admin_networks_from_db($conn);
$active_count = 0;
foreach ($categories as $c) {
    if (($c['status'] ?? '') === 'Active') $active_count++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Categories — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-tags"></i> Data Categories</h1>
        <p>Organize data plans by category per network</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-tags"></i></div>
            <div><p>Total Categories</p><h3><?php echo count($categories); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-check-circle"></i></div>
            <div><p>Active</p><h3><?php echo $active_count; ?></h3></div>
        </div>
    </div>

    <div class="admin-toolbar">
        <form class="admin-filters-bar" method="GET" style="flex:1;margin:0;grid-template-columns:1fr 160px 160px auto;">
            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search category name...">
            <select name="network">
                <option value="">All Networks</option>
                <?php foreach ($network_options as $net): ?>
                    <option value="<?php echo htmlspecialchars($net['network_key']); ?>" <?php echo $network_filter === $net['network_key'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($net['label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="">All Status</option>
                <option value="Active" <?php echo $status_filter === 'Active' ? 'selected' : ''; ?>>Active</option>
                <option value="Inactive" <?php echo $status_filter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
            <button type="submit" class="admin-btn" style="width:auto;padding:12px 20px;"><i class="bi bi-search"></i> Search</button>
        </form>
        <div class="admin-toolbar-actions">
            <button type="button" class="admin-btn" style="width:auto;padding:12px 18px;" data-modal-open="categoryModal">
                <i class="bi bi-plus-lg"></i> Add Category
            </button>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-table-wrap">
            <?php if (empty($categories)): ?>
                <div class="admin-empty"><i class="bi bi-tags"></i>No categories found</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Network</th>
                        <th>Description</th>
                        <th>Plans</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $c): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($c['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($c['network_key']); ?></td>
                        <td><?php echo htmlspecialchars($c['description'] ?: '—'); ?></td>
                        <td><span class="admin-badge active"><?php echo (int) ($c['plan_count'] ?? 0); ?></span></td>
                        <td><?php echo (int) $c['sort_order']; ?></td>
                        <td>
                            <span class="admin-badge <?php echo ($c['status'] ?? '') === 'Active' ? 'success' : 'pending'; ?>">
                                <?php echo htmlspecialchars($c['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="admin-table-actions">
                                <button type="button" class="admin-btn-icon" title="Edit"
                                    data-fill-form="categoryForm"
                                    data-id="<?php echo (int) $c['id']; ?>"
                                    data-network_key="<?php echo htmlspecialchars($c['network_key']); ?>"
                                    data-name="<?php echo htmlspecialchars($c['name']); ?>"
                                    data-description="<?php echo htmlspecialchars($c['description'] ?? ''); ?>"
                                    data-sort_order="<?php echo (int) $c['sort_order']; ?>"
                                    data-status="<?php echo htmlspecialchars($c['status']); ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" data-confirm="Delete this category?" style="display:inline;">
                                    <input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>">
                                    <button type="submit" name="delete_category" value="1" class="admin-btn-icon danger" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</main>

<div class="admin-modal-overlay" id="categoryModal">
    <div class="admin-modal">
        <div class="admin-modal-head">
            <h3><i class="bi bi-tags"></i> <span id="categoryModalTitle">Add Category</span></h3>
            <button type="button" class="admin-modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" id="categoryForm">
            <input type="hidden" name="id" id="categoryId" value="0">
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label>Network *</label>
                    <select name="network_key" id="categoryNetwork" required>
                        <option value="">Select network</option>
                        <?php foreach ($network_options as $net): ?>
                            <option value="<?php echo htmlspecialchars($net['network_key']); ?>">
                                <?php echo htmlspecialchars($net['label']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-form-group">
                    <label>Category Name *</label>
                    <input type="text" name="name" id="categoryName" placeholder="e.g. SME, Gifting, Corporate" required>
                </div>
                <div class="admin-form-group">
                    <label>Description</label>
                    <input type="text" name="description" id="categoryDescription" placeholder="Optional short description">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" id="categorySort" value="0" min="0">
                    </div>
                    <div class="admin-form-group">
                        <label>Status</label>
                        <select name="status" id="categoryStatus">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="admin-modal-foot">
                <button type="button" class="admin-btn-outline" data-modal-close>Cancel</button>
                <button type="submit" name="save_category" value="1" class="admin-btn" style="width:auto;padding:12px 20px;">
                    <i class="bi bi-check-lg"></i> Save Category
                </button>
            </div>
        </form>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
<script src="../assets/js/admin-data.js"></script>
<script>
document.querySelectorAll('[data-fill-form="categoryForm"]').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.getElementById('categoryModalTitle').textContent = 'Edit Category';
        document.getElementById('categoryId').value = btn.dataset.id || '0';
        document.getElementById('categoryNetwork').value = btn.dataset.network_key || '';
        document.getElementById('categoryName').value = btn.dataset.name || '';
        document.getElementById('categoryDescription').value = btn.dataset.description || '';
        document.getElementById('categorySort').value = btn.dataset.sort_order || '0';
        document.getElementById('categoryStatus').value = btn.dataset.status || 'Active';
    });
});
document.querySelector('[data-modal-open="categoryModal"]').addEventListener('click', function() {
    document.getElementById('categoryModalTitle').textContent = 'Add Category';
    document.getElementById('categoryForm').reset();
    document.getElementById('categoryId').value = '0';
});
</script>
</body>
</html>
