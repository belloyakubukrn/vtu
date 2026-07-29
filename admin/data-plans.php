<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/data-helper.php';
admin_require_login();
admin_ensure_data_tables($conn);

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_plan'])) {
        $result = admin_save_plan($conn, $_POST, (int) ($_POST['id'] ?? 0));
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    } elseif (isset($_POST['delete_plan'])) {
        $result = admin_delete_plan($conn, (int) ($_POST['id'] ?? 0));
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    } elseif (isset($_POST['duplicate_plan'])) {
        $result = admin_duplicate_plan($conn, (int) ($_POST['id'] ?? 0));
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    } elseif (isset($_POST['bulk_action'])) {
        $ids = $_POST['plan_ids'] ?? [];
        $result = admin_bulk_plan_action($conn, $ids, $_POST['bulk_action'] ?? '');
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    }
}

$search = trim($_GET['q'] ?? '');
$network_filter = trim($_GET['network'] ?? '');
$category_filter = trim($_GET['category'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));

$result = admin_fetch_plans($conn, [
    'search' => $search,
    'network' => $network_filter,
    'category' => $category_filter,
    'status' => $status_filter,
    'page' => $page,
    'per_page' => 20,
]);

$plans = $result['rows'];
$total = $result['total'];
$pages = $result['pages'];

$network_options = admin_networks_from_db($conn);
$category_options = admin_category_options($conn, $network_filter);

$active_count = 0;
$stats_q = mysqli_query($conn, "SELECT status, COUNT(*) AS c FROM data_plans GROUP BY status");
$status_counts = ['Active' => 0, 'Inactive' => 0];
if ($stats_q) {
    while ($row = mysqli_fetch_assoc($stats_q)) {
        $status_counts[$row['status']] = (int) $row['c'];
        if ($row['status'] === 'Active') $active_count = (int) $row['c'];
    }
}

