<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/transactions-helper.php';

admin_require_login();

$stats = admin_get_stats($conn);
$chart = admin_chart_data($conn, 7);
$breakdown = admin_service_breakdown($conn);

$max_vol = 1;
foreach ($chart as $c) {
    if ($c['volume'] > $max_vol) $max_vol = $c['volume'];
}

$break_total = 0;
foreach ($breakdown as $b) {
    $break_total += (float) $b['vol'];
}
if ($break_total <= 0) $break_total = 1;

$recent_users = [];
$uq = mysqli_query($conn, "SELECT id, fullname, email, phone, balance, created_at FROM users ORDER BY id DESC LIMIT 8");
if ($uq) {
    while ($r = mysqli_fetch_assoc($uq)) $recent_users[] = $r;
}

$recent_trx = [];
$tq = mysqli_query($conn,
    "SELECT t.*, u.fullname AS user_name
     FROM transactions t
     LEFT JOIN users u ON u.id = t.user_id
     ORDER BY t.id DESC LIMIT 10"
);
if ($tq) {
    while ($r = mysqli_fetch_assoc($tq)) $recent_trx[] = $r;
}

$api_count = 0;
$aq = mysqli_query($conn, "SELECT COUNT(*) AS c FROM api_settings WHERE status='Active'");
if ($aq) $api_count = (int) mysqli_fetch_assoc($aq)['c'];

$plans_count = 0;
$pq = mysqli_query($conn, "SELECT COUNT(*) AS c FROM data_plans");
if ($pq) $plans_count = (int) mysqli_fetch_assoc($pq)['c'];

$success_rate = $stats['transactions'] > 0
    ? round(($stats['success_trx'] / $stats['transactions']) * 100, 1)
    : 0;

