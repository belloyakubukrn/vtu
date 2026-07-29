<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/../includes/providers.php';
admin_require_login();

$all_plans = [];
foreach ($cable_providers as $provider => $info) {
    foreach ($info['plans'] as $plan) {
        $all_plans[] = [
            'provider' => $provider,
            'label' => $info['label'],
            'id' => $plan['id'],
            'name' => $plan['name'],
            'amount' => $plan['amount'],
            'validity' => $plan['validity'],
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cable Plans — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-tv"></i> Cable Plans</h1>
        <p><?php echo count($all_plans); ?> TV subscription plans configured</p>
    </div>

    <div class="admin-stats">
        <?php foreach ($cable_providers as $key => $info): ?>
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi <?php echo htmlspecialchars($info['icon']); ?>"></i></div>
            <div>
                <p><?php echo htmlspecialchars($info['label']); ?></p>
                <h3><?php echo count($info['plans']); ?></h3>
                <small>plans</small>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="admin-card">
        <div class="admin-card-head"><h3><i class="bi bi-list-ul"></i> All Cable Plans</h3></div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Provider</th>
                        <th>Plan ID</th>
                        <th>Plan Name</th>
                        <th>Price</th>
                        <th>Validity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_plans as $p): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($p['label']); ?></strong></td>
                        <td><small><?php echo htmlspecialchars($p['id']); ?></small></td>
                        <td><?php echo htmlspecialchars($p['name']); ?></td>
                        <td><?php echo admin_money($p['amount']); ?></td>
                        <td><?php echo htmlspecialchars($p['validity']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
