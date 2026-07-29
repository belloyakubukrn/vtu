<?php
require_once __DIR__ . '/includes/auth.php';
admin_require_login();

$stats = admin_get_stats($conn);

$top_users = [];
$q = mysqli_query($conn,
    "SELECT id, fullname, email, balance FROM users ORDER BY balance DESC LIMIT 10"
);
if ($q) {
    while ($r = mysqli_fetch_assoc($q)) $top_users[] = $r;
}

$zero_balance = 0;
$zb = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE balance <= 0");
if ($zb) $zero_balance = (int) mysqli_fetch_assoc($zb)['c'];

$avg_balance = $stats['users'] > 0 ? $stats['total_balance'] / $stats['users'] : 0;

function admin_money($n) {
    return '₦' . number_format((float) $n, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wallets — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1>Wallet Overview</h1>
        <p>Monitor user wallet balances across the platform</p>
    </div>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon purple"><i class="bi bi-wallet2"></i></div>
            <div>
                <p>Total Balance</p>
                <h3><?php echo admin_money($stats['total_balance']); ?></h3>
                <small>All user wallets</small>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-people"></i></div>
            <div>
                <p>Users with Wallet</p>
                <h3><?php echo number_format($stats['users']); ?></h3>
                <small>Registered accounts</small>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-graph-up"></i></div>
            <div>
                <p>Average Balance</p>
                <h3><?php echo admin_money($avg_balance); ?></h3>
                <small>Per user</small>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon orange"><i class="bi bi-exclamation-circle"></i></div>
            <div>
                <p>Zero Balance</p>
                <h3><?php echo number_format($zero_balance); ?></h3>
                <small>Users need funding</small>
            </div>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card-head">
            <h3><i class="bi bi-trophy"></i> Top Wallet Balances</h3>
            <a href="users.php" class="admin-link">All users</a>
        </div>
        <div class="admin-table-wrap">
            <?php if (empty($top_users)): ?>
                <div class="admin-empty"><i class="bi bi-wallet2"></i>No wallet data</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>User</th>
                        <th>Email</th>
                        <th>Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top_users as $i => $u): ?>
                    <tr>
                        <td>#<?php echo $i + 1; ?></td>
                        <td><strong><?php echo htmlspecialchars($u['fullname']); ?></strong></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><?php echo admin_money($u['balance']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
