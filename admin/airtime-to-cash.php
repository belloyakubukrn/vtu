<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/../includes/networks.php';
admin_require_login();

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_atc_config'])) {
    admin_set_setting($conn, 'atc_rate', trim($_POST['atc_rate'] ?? '0.75'));
    admin_set_setting($conn, 'atc_min', trim($_POST['atc_min'] ?? '500'));
    admin_set_setting($conn, 'atc_status', trim($_POST['atc_status'] ?? 'active'));
    $message = 'Airtime to Cash settings saved.';
    $message_type = 'success';
}

$rate = admin_get_setting($conn, 'atc_rate', '0.75');
$min = admin_get_setting($conn, 'atc_min', '500');
$status = admin_get_setting($conn, 'atc_status', 'active');

$atc_trx = 0;
$tq = mysqli_query($conn, "SELECT COUNT(*) AS c FROM transactions WHERE LOWER(type) LIKE '%airtime to cash%' OR LOWER(description) LIKE '%airtime to cash%'");
if ($tq) $atc_trx = (int) mysqli_fetch_assoc($tq)['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Airtime to Cash — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-cash-coin"></i> Airtime to Cash</h1>
        <p>Configure conversion rate and limits</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-stats" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;">
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-percent"></i></div>
            <div><p>Current Rate</p><h3><?php echo round((float) $rate * 100); ?>%</h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-currency-exchange"></i></div>
            <div><p>Min Amount</p><h3><?php echo admin_money($min); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon orange"><i class="bi bi-receipt"></i></div>
            <div><p>Total Requests</p><h3><?php echo number_format($atc_trx); ?></h3></div>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card-head"><h3><i class="bi bi-gear"></i> Configuration</h3></div>
        <div class="admin-card-body">
            <form method="POST" class="admin-form">
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label>Conversion Rate (0.75 = 75%)</label>
                        <input type="number" name="atc_rate" step="0.01" min="0.01" max="1" value="<?php echo htmlspecialchars($rate); ?>">
                    </div>
                    <div class="admin-form-group">
                        <label>Minimum Airtime (₦)</label>
                        <input type="number" name="atc_min" min="100" value="<?php echo htmlspecialchars($min); ?>">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label>Service Status</label>
                    <select name="atc_status">
                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <button type="submit" name="save_atc_config" value="1" class="admin-btn" style="width:auto;padding:12px 24px;">
                    <i class="bi bi-check-circle"></i> Save Settings
                </button>
            </form>
        </div>
    </div>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