$filter_params = [
    'q' => $search,
    'network' => $network_filter,
    'category' => $category_filter,
    'status' => $status_filter,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Plans — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .admin-filters-bar.plans { grid-template-columns: 1fr 140px 140px 120px auto; }
        @media (max-width: 768px) { .admin-filters-bar.plans { grid-template-columns: 1fr; } }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-wifi"></i> Data Plans</h1>
        <p><?php echo number_format($total); ?> plan<?php echo $total === 1 ? '' : 's'; ?> configured</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-wifi"></i></div>
            <div><p>Total Plans</p><h3><?php echo number_format($total); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-check-circle"></i></div>
            <div><p>Active</p><h3><?php echo number_format($active_count); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon orange"><i class="bi bi-pause-circle"></i></div>
            <div><p>Inactive</p><h3><?php echo number_format($status_counts['Inactive'] ?? 0); ?></h3></div>
        </div>
    </div>

    <div class="admin-toolbar">
        <form class="admin-filters-bar plans" method="GET" style="flex:1;margin:0;">
            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search plan, network, category, API ID...">
            <select name="network" onchange="this.form.submit()">
                <option value="">All Networks</option>
                <?php foreach ($network_options as $net): ?>
                    <option value="<?php echo htmlspecialchars($net['network_key']); ?>" <?php echo $network_filter === $net['network_key'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($net['label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach ($category_options as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat['name']); ?>" <?php echo $category_filter === $cat['name'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['network_key'] . ' — ' . $cat['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="">All Status</option>
                <option value="Active" <?php echo $status_filter === 'Active' ? 'selected' : ''; ?>>Active</option>
                <option value="Inactive" <?php echo $status_filter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
            <button type="submit" class="admin-btn" style="width:auto;padding:12px 20px;"><i class="bi bi-search"></i> Filter</button>
        </form>
        <div class="admin-toolbar-actions">
            <button type="button" class="admin-btn" style="width:auto;padding:12px 18px;" data-modal-open="planModal">
                <i class="bi bi-plus-lg"></i> Add Plan
            </button>
        </div>
    </div>

    <form method="POST" id="bulkForm" class="admin-bulk-bar">
        <strong><span data-selected-count>0</span> selected</strong>
        <button type="submit" name="bulk_action" value="activate" class="admin-btn-sm">Activate</button>
        <button type="submit" name="bulk_action" value="deactivate" class="admin-btn-sm">Deactivate</button>
        <button type="submit" name="bulk_action" value="delete" class="admin-btn-sm" style="background:#ef4444;" onclick="return confirm('Delete selected plans?');">Delete</button>
    </form>

    <div class="admin-card">
        <div class="admin-table-wrap">
            <?php if (empty($plans)): ?>
                <div class="admin-empty"><i class="bi bi-wifi"></i>No data plans found</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width:36px;"><input type="checkbox" id="selectAllPlans"></th>
                            <th>Network</th>
                            <th>Category</th>
                            <th>Plan</th>
                            <th>API ID</th>
                            <th>Validity</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($plans as $p): ?>
                        <tr>
                            <td><input type="checkbox" class="plan-check" form="bulkForm" name="plan_ids[]" value="<?php echo (int) $p['id']; ?>"></td>
                            <td><strong><?php echo htmlspecialchars($p['network'] ?? '—'); ?></strong></td>
                            <td><?php echo htmlspecialchars($p['category'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($p['plan_name'] ?? '—'); ?></td>
                            <td><code><?php echo (int) ($p['api_plan_id'] ?? 0); ?></code></td>
                            <td><?php echo htmlspecialchars($p['validity'] ?? '—'); ?></td>
                            <td><?php echo admin_money($p['amount'] ?? 0); ?></td>
                            <td>
                                <span class="admin-badge <?php echo strtolower($p['status'] ?? 'active') === 'active' ? 'success' : 'pending'; ?>">
                                    <?php echo htmlspecialchars($p['status'] ?? 'Active'); ?>
                                </span>
                            </td>
                            <td>
                                <div class="admin-table-actions">
                                    <button type="button" class="admin-btn-icon" title="Edit"
                                        data-fill-form="planForm"
                                        data-id="<?php echo (int) $p['id']; ?>"
                                        data-network="<?php echo htmlspecialchars($p['network'] ?? ''); ?>"
                                        data-category="<?php echo htmlspecialchars($p['category'] ?? ''); ?>"
                                        data-plan_name="<?php echo htmlspecialchars($p['plan_name'] ?? ''); ?>"
                                        data-api_plan_id="<?php echo (int) ($p['api_plan_id'] ?? 0); ?>"
                                        data-amount="<?php echo htmlspecialchars($p['amount'] ?? ''); ?>"
                                        data-validity="<?php echo htmlspecialchars($p['validity'] ?? ''); ?>"
                                        data-status="<?php echo htmlspecialchars($p['status'] ?? 'Active'); ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                                        <button type="submit" name="duplicate_plan" value="1" class="admin-btn-icon" title="Duplicate">
                                            <i class="bi bi-copy"></i>
                                        </button>
                                    </form>
                                    <form method="POST" data-confirm="Delete this plan?" style="display:inline;">
                                        <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                                        <button type="submit" name="delete_plan" value="1" class="admin-btn-icon danger" title="Delete">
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

    <?php echo admin_data_pagination('data-plans.php', $filter_params, $page, $pages); ?>
</main>

<div class="admin-modal-overlay" id="planModal">
    <div class="admin-modal">
        <div class="admin-modal-head">
            <h3><i class="bi bi-wifi"></i> <span id="planModalTitle">Add Data Plan</span></h3>
            <button type="button" class="admin-modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" id="planForm">
            <input type="hidden" name="id" id="planId" value="0">
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label>Network *</label>
                        <select name="network" id="planNetwork" required>
                            <option value="">Select network</option>
                            <?php foreach ($network_options as $net): ?>
                                <option value="<?php echo htmlspecialchars($net['network_key']); ?>">
                                    <?php echo htmlspecialchars($net['label']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label>Category *</label>
                        <input type="text" name="category" id="planCategory" list="categoryList" placeholder="e.g. SME, Gifting" required>
                        <datalist id="categoryList">
                            <?php foreach (admin_category_options($conn) as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['name']); ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>
                <div class="admin-form-group">
                    <label>Plan Name *</label>
                    <input type="text" name="plan_name" id="planName" placeholder="e.g. 1GB Daily" required>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label>API Plan ID *</label>
                        <input type="number" name="api_plan_id" id="planApiId" min="1" required>
                    </div>
                    <div class="admin-form-group">
                        <label>Price (₦) *</label>
                        <input type="number" name="amount" id="planAmount" min="0.01" step="0.01" required>
                    </div>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label>Validity</label>
                        <input type="text" name="validity" id="planValidity" placeholder="e.g. 30 Days, 1 Day">
                    </div>
                    <div class="admin-form-group">
                        <label>Status</label>
                        <select name="status" id="planStatus">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="admin-modal-foot">
                <button type="button" class="admin-btn-outline" data-modal-close>Cancel</button>
                <button type="submit" name="save_plan" value="1" class="admin-btn" style="width:auto;padding:12px 20px;">
                    <i class="bi bi-check-lg"></i> Save Plan
                </button>
            </div>
        </form>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
<script src="../assets/js/admin-data.js"></script>
<script>
document.querySelectorAll('[data-fill-form="planForm"]').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.getElementById('planModalTitle').textContent = 'Edit Data Plan';
        document.getElementById('planId').value = btn.dataset.id || '0';
        document.getElementById('planNetwork').value = btn.dataset.network || '';
        document.getElementById('planCategory').value = btn.dataset.category || '';
        document.getElementById('planName').value = btn.dataset.plan_name || '';
        document.getElementById('planApiId').value = btn.dataset.api_plan_id || '';
        document.getElementById('planAmount').value = btn.dataset.amount || '';
        document.getElementById('planValidity').value = btn.dataset.validity || '';
        document.getElementById('planStatus').value = btn.dataset.status || 'Active';
    });
});
document.querySelector('[data-modal-open="planModal"]').addEventListener('click', function() {
    document.getElementById('planModalTitle').textContent = 'Add Data Plan';
    document.getElementById('planForm').reset();
    document.getElementById('planId').value = '0';
});
</script>
</body>
</html>
