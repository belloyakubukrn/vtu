<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
admin_require_login();

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_airtime_config'])) {
    admin_set_setting($conn, 'airtime_min', trim($_POST['airtime_min'] ?? '50'));
    admin_set_setting($conn, 'airtime_max', trim($_POST['airtime_max'] ?? '50000'));
    admin_set_setting($conn, 'airtime_status', trim($_POST['airtime_status'] ?? 'active'));
    $message = 'Airtime configuration saved.';
    $message_type = 'success';
}

$min = admin_get_setting($conn, 'airtime_min', '50');
$max = admin_get_setting($conn, 'airtime_max', '50000');
$status = admin_get_setting($conn, 'airtime_status', 'active');

require_once __DIR__ . '/../includes/networks.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Airtime Configs — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-phone"></i> Airtime Configs</h1>
        <p>Configure airtime purchase limits and service status</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-grid-2">
        <div class="admin-card">
            <div class="admin-card-head"><h3><i class="bi bi-sliders"></i> Settings</h3></div>
            <div class="admin-card-body">
                <form method="POST" class="admin-form">
                    <div class="admin-form-row">
                        <div class="admin-form-group">
                            <label>Minimum Amount (₦)</label>
                            <input type="number" name="airtime_min" value="<?php echo htmlspecialchars($min); ?>" min="1">
                        </div>
                        <div class="admin-form-group">
                            <label>Maximum Amount (₦)</label>
                            <input type="number" name="airtime_max" value="<?php echo htmlspecialchars($max); ?>" min="1">
                        </div>
                    </div>
                    <div class="admin-form-group">
                        <label>Service Status</label>
                        <select name="airtime_status">
                            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <button type="submit" name="save_airtime_config" value="1" class="admin-btn" style="width:auto;padding:12px 24px;">
                        <i class="bi bi-check-circle"></i> Save Config
                    </button>
                </form>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head"><h3><i class="bi bi-broadcast"></i> Supported Networks</h3></div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Network</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($networks as $key => $net): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($net['label']); ?></strong></td>
                            <td><span class="admin-badge success">Enabled</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