function admin_money($n) {
    return '₦' . number_format((float) $n, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overview — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-grid-1x2"></i> Overview</h1>
        <p>Welcome back, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?> — here's what's happening today.</p>
    </div>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-people"></i></div>
            <div>
                <p>Total Users</p>
                <h3><?php echo number_format($stats['users']); ?></h3>
                <small>Registered accounts</small>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-person-check"></i></div>
            <div>
                <p>Active Users</p>
                <h3><?php echo number_format($stats['active_users']); ?></h3>
                <small>Transacted this month · <a href="active-users.php" class="admin-link">View ranking</a></small>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-currency-exchange"></i></div>
            <div>
                <p>Total Volume</p>
                <h3><?php echo admin_money($stats['total_volume']); ?></h3>
                <small class="up">Today: <?php echo admin_money($stats['today_volume']); ?></small>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon orange"><i class="bi bi-receipt"></i></div>
            <div>
                <p>Transactions</p>
                <h3><?php echo number_format($stats['transactions']); ?></h3>
                <small><?php echo number_format($stats['today_trx']); ?> today</small>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon purple"><i class="bi bi-wallet2"></i></div>
            <div>
                <p>User Wallets</p>
                <h3><?php echo admin_money($stats['total_balance']); ?></h3>
                <small>Combined balance</small>
            </div>
        </div>
    </div>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-check-circle"></i></div>
            <div>
                <p>Successful</p>
                <h3><?php echo number_format($stats['success_trx']); ?></h3>
                <small class="up"><?php echo $success_rate; ?>% success rate</small>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon orange"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <p>Pending</p>
                <h3><?php echo number_format($stats['pending_trx']); ?></h3>
                <small>Awaiting completion</small>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon red"><i class="bi bi-x-circle"></i></div>
            <div>
                <p>Failed</p>
                <h3><?php echo number_format($stats['failed_trx']); ?></h3>
                <small>Needs review</small>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon dark"><i class="bi bi-plug"></i></div>
            <div>
                <p>Active APIs</p>
                <h3><?php echo $api_count; ?></h3>
                <small><?php echo $plans_count; ?> data plans</small>
            </div>
        </div>
    </div>

    <div class="admin-grid-2">
        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-bar-chart"></i> Revenue (7 Days)</h3>
            </div>
            <div class="admin-card-body">
                <div class="admin-chart">
                    <?php foreach ($chart as $c):
                        $pct = $max_vol > 0 ? max(4, ($c['volume'] / $max_vol) * 100) : 4;
                    ?>
                    <div class="admin-chart-bar">
                        <div class="bar" style="height:<?php echo round($pct); ?>%;" title="<?php echo admin_money($c['volume']); ?>"></div>
                        <span><?php echo htmlspecialchars($c['label']); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-pie-chart"></i> Service Breakdown</h3>
            </div>
            <div class="admin-card-body">
                <?php if (empty($breakdown)): ?>
                    <div class="admin-empty"><i class="bi bi-inbox"></i>No transaction data yet</div>
                <?php else: ?>
                    <?php foreach ($breakdown as $b):
                        $pct = round(((float) $b['vol'] / $break_total) * 100);
                    ?>
                    <div class="breakdown-item">
                        <div class="breakdown-meta">
                            <span><?php echo htmlspecialchars($b['type'] ?: 'Other'); ?></span>
                            <span><?php echo admin_money($b['vol']); ?> (<?php echo $pct; ?>%)</span>
                        </div>
                        <div class="breakdown-bar">
                            <div class="breakdown-fill" style="width:<?php echo $pct; ?>%;"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="admin-grid-3">
        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-lightning"></i> Quick Actions</h3>
            </div>
            <div class="admin-card-body">
                <div class="admin-quick-actions">
                    <a href="users.php" class="admin-quick-btn"><i class="bi bi-people"></i> All Users</a>
                    <a href="user-pin-management.php" class="admin-quick-btn"><i class="bi bi-shield-lock"></i> PIN Management</a>
                    <a href="transactions.php" class="admin-quick-btn"><i class="bi bi-receipt"></i> Transactions</a>
                    <a href="wallet-funding.php" class="admin-quick-btn"><i class="bi bi-wallet2"></i> Wallets</a>
                    <a href="referrals-management.php" class="admin-quick-btn"><i class="bi bi-share"></i> Referrals</a>
                    <a href="data-plans.php" class="admin-quick-btn"><i class="bi bi-wifi"></i> Data Plans</a>
                </div>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-activity"></i> System Status</h3>
            </div>
            <div class="admin-card-body">
                <div class="system-status-item">
                    <span><span class="status-dot online"></span>Database</span>
                    <span class="admin-badge success">Online</span>
                </div>
                <div class="system-status-item">
                    <span><span class="status-dot <?php echo $api_count > 0 ? 'online' : 'offline'; ?>"></span>API Providers</span>
                    <span class="admin-badge <?php echo $api_count > 0 ? 'success' : 'pending'; ?>">
                        <?php echo $api_count > 0 ? "$api_count Active" : 'None'; ?>
                    </span>
                </div>
                <div class="system-status-item">
                    <span><span class="status-dot online"></span>Data Plans</span>
                    <span class="admin-badge active"><?php echo $plans_count; ?> plans</span>
                </div>
                <div class="system-status-item">
                    <span><span class="status-dot online"></span>Admin Panel</span>
                    <span class="admin-badge success">Running</span>
                </div>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-calendar3"></i> Today Summary</h3>
            </div>
            <div class="admin-card-body">
                <div class="system-status-item">
                    <span>Transactions</span>
                    <strong><?php echo number_format($stats['today_trx']); ?></strong>
                </div>
                <div class="system-status-item">
                    <span>Revenue</span>
                    <strong><?php echo admin_money($stats['today_volume']); ?></strong>
                </div>
                <div class="system-status-item">
                    <span>Total Users</span>
                    <strong><?php echo number_format($stats['users']); ?></strong>
                </div>
                <div class="system-status-item">
                    <span>Success Rate</span>
                    <strong><?php echo $success_rate; ?>%</strong>
                </div>
            </div>
        </div>
    </div>

    <div class="admin-grid-2">
        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-people"></i> Recent Users</h3>
                <a href="users.php" class="admin-link">View all</a>
            </div>
            <div class="admin-table-wrap">
                <?php if (empty($recent_users)): ?>
                    <div class="admin-empty"><i class="bi bi-person"></i>No users yet</div>
                <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Balance</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_users as $u): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($u['fullname']); ?></strong></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><?php echo admin_money($u['balance']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($u['created_at'] ?? 'now')); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-receipt"></i> Recent Transactions</h3>
                <a href="transactions.php" class="admin-link">View all</a>
            </div>
            <div class="admin-table-wrap">
                <?php if (empty($recent_trx)): ?>
                    <div class="admin-empty"><i class="bi bi-receipt"></i>No transactions yet</div>
                <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_trx as $t):
                            $badge = vtu_status_badge($t['status']);
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($t['user_name'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($t['type']); ?></td>
                            <td><?php echo admin_money($t['amount']); ?></td>
                            <td><span class="admin-badge <?php echo $badge; ?>"><?php echo htmlspecialchars($t['status']); ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
