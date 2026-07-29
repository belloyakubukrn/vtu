<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/wallet-monitor-helper.php';
admin_require_login();

$result = admin_wallet_integrity_checks($conn);
$checks = $result['checks'];
$view = trim($_GET['check'] ?? '');
$details = $view !== '' ? admin_wallet_integrity_details($conn, $view) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Integrity Checker — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .integrity-grid { display:grid; gap:14px; padding:22px; }
        .integrity-item { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; padding:16px 18px; border:1px solid var(--admin-border); border-radius:12px; background:var(--admin-bg); flex-wrap:wrap; }
        .integrity-item.pass { border-left:4px solid var(--admin-green); }
        .integrity-item.fail { border-left:4px solid #ef4444; }
        .integrity-item.warn { border-left:4px solid #f59e0b; }
        .integrity-item h4 { font-size:15px; margin-bottom:6px; }
        .integrity-item p { font-size:13px; color:var(--admin-muted); margin:0; }
        .integrity-meta { text-align:right; min-width:100px; }
        .integrity-meta strong { display:block; font-size:22px; }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-shield-check"></i> Integrity Checker</h1>
        <p>Automated wallet health checks across users and transactions</p>
    </div>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon <?php echo $result['healthy'] ? 'green' : 'orange'; ?>">
                <i class="bi bi-<?php echo $result['healthy'] ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
            </div>
            <div><p>System Health</p><h3><?php echo $result['healthy'] ? 'Healthy' : 'Issues Found'; ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-check2"></i></div>
            <div><p>Passed</p><h3><?php echo $result['pass']; ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon orange"><i class="bi bi-exclamation-circle"></i></div>
            <div><p>Warnings</p><h3><?php echo $result['warn']; ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon" style="background:rgba(239,68,68,0.12);color:#ef4444;"><i class="bi bi-x-circle"></i></div>
            <div><p>Failed</p><h3><?php echo $result['fail']; ?></h3></div>
        </div>
    </div>

    <div class="admin-card" style="margin-bottom:20px;">
        <div class="admin-card-head">
            <h3><i class="bi bi-clipboard-check"></i> Integrity Checks</h3>
            <a href="wallet-integrity.php" class="admin-link"><i class="bi bi-arrow-clockwise"></i> Re-run</a>
        </div>
        <div class="integrity-grid">
            <?php foreach ($checks as $c): ?>
            <div class="integrity-item <?php echo htmlspecialchars($c['status']); ?>">
                <div>
                    <h4><?php echo htmlspecialchars($c['title']); ?></h4>
                    <p><?php echo htmlspecialchars($c['description']); ?></p>
                </div>
                <div class="integrity-meta">
                    <strong><?php echo number_format($c['count']); ?></strong>
                    <span class="admin-badge <?php echo $c['status'] === 'pass' ? 'success' : ($c['status'] === 'fail' ? 'failed' : 'pending'); ?>">
                        <?php echo ucfirst($c['status']); ?>
                    </span>
                    <?php if ($c['count'] > 0): ?>
                        <div style="margin-top:8px;">
                            <a href="?check=<?php echo urlencode($c['id']); ?>" class="admin-link">View details</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($view !== ''): ?>
    <div class="admin-card">
        <div class="admin-card-head">
            <h3><i class="bi bi-search"></i> Check Details</h3>
            <a href="wallet-integrity.php" class="admin-link">← Back to all checks</a>
        </div>
        <div class="admin-table-wrap">
            <?php if (empty($details)): ?>
                <div class="admin-empty"><i class="bi bi-check-circle"></i>No issues in this check</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <?php foreach (array_keys($details[0]) as $col): ?>
                            <th><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $col))); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details as $row): ?>
                    <tr>
                        <?php foreach ($row as $key => $val): ?>
                            <td>
                                <?php
                                if (in_array($key, ['balance', 'balance_after', 'amount', 'difference'], true) && is_numeric($val)) {
                                    echo admin_money($val);
                                } else {
                                    echo htmlspecialchars((string) $val);
                                }
                                ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
