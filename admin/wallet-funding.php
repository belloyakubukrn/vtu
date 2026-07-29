<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/funding-helper.php';
admin_require_login();

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_balance'])) {
    $result = admin_wallet_funding_adjust(
        $conn,
        (int) ($_POST['user_id'] ?? 0),
        (float) ($_POST['amount'] ?? 0),
        $_POST['action'] ?? 'credit',
        trim($_POST['note'] ?? '')
    );
    $message = $result['message'];
    $message_type = $result['ok'] ? 'success' : 'error';
}

$stats = admin_get_stats($conn);
$search = trim($_GET['q'] ?? '');
$recent = admin_recent_wallet_funding($conn, 12);

$where = '1=1';
if ($search !== '') {
    $s = mysqli_real_escape_string($conn, $search);
    $where = "(fullname LIKE '%$s%' OR email LIKE '%$s%' OR phone LIKE '%$s%')";
}

$users = [];
$q = mysqli_query($conn,
    "SELECT id, fullname, email, phone, balance FROM users WHERE $where ORDER BY balance DESC LIMIT 25"
);
if ($q) {
    while ($r = mysqli_fetch_assoc($q)) {
        $users[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wallet Funding — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .wallet-fund-form { display:grid; grid-template-columns:2fr 1fr 130px 1fr auto; gap:12px; align-items:end; }
        .wallet-fund-form input, .wallet-fund-form select { padding:12px 14px; border:1px solid var(--admin-border); border-radius:10px; font-size:14px; width:100%; font-family:inherit; background:var(--admin-bg); }
        @media (max-width:768px) { .wallet-fund-form { grid-template-columns:1fr; } }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-cash-coin"></i> Wallet Funding</h1>
        <p>Manually credit or debit user wallets — platform total: <?php echo admin_money($stats['total_balance']); ?></p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon purple"><i class="bi bi-wallet2"></i></div>
            <div><p>Total Balance</p><h3><?php echo admin_money($stats['total_balance']); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-people"></i></div>
            <div><p>Users</p><h3><?php echo number_format($stats['users']); ?></h3></div>
        </div>
    </div>

    <div class="admin-card" style="margin-bottom:24px;">
        <div class="admin-card-head"><h3><i class="bi bi-plus-slash-minus"></i> Credit / Debit Wallet</h3></div>
        <div class="admin-card-body">
            <form method="POST" class="wallet-fund-form">
                <select name="user_id" required>
                    <option value="">Select user...</option>
                    <?php
                    $all = mysqli_query($conn, "SELECT id, fullname, email, balance FROM users ORDER BY fullname");
                    while ($all && ($u = mysqli_fetch_assoc($all))):
                    ?>
                    <option value="<?php echo (int) $u['id']; ?>">
                        <?php echo htmlspecialchars($u['fullname']); ?> — <?php echo admin_money($u['balance']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
                <input type="number" name="amount" min="1" step="0.01" placeholder="Amount (₦)" required>
                <select name="action">
                    <option value="credit">Credit</option>
                    <option value="debit">Debit</option>
                </select>
                <input type="text" name="note" placeholder="Note (optional)">
                <button type="submit" name="adjust_balance" value="1" class="admin-btn" style="width:auto;padding:12px 20px;">
                    <i class="bi bi-check-circle"></i> Apply
                </button>
            </form>
        </div>
    </div>

    <div class="admin-grid-2">
        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-trophy"></i> User Balances</h3>
                <form method="GET" style="display:flex;gap:8px;">
                    <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search..." style="padding:8px 12px;border:1px solid var(--admin-border);border-radius:8px;font-size:13px;">
                    <button type="submit" class="admin-btn" style="width:auto;padding:8px 16px;">Search</button>
                </form>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>User</th><th>Email</th><th>Balance</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($u['fullname']); ?></strong></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><?php echo admin_money($u['balance']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-clock-history"></i> Recent Adjustments</h3>
                <a href="fund-wallet-logs.php" class="admin-link">All logs →</a>
            </div>
            <div class="admin-table-wrap">
                <?php if (empty($recent)): ?>
                    <div class="admin-empty"><i class="bi bi-clock-history"></i>No adjustments yet</div>
                <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr><th>User</th><th>Type</th><th>Amount</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $t): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($t['user_name'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($t['type']); ?></td>
                            <td><?php echo admin_money($t['amount']); ?></td>
                            <td><small><?php echo date('M j, H:i', strtotime($t['created_at'] ?? 'now')); ?></small></td>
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
