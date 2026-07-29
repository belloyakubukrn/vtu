<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/user-admin-helper.php';

admin_require_login();

$message = '';
$message_type = '';
$filter = $_GET['filter'] ?? 'active';
$allowed_filters = ['active', 'all', 'suspended'];
if (!in_array($filter, $allowed_filters, true)) {
    $filter = 'active';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    $uid = (int) ($_POST['user_id'] ?? 0);
    $new_status = $_POST['new_status'] ?? 'active';
    $result = admin_set_user_status($conn, $uid, $new_status);
    $message = $result['message'];
    $message_type = $result['ok'] ? 'success' : 'error';
}

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$list = admin_fetch_users($conn, [
    'filter' => $filter,
    'search' => $search,
    'page' => $page,
    'per_page' => 15,
    'alltime_ranking' => true,
]);
$users = $list['users'];
$total = $list['total'];
$pages = $list['pages'];
$is_ranked = !empty($list['ranked']);
$ranking_type = $list['ranking_type'] ?? ($filter === 'active' ? 'month' : '');
$rank_start = ($page - 1) * 15;

$summary = admin_user_stats_summary($conn);
$month_label = admin_month_label();

$trx_col_label = 'Trx This Month';
$vol_col_label = 'Volume';
if ($ranking_type === 'alltime') {
    $trx_col_label = 'Trx All Time';
    $vol_col_label = 'All Time Volume';
} elseif ($filter === 'suspended') {
    $trx_col_label = 'Total Trx';
    $vol_col_label = 'Balance Info';
}

