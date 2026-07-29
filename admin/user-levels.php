<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/settings-helper.php';
admin_require_login();

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_level'])) {
        $result = admin_save_user_level($conn, $_POST, (int) ($_POST['id'] ?? 0));
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    } elseif (isset($_POST['delete_level'])) {
        $result = admin_delete_user_level($conn, (int) ($_POST['id'] ?? 0));
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    }
}

$levels = admin_fetch_user_levels($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Levels — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-layers"></i> User Levels</h1>
        <p>Manage reseller tiers, discounts, and funding requirements</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-toolbar" style="margin-bottom:20px;">
        <div></div>
        <button type="button" class="admin-btn" style="width:auto;padding:12px 18px;" data-modal-open="levelModal">
            <i class="bi bi-plus-lg"></i> Add Level
        </button>
    </div>

    <div class="admin-card">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Level</th>
                        <th>Key</th>
                        <th>Discount</th>
                        <th>Min Funding</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($levels as $l): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($l['level_name']); ?></strong><br><small style="color:var(--admin-muted)"><?php echo htmlspecialchars($l['description']); ?></small></td>
                        <td><?php echo htmlspecialchars($l['level_key']); ?></td>
                        <td><?php echo number_format((float) $l['discount_percent'], 2); ?>%</td>
                        <td><?php echo admin_money($l['min_funding']); ?></td>
                        <td><?php echo (int) $l['sort_order']; ?></td>
                        <td><span class="admin-badge <?php echo ($l['status'] ?? '') === 'Active' ? 'success' : 'pending'; ?>"><?php echo htmlspecialchars($l['status']); ?></span></td>
                        <td>
                            <div class="admin-table-actions">
                                <button type="button" class="admin-btn-icon" title="Edit"
                                    data-id="<?php echo (int) $l['id']; ?>"
                                    data-level_name="<?php echo htmlspecialchars($l['level_name']); ?>"
                                    data-level_key="<?php echo htmlspecialchars($l['level_key']); ?>"
                                    data-discount_percent="<?php echo htmlspecialchars($l['discount_percent']); ?>"
                                    data-min_funding="<?php echo htmlspecialchars($l['min_funding']); ?>"
                                    data-description="<?php echo htmlspecialchars($l['description'] ?? ''); ?>"
                                    data-sort_order="<?php echo (int) $l['sort_order']; ?>"
                                    data-status="<?php echo htmlspecialchars($l['status']); ?>"
                                    onclick="fillLevelForm(this)"><i class="bi bi-pencil"></i></button>
                                <form method="POST" data-confirm="Delete this level?" style="display:inline;">
                                    <input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>">
                                    <button type="submit" name="delete_level" value="1" class="admin-btn-icon danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<div class="admin-modal-overlay" id="levelModal">
    <div class="admin-modal">
        <div class="admin-modal-head">
            <h3><i class="bi bi-layers"></i> <span id="levelModalTitle">Add User Level</span></h3>
            <button type="button" class="admin-modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" id="levelForm">
            <input type="hidden" name="id" id="levelId" value="0">
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div class="admin-form-group"><label>Level Name *</label><input type="text" name="level_name" id="levelName" required></div>
                    <div class="admin-form-group"><label>Level Key *</label><input type="text" name="level_key" id="levelKey" required></div>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group"><label>Discount (%)</label><input type="number" name="discount_percent" id="levelDiscount" min="0" max="100" step="0.01" value="0"></div>
                    <div class="admin-form-group"><label>Min Funding (₦)</label><input type="number" name="min_funding" id="levelMinFunding" min="0" step="0.01" value="0"></div>
                </div>
                <div class="admin-form-group"><label>Description</label><input type="text" name="description" id="levelDesc"></div>
                <div class="admin-form-row">
                    <div class="admin-form-group"><label>Sort Order</label><input type="number" name="sort_order" id="levelSort" value="0" min="0"></div>
                    <div class="admin-form-group"><label>Status</label><select name="status" id="levelStatus"><option value="Active">Active</option><option value="Inactive">Inactive</option></select></div>
                </div>
            </div>
            <div class="admin-modal-foot">
                <button type="button" class="admin-btn-outline" data-modal-close>Cancel</button>
                <button type="submit" name="save_level" value="1" class="admin-btn" style="width:auto;padding:12px 20px;"><i class="bi bi-check-lg"></i> Save</button>
            </div>
        </form>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
<script src="../assets/js/admin-data.js"></script>
<script>
function fillLevelForm(btn) {
    document.getElementById('levelModalTitle').textContent = 'Edit User Level';
    document.getElementById('levelId').value = btn.dataset.id || '0';
    document.getElementById('levelName').value = btn.dataset.level_name || '';
    document.getElementById('levelKey').value = btn.dataset.level_key || '';
    document.getElementById('levelDiscount').value = btn.dataset.discount_percent || '0';
    document.getElementById('levelMinFunding').value = btn.dataset.min_funding || '0';
    document.getElementById('levelDesc').value = btn.dataset.description || '';
    document.getElementById('levelSort').value = btn.dataset.sort_order || '0';
    document.getElementById('levelStatus').value = btn.dataset.status || 'Active';
    document.getElementById('levelModal').classList.add('active');
}
document.querySelector('[data-modal-open="levelModal"]').addEventListener('click', function() {
    document.getElementById('levelModalTitle').textContent = 'Add User Level';
    document.getElementById('levelForm').reset();
    document.getElementById('levelId').value = '0';
});
</script>
</body>
</html>
