<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/data-helper.php';
admin_require_login();
admin_ensure_data_tables($conn);

$message = '';
$message_type = '';
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_network'])) {
        $result = admin_save_network($conn, $_POST, (int) ($_POST['id'] ?? 0));
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    } elseif (isset($_POST['delete_network'])) {
        $result = admin_delete_network($conn, (int) ($_POST['id'] ?? 0));
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    }
}

if (isset($_GET['edit'])) {
    $edit = admin_get_network($conn, (int) $_GET['edit']);
}

$search = trim($_GET['q'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$networks = admin_fetch_networks($conn, ['search' => $search, 'status' => $status_filter]);

$active_count = 0;
foreach ($networks as $n) {
    if (($n['status'] ?? '') === 'Active') $active_count++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Networks — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-diagram-3"></i> Data Networks</h1>
        <p>Manage networks shown on data and airtime pages</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-broadcast"></i></div>
            <div><p>Total Networks</p><h3><?php echo count($networks); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-check-circle"></i></div>
            <div><p>Active</p><h3><?php echo $active_count; ?></h3></div>
        </div>
    </div>

    <div class="admin-toolbar">
        <form class="admin-filters-bar" method="GET" style="flex:1;margin:0;">
            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search network key or label...">
            <select name="status">
                <option value="">All Status</option>
                <option value="Active" <?php echo $status_filter === 'Active' ? 'selected' : ''; ?>>Active</option>
                <option value="Inactive" <?php echo $status_filter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
            <div></div>
            <button type="submit" class="admin-btn" style="width:auto;padding:12px 20px;"><i class="bi bi-search"></i> Search</button>
        </form>
        <div class="admin-toolbar-actions">
            <button type="button" class="admin-btn" style="width:auto;padding:12px 18px;" data-modal-open="networkModal">
                <i class="bi bi-plus-lg"></i> Add Network
            </button>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-table-wrap">
            <?php if (empty($networks)): ?>
                <div class="admin-empty"><i class="bi bi-broadcast"></i>No networks found</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Network</th>
                        <th>Key</th>
                        <th>API ID</th>
                        <th>Categories</th>
                        <th>Plans</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($networks as $n):
                        $prefixes = json_decode($n['prefixes'] ?? '[]', true);
                        if (!is_array($prefixes)) $prefixes = [];
                    ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <?php if (!empty($n['logo'])): ?>
                                    <img src="../<?php echo htmlspecialchars($n['logo']); ?>" alt="" class="admin-network-logo">
                                <?php endif; ?>
                                <strong><?php echo htmlspecialchars($n['label']); ?></strong>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($n['network_key']); ?></td>
                        <td><?php echo (int) ($n['api_network_id'] ?? 0) ?: '—'; ?></td>
                        <td><span class="admin-badge active"><?php echo (int) ($n['category_count'] ?? 0); ?></span></td>
                        <td><span class="admin-badge success"><?php echo (int) ($n['plan_count'] ?? 0); ?></span></td>
                        <td><?php echo (int) $n['sort_order']; ?></td>
                        <td>
                            <span class="admin-badge <?php echo ($n['status'] ?? '') === 'Active' ? 'success' : 'pending'; ?>">
                                <?php echo htmlspecialchars($n['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="admin-table-actions">
                                <button type="button" class="admin-btn-icon" title="Edit"
                                    data-fill-form="networkForm"
                                    data-id="<?php echo (int) $n['id']; ?>"
                                    data-network_key="<?php echo htmlspecialchars($n['network_key']); ?>"
                                    data-label="<?php echo htmlspecialchars($n['label']); ?>"
                                    data-logo="<?php echo htmlspecialchars($n['logo'] ?? ''); ?>"
                                    data-color="<?php echo htmlspecialchars($n['color'] ?? '#003291'); ?>"
                                    data-prefixes="<?php echo htmlspecialchars(implode(', ', $prefixes)); ?>"
                                    data-api_network_id="<?php echo (int) ($n['api_network_id'] ?? 0); ?>"
                                    data-sort_order="<?php echo (int) $n['sort_order']; ?>"
                                    data-status="<?php echo htmlspecialchars($n['status']); ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" data-confirm="Delete this network? Categories under it will also be removed." style="display:inline;">
                                    <input type="hidden" name="id" value="<?php echo (int) $n['id']; ?>">
                                    <button type="submit" name="delete_network" value="1" class="admin-btn-icon danger" title="Delete">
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

<div class="admin-modal-overlay" id="networkModal">
    <div class="admin-modal">
        <div class="admin-modal-head">
            <h3><i class="bi bi-broadcast"></i> <span id="networkModalTitle">Add Network</span></h3>
            <button type="button" class="admin-modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" id="networkForm">
            <input type="hidden" name="id" id="networkId" value="0">
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label>Network Key *</label>
                        <input type="text" name="network_key" id="networkKey" placeholder="e.g. MTN" required>
                    </div>
                    <div class="admin-form-group">
                        <label>Display Label *</label>
                        <input type="text" name="label" id="networkLabel" placeholder="e.g. MTN Nigeria" required>
                    </div>
                </div>
                <div class="admin-form-group">
                    <label>Logo Path</label>
                    <input type="text" name="logo" id="networkLogo" placeholder="assets/images/networks/mtn.svg">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label>Brand Color</label>
                        <input type="color" name="color" id="networkColor" value="#003291">
                    </div>
                    <div class="admin-form-group">
                        <label>API Network ID</label>
                        <input type="number" name="api_network_id" id="networkApiId" min="0" placeholder="1">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label>Phone Prefixes *</label>
                    <textarea name="prefixes" id="networkPrefixes" rows="3" placeholder="0803, 0806, 0703..." required></textarea>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" id="networkSort" value="0" min="0">
                    </div>
                    <div class="admin-form-group">
                        <label>Status</label>
                        <select name="status" id="networkStatus">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="admin-modal-foot">
                <button type="button" class="admin-btn-outline" data-modal-close>Cancel</button>
                <button type="submit" name="save_network" value="1" class="admin-btn" style="width:auto;padding:12px 20px;">
                    <i class="bi bi-check-lg"></i> Save Network
                </button>
            </div>
        </form>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
<script src="../assets/js/admin-data.js"></script>
<script>
document.querySelectorAll('[data-fill-form="networkForm"]').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.getElementById('networkModalTitle').textContent = 'Edit Network';
        document.getElementById('networkId').value = btn.dataset.id || '0';
        document.getElementById('networkKey').value = btn.dataset.network_key || '';
        document.getElementById('networkLabel').value = btn.dataset.label || '';
        document.getElementById('networkLogo').value = btn.dataset.logo || '';
        document.getElementById('networkColor').value = btn.dataset.color || '#003291';
        document.getElementById('networkPrefixes').value = btn.dataset.prefixes || '';
        document.getElementById('networkApiId').value = btn.dataset.api_network_id || '';
        document.getElementById('networkSort').value = btn.dataset.sort_order || '0';
        document.getElementById('networkStatus').value = btn.dataset.status || 'Active';
    });
});
document.querySelector('[data-modal-open="networkModal"]').addEventListener('click', function() {
    document.getElementById('networkModalTitle').textContent = 'Add Network';
    document.getElementById('networkForm').reset();
    document.getElementById('networkId').value = '0';
    document.getElementById('networkColor').value = '#003291';
});
</script>
</body>
</html>
