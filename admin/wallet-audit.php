<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/wallet-monitor-helper.php';
admin_require_login();

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');

$summary = admin_wallet_audit_summary($conn);
$users = admin_wallet_audit_users($conn, $search, 100);

if ($filter === 'mismatch') {
    $users = array_values(array_filter($users, function ($u) {
        return empty($u['match']);
    }));
}

$mismatch_count = 0;
foreach ($users as $u) {
    if (empty($u['match'])) $mismatch_count++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wallet Audit — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .audit-diff-ok { color: var(--admin-green); font-weight: 600; }
        .audit-diff-bad { color: #ef4444; font-weight: 600; }
        .admin-filters-bar { display:grid; grid-template-columns:1fr 160px auto; gap:12px; margin-bottom:20px; }
        .admin-filters-bar input, .admin-filters-bar select { padding:12px 14px; border:1px solid var(--admin-border); border-radius:10px; font-size:14px; width:100%; background:var(--admin-bg); font-family:inherit; }
        @media (max-width:768px) { .admin-filters-bar { grid-template-columns:1fr; } }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-journal-check"></i> Wallet Audit</h1>
        <p>Review platform wallet totals and user balance reconciliation</p>
    </div>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon purple"><i class="bi bi-wallet2"></i></div>
            <div><p>Total Platform Balance</p><h3><?php echo admin_money($summary['total_balance']); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-cash-stack"></i></div>
            <div><p>Fund Wallet Volume</p><h3><?php echo admin_money($summary['fund_volume']); ?></h3><small><?php echo number_format($summary['fund_count']); ?> records</small></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-person-gear"></i></div>
            <div><p>Admin Adjustments</p><h3><?php echo admin_money($summary['admin_volume']); ?></h3><small><?php echo number_format($summary['admin_adjustments']); ?> records</small></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon <?php echo $mismatch_count > 0 ? 'orange' : 'green'; ?>"><i class="bi bi-<?php echo $mismatch_count > 0 ? 'exclamation-triangle' : 'check-circle'; ?>"></i></div>
            <div><p>Balance Mismatches</p><h3><?php echo number_format($mismatch_count); ?></h3><small>In current list</small></div>
        </div>
    </div>

    <form class="admin-filters-bar" method="GET">
        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search user name, email, phone...">
        <select name="filter">
            <option value="">All Users</option>
            <option value="mismatch" <?php echo $filter === 'mismatch' ? 'selected' : ''; ?>>Mismatches Only</option>
        </select>
        <button type="submit" class="admin-btn" style="width:auto;padding:12px 20px;"><i class="bi bi-search"></i> Search</button>
    </form>

    <div class="admin-card">
        <div class="admin-card-head">
            <h3><i class="bi bi-list-check"></i> User Wallet Reconciliation</h3>
            <a href="wallet-integrity.php" class="admin-link">Run Integrity Checker →</a>
        </div>
        <div class="admin-table-wrap">
            <?php if (empty($users)): ?>
                <div class="admin-empty"><i class="bi bi-journal-check"></i>No users found</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Current Balance</th>
                        <th>Last Ledger Balance</th>
                        <th>Difference</th>
                        <th>Transactions</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($u['fullname']); ?></strong></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><?php echo admin_money($u['balance']); ?></td>
                        <td><?php echo $u['last_ledger_balance'] !== null ? admin_money($u['last_ledger_balance']) : '—'; ?></td>
                        <td>
                            <?php if ($u['difference'] === null): ?>
                                —
                            <?php elseif ($u['match']): ?>
                                <span class="audit-diff-ok">₦0.00</span>
                            <?php else: ?>
                                <span class="audit-diff-bad"><?php echo ($u['difference'] >= 0 ? '+' : '') . admin_money($u['difference']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo (int) $u['tx_count']; ?></td>
                        <td>
                            <span class="admin-badge <?php echo $u['match'] ? 'success' : 'failed'; ?>">
                                <?php echo $u['match'] ? 'Matched' : 'Mismatch'; ?>
                            </span>
                        </td>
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