$filter_labels = [
    'active' => 'This Month Ranking',
    'all' => 'All Time Active Users Top',
    'suspended' => 'Suspended',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Active Users — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .admin-toolbar { display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap; align-items:center; }
        .admin-search { flex:1; min-width:200px; position:relative; }
        .admin-search input { width:100%; padding:12px 14px 12px 40px; border:1px solid var(--admin-border); border-radius:10px; font-size:14px; background:var(--admin-bg); color:var(--admin-text); }
        .admin-search i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--admin-muted); }
        .admin-filter-tabs { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px; }
        .admin-filter-tabs a { padding:8px 14px; border-radius:999px; font-size:13px; text-decoration:none; border:1px solid var(--admin-border); color:var(--admin-text); background:var(--admin-surface); }
        .admin-filter-tabs a:hover { border-color:var(--admin-accent); }
        .admin-filter-tabs a.active { background:var(--admin-accent); color:#fff; border-color:var(--admin-accent); }
        .admin-pagination { display:flex; gap:8px; margin-top:20px; flex-wrap:wrap; }
        .admin-pagination a, .admin-pagination span { padding:8px 14px; border-radius:8px; font-size:13px; text-decoration:none; border:1px solid var(--admin-border); color:var(--admin-text); }
        .admin-pagination a:hover { border-color:var(--admin-accent); }
        .admin-pagination .current { background:var(--admin-accent); color:#fff; border-color:var(--admin-accent); }
        .admin-status-actions { display:flex; gap:6px; flex-wrap:wrap; }
        .admin-btn-xs { padding:6px 10px; border:none; border-radius:8px; font-size:11px; font-weight:600; cursor:pointer; font-family:inherit; }
        .admin-btn-xs.warn { background:rgba(239,68,68,0.12); color:#dc2626; }
        .admin-btn-xs.ok { background:rgba(3,140,54,0.12); color:#038C36; }
        .admin-rank { display:inline-flex; align-items:center; justify-content:center; min-width:34px; height:34px; border-radius:10px; font-weight:700; font-size:13px; background:rgba(0,50,145,0.08); color:var(--admin-accent); }
        .admin-rank.gold { background:linear-gradient(135deg,#f59e0b,#fbbf24); color:#fff; }
        .admin-rank.silver { background:linear-gradient(135deg,#94a3b8,#cbd5e1); color:#fff; }
        .admin-rank.bronze { background:linear-gradient(135deg,#b45309,#d97706); color:#fff; }
        .month-trx-count { font-size:18px; font-weight:700; color:var(--admin-accent); line-height:1.2; }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-person-check"></i> Active Users</h1>
        <p>Users ranked by most transactions in <?php echo htmlspecialchars($month_label); ?> — highest at the top</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-person-check"></i></div>
            <div>
                <p>Active This Month</p>
                <h3><?php echo number_format($summary['active']); ?></h3>
                <small>Users with transactions</small>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-receipt"></i></div>
            <div>
                <p>Transactions</p>
                <h3><?php echo number_format($summary['month_trx']); ?></h3>
                <small>In <?php echo htmlspecialchars($month_label); ?></small>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon purple"><i class="bi bi-currency-exchange"></i></div>
            <div>
                <p>Volume</p>
                <h3><?php echo admin_money($summary['month_volume']); ?></h3>
                <small>Successful this month</small>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon orange"><i class="bi bi-slash-circle"></i></div>
            <div>
                <p>Suspended</p>
                <h3><?php echo number_format($summary['suspended']); ?></h3>
                <small>Blocked accounts</small>
            </div>
        </div>
    </div>

    <div class="admin-filter-tabs">
        <?php foreach ($filter_labels as $key => $label): ?>
            <?php $qs = http_build_query(array_filter(['filter' => $key, 'q' => $search])); ?>
            <a href="?<?php echo $qs; ?>" class="<?php echo $filter === $key ? 'active' : ''; ?>">
                <?php echo htmlspecialchars($label); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <form class="admin-toolbar" method="GET">
        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
        <div class="admin-search">
            <i class="bi bi-search"></i>
            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search name, email or phone...">
        </div>
        <button type="submit" class="admin-btn" style="width:auto;padding:12px 24px;"><i class="bi bi-search"></i> Search</button>
    </form>

    <div class="admin-card">
        <div class="admin-card-head">
            <h3><i class="bi bi-trophy"></i> <?php echo htmlspecialchars($filter_labels[$filter]); ?></h3>
            <span><?php echo number_format($total); ?> results</span>
        </div>
        <div class="admin-table-wrap">
            <?php if (empty($users)): ?>
                <div class="admin-empty"><i class="bi bi-person-x"></i>
                    <?php if ($filter === 'all'): ?>
                        No users with transactions yet
                    <?php elseif ($filter === 'suspended'): ?>
                        No suspended users found
                    <?php else: ?>
                        No users with transactions this month yet
                    <?php endif; ?>
                </div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <?php if ($is_ranked): ?><th>Rank</th><?php endif; ?>
                        <th>User</th>
                        <th>Phone</th>
                        <th><?php echo htmlspecialchars($trx_col_label); ?></th>
                        <th><?php echo $filter === 'suspended' ? 'Joined' : htmlspecialchars($vol_col_label); ?></th>
                        <th>Balance</th>
                        <th>Last Trx</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $i => $u): ?>
                    <?php
                        $rank = $is_ranked ? ($rank_start + $i + 1) : 0;
                        $is_suspended = strtolower($u['account_status'] ?? '') === 'suspended';
                        if ($ranking_type === 'alltime') {
                            $trx_count = (int) ($u['alltime_trx_count'] ?? 0);
                            $success_count = (int) ($u['alltime_success_count'] ?? 0);
                            $volume = (float) ($u['alltime_volume'] ?? 0);
                            $last_trx = $u['alltime_last_trx_at'] ?? '';
                        } elseif ($ranking_type === 'month') {
                            $trx_count = (int) ($u['month_trx_count'] ?? 0);
                            $success_count = (int) ($u['month_success_count'] ?? 0);
                            $volume = (float) ($u['month_volume'] ?? 0);
                            $last_trx = $u['month_last_trx_at'] ?? '';
                        } else {
                            $trx_count = (int) ($u['trx_count'] ?? 0);
                            $success_count = 0;
                            $volume = 0;
                            $last_trx = '';
                        }
                    ?>
                    <tr>
                        <?php if ($is_ranked): ?>
                        <td>
                            <span class="admin-rank <?php echo admin_rank_badge_class($rank); ?>">#<?php echo $rank; ?></span>
                        </td>
                        <?php endif; ?>
                        <td>
                            <strong><?php echo htmlspecialchars($u['fullname']); ?></strong><br>
                            <small style="color:var(--admin-muted);"><?php echo htmlspecialchars($u['email']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($u['phone'] ?? '—'); ?></td>
                        <td>
                            <div class="month-trx-count"><?php echo number_format($trx_count); ?></div>
                            <?php if ($success_count > 0): ?>
                            <small style="color:var(--admin-muted);"><?php echo number_format($success_count); ?> successful</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($filter === 'suspended'): ?>
                                <?php echo date('M j, Y', strtotime($u['created_at'] ?? 'now')); ?>
                            <?php else: ?>
                                <?php echo admin_money($volume); ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo admin_money($u['balance']); ?></td>
                        <td>
                            <?php if ($last_trx !== ''): ?>
                                <?php echo date('M j, H:i', strtotime($last_trx)); ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?php echo admin_user_status_badge($u['account_status'] ?? 'active'); ?></td>
                        <td>
                            <form method="POST" class="admin-status-actions">
                                <input type="hidden" name="user_id" value="<?php echo (int) $u['id']; ?>">
                                <?php if ($is_suspended): ?>
                                <input type="hidden" name="new_status" value="active">
                                <button type="submit" name="toggle_status" value="1" class="admin-btn-xs ok">
                                    <i class="bi bi-check-circle"></i> Activate
                                </button>
                                <?php else: ?>
                                <input type="hidden" name="new_status" value="suspended">
                                <button type="submit" name="toggle_status" value="1" class="admin-btn-xs warn" onclick="return confirm('Suspend this user? They will not be able to login.');">
                                    <i class="bi bi-slash-circle"></i> Suspend
                                </button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($pages > 1): ?>
    <div class="admin-pagination">
        <?php for ($i = 1; $i <= $pages; $i++):
            $qs = http_build_query(array_filter(['filter' => $filter, 'q' => $search, 'page' => $i]));
        ?>
            <?php if ($i === $page): ?>
                <span class="current"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="?<?php echo $qs; ?>"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
