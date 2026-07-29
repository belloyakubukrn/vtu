<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/wallet-monitor-helper.php';
admin_require_login();

$search = trim($_GET['q'] ?? '');
$type = trim($_GET['type'] ?? '');
$status = trim($_GET['status'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));

$result = admin_fetch_wallet_activity($conn, [
    'search' => $search,
    'type' => $type,
    'status' => $status,
    'page' => $page,
    'per_page' => 25,
]);

$rows = $result['rows'];
$total = $result['total'];
$pages = $result['pages'];
$types = admin_wallet_activity_types($conn);

$filter_params = [
    'q' => $search,
    'type' => $type,
    'status' => $status,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Log — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .admin-filters-bar { display:grid; grid-template-columns:1fr 160px 140px auto; gap:12px; margin-bottom:20px; }
        .admin-filters-bar input, .admin-filters-bar select { padding:12px 14px; border:1px solid var(--admin-border); border-radius:10px; font-size:14px; width:100%; background:var(--admin-bg); font-family:inherit; }
        .admin-pagination { display:flex; gap:8px; margin-top:20px; flex-wrap:wrap; }
        .admin-pagination a, .admin-pagination span { padding:8px 14px; border-radius:8px; font-size:13px; text-decoration:none; border:1px solid var(--admin-border); color:var(--admin-text); }
        .admin-pagination .current { background:var(--admin-accent); color:#fff; border-color:var(--admin-accent); }
        @media (max-width:768px) { .admin-filters-bar { grid-template-columns:1fr; } }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-clock-history"></i> Activity Log</h1>
        <p><?php echo number_format($total); ?> wallet-related activity records</p>
    </div>

    <form class="admin-filters-bar" method="GET">
        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search ref, user, type, description...">
        <select name="type">
            <option value="">All Types</option>
            <?php foreach ($types as $t): ?>
                <option value="<?php echo htmlspecialchars($t); ?>" <?php echo strcasecmp($type, $t) === 0 ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($t); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="status">
            <option value="">All Status</option>
            <?php foreach (['Success', 'Successful', 'Pending', 'Failed'] as $st): ?>
                <option value="<?php echo $st; ?>" <?php echo strcasecmp($status, $st) === 0 ? 'selected' : ''; ?>><?php echo $st; ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="admin-btn" style="width:auto;padding:12px 20px;"><i class="bi bi-funnel"></i> Filter</button>
    </form>

    <div class="admin-card">
        <div class="admin-table-wrap">
            <?php if (empty($rows)): ?>
                <div class="admin-empty"><i class="bi bi-clock-history"></i>No activity found</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>User</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Before</th>
                        <th>After</th>
                        <th>Status</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $t):
                        $badge = vtu_status_badge($t['status']);
                    ?>
                    <tr>
                        <td><small><?php echo date('M j, Y H:i', strtotime($t['created_at'] ?? 'now')); ?></small></td>
                        <td><small><?php echo htmlspecialchars($t['transaction_id']); ?></small></td>
                        <td><?php echo htmlspecialchars($t['user_name'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($t['type']); ?></td>
                        <td><?php echo admin_money($t['amount']); ?></td>
                        <td><?php echo admin_money($t['balance_before'] ?? 0); ?></td>
                        <td><?php echo admin_money($t['balance_after'] ?? 0); ?></td>
                        <td><span class="admin-badge <?php echo $badge; ?>"><?php echo htmlspecialchars($t['status']); ?></span></td>
                        <td><small><?php echo htmlspecialchars($t['description'] ?? '—'); ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($pages > 1): ?>
    <div class="admin-pagination">
        <?php for ($i = 1; $i <= min($pages, 10); $i++):
            $filter_params['page'] = $i;
            $qs = http_build_query(array_filter($filter_params, function ($v) {
                return $v !== '' && $v !== null;
            }));
        ?>
            <?php if ($i === $page): ?>
                <span class="current"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="wallet-activity-log.php?<?php echo htmlspecialchars($qs); ?>"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
