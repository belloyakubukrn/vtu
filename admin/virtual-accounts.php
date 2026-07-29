<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/funding-helper.php';
admin_require_login();

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));

$result = admin_fetch_virtual_accounts($conn, [
    'search' => $search,
    'filter' => $filter,
    'page' => $page,
    'per_page' => 25,
]);

$rows = $result['rows'];
$total = $result['total'];
$pages = $result['pages'];
$stats = admin_virtual_account_stats($conn);

$filter_params = ['q' => $search, 'filter' => $filter];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Virtual Accounts — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .admin-filters-bar { display:grid; grid-template-columns:1fr 180px auto; gap:12px; margin-bottom:20px; }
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
        <h1><i class="bi bi-credit-card-2-front"></i> Virtual Accounts</h1>
        <p>Monitor user virtual accounts for wallet funding</p>
    </div>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-check-circle"></i></div>
            <div><p>With Virtual Account</p><h3><?php echo number_format($stats['with_va']); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon orange"><i class="bi bi-hourglass"></i></div>
            <div><p>Without Account</p><h3><?php echo number_format($stats['without_va']); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-arrow-down-circle"></i></div>
            <div><p>Deposits</p><h3><?php echo number_format($stats['deposit_count']); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon purple"><i class="bi bi-cash-stack"></i></div>
            <div><p>Deposit Volume</p><h3><?php echo admin_money($stats['deposit_volume']); ?></h3></div>
        </div>
    </div>

    <form class="admin-filters-bar" method="GET">
        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search user, account number, bank...">
        <select name="filter">
            <option value="">All Users</option>
            <option value="with_va" <?php echo $filter === 'with_va' ? 'selected' : ''; ?>>With Virtual Account</option>
            <option value="without_va" <?php echo $filter === 'without_va' ? 'selected' : ''; ?>>Without Virtual Account</option>
        </select>
        <button type="submit" class="admin-btn" style="width:auto;padding:12px 20px;"><i class="bi bi-search"></i> Search</button>
    </form>

    <div class="admin-card">
        <div class="admin-table-wrap">
            <?php if (empty($rows)): ?>
                <div class="admin-empty"><i class="bi bi-credit-card-2-front"></i>No users found</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Bank</th>
                        <th>Account Number</th>
                        <th>Account Name</th>
                        <th>Wallet</th>
                        <th>Deposits</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r):
                        $has_va = !empty($r['account_number']);
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($r['fullname']); ?></strong><br>
                            <small style="color:var(--admin-muted)"><?php echo htmlspecialchars($r['email']); ?></small>
                        </td>
                        <td><?php echo $has_va ? htmlspecialchars($r['bank_name']) : '—'; ?></td>
                        <td><?php echo $has_va ? htmlspecialchars($r['account_number']) : '—'; ?></td>
                        <td><?php echo $has_va ? htmlspecialchars($r['account_name']) : '—'; ?></td>
                        <td><?php echo admin_money($r['balance']); ?></td>
                        <td>
                            <?php if ((int) $r['deposit_count'] > 0): ?>
                                <span class="admin-badge success"><?php echo (int) $r['deposit_count']; ?></span>
                                <small><?php echo admin_money($r['deposit_total']); ?></small>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="admin-badge <?php echo $has_va ? 'success' : 'pending'; ?>">
                                <?php echo $has_va ? 'Active' : 'Not Generated'; ?>
                            </span>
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
        <?php for ($i = 1; $i <= min($pages, 10); $i++):
            $filter_params['page'] = $i;
            $qs = http_build_query(array_filter($filter_params));
        ?>
            <?php if ($i === $page): ?>
                <span class="current"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="virtual-accounts.php?<?php echo htmlspecialchars($qs); ?>"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
