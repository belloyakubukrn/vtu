<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/user-admin-helper.php';

admin_require_login();

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));

$list = admin_fetch_users($conn, [
    'filter' => 'all',
    'search' => $search,
    'page' => $page,
    'per_page' => 15,
]);
$users = $list['users'];
$total = $list['total'];
$pages = $list['pages'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .admin-toolbar { display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap; }
        .admin-search { flex:1; min-width:200px; position:relative; }
        .admin-search input { width:100%; padding:12px 14px 12px 40px; border:1px solid var(--admin-border); border-radius:10px; font-size:14px; background:var(--admin-bg); color:var(--admin-text); }
        .admin-search i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--admin-muted); }
        .admin-pagination { display:flex; gap:8px; margin-top:20px; flex-wrap:wrap; }
        .admin-pagination a, .admin-pagination span { padding:8px 14px; border-radius:8px; font-size:13px; text-decoration:none; border:1px solid var(--admin-border); color:var(--admin-text); }
        .admin-pagination a:hover { border-color:var(--admin-accent); }
        .admin-pagination .current { background:var(--admin-accent); color:#fff; border-color:var(--admin-accent); }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-people"></i> All Users</h1>
        <p><?php echo number_format($total); ?> registered users · <a href="active-users.php" class="admin-link">View active users</a></p>
    </div>

    <form class="admin-toolbar" method="GET">
        <div class="admin-search">
            <i class="bi bi-search"></i>
            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search name, email or phone...">
        </div>
        <button type="submit" class="admin-btn" style="width:auto;padding:12px 24px;"><i class="bi bi-search"></i> Search</button>
    </form>

    <div class="admin-card">
        <div class="admin-table-wrap">
            <?php if (empty($users)): ?>
                <div class="admin-empty"><i class="bi bi-people"></i>No users found</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td>#<?php echo (int) $u['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($u['fullname']); ?></strong></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><?php echo htmlspecialchars($u['phone'] ?? '—'); ?></td>
                        <td><?php echo admin_money($u['balance']); ?></td>
                        <td><?php echo admin_user_status_badge($u['account_status'] ?? 'active'); ?></td>
                        <td><?php echo admin_format_last_seen($u['last_login_at'] ?? ''); ?></td>
                        <td><?php echo date('M j, Y', strtotime($u['created_at'] ?? 'now')); ?></td>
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
            $qs = http_build_query(array_filter(['q' => $search, 'page' => $i]));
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
