<?php
require_once __DIR__ . '/../../includes/transactions-helper.php';

function admin_money($n) {
    return '₦' . number_format((float) $n, 2);
}

function admin_column_exists($conn, $table, $column) {
    $table = mysqli_real_escape_string($conn, $table);
    $column = mysqli_real_escape_string($conn, $column);
    $q = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $q && mysqli_num_rows($q) > 0;
}

function admin_ensure_broadcasts_table($conn) {
    mysqli_query($conn,
        "CREATE TABLE IF NOT EXISTS broadcasts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            message TEXT NOT NULL,
            audience VARCHAR(50) NOT NULL DEFAULT 'all',
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function admin_ensure_admin_roles($conn) {
    $q = mysqli_query($conn, "SHOW TABLES LIKE 'admins'");
    if (!$q || mysqli_num_rows($q) === 0) return;
    if (!admin_column_exists($conn, 'admins', 'role')) {
        mysqli_query($conn, "ALTER TABLE admins ADD role VARCHAR(50) NOT NULL DEFAULT 'admin' AFTER password");
        mysqli_query($conn, "UPDATE admins SET role='super_admin' WHERE id=1 LIMIT 1");
    }
}

function admin_role_label($role) {
    $map = [
        'super_admin' => 'Super Admin',
        'admin' => 'Admin',
        'support' => 'Support',
        'viewer' => 'Viewer',
    ];
    return $map[strtolower($role)] ?? ucfirst(str_replace('_', ' ', $role));
}

function admin_role_badge_class($role) {
    $map = [
        'super_admin' => 'active',
        'admin' => 'success',
        'support' => 'pending',
        'viewer' => 'failed',
    ];
    return $map[strtolower($role)] ?? 'active';
}

function admin_ensure_service_settings($conn) {
    mysqli_query($conn,
        "CREATE TABLE IF NOT EXISTS service_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) NOT NULL UNIQUE,
            setting_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function admin_get_setting($conn, $key, $default = '') {
    admin_ensure_service_settings($conn);
    $k = mysqli_real_escape_string($conn, $key);
    $q = mysqli_query($conn, "SELECT setting_value FROM service_settings WHERE setting_key='$k' LIMIT 1");
    if ($q && mysqli_num_rows($q) > 0) {
        $val = mysqli_fetch_assoc($q)['setting_value'];
        return $val !== null && $val !== '' ? $val : $default;
    }
    return $default;
}

function admin_set_setting($conn, $key, $value) {
    admin_ensure_service_settings($conn);
    $k = mysqli_real_escape_string($conn, $key);
    $v = mysqli_real_escape_string($conn, $value);
    mysqli_query($conn,
        "INSERT INTO service_settings (setting_key, setting_value) VALUES ('$k', '$v')
         ON DUPLICATE KEY UPDATE setting_value='$v'"
    );
}

function admin_service_pages() {
    return [
        'data-networks.php',
        'data-categories.php',
        'data-plans.php',
        'airtime-configs.php',
        'airtime-to-cash.php',
        'cable-plans.php',
        'api-provider.php',
        'bulk-provider-switch.php',
    ];
}

function admin_service_type_sql($service) {
    switch ($service) {
        case 'data':
            return "(LOWER(t.type) = 'data' OR LOWER(t.description) LIKE '%data%')";
        case 'airtime':
            return "(LOWER(t.type) = 'airtime' OR LOWER(t.description) LIKE '%airtime%')";
        case 'cable':
            return "(LOWER(t.type) IN ('tv', 'cable') OR LOWER(t.type) LIKE '%cable%' OR LOWER(t.type) LIKE '%tv%')";
        case 'electricity':
            return "(LOWER(t.type) = 'electricity' OR LOWER(t.description) LIKE '%electric%')";
        case 'fund':
            return "(LOWER(t.type) LIKE '%fund%' OR LOWER(t.type) LIKE '%wallet%'
                OR LOWER(t.type) LIKE '%deposit%' OR LOWER(t.description) LIKE '%fund%'
                OR LOWER(t.description) LIKE '%wallet%' OR LOWER(t.description) LIKE '%deposit%')";
        default:
            return '1=1';
    }
}

function admin_fetch_transactions($conn, array $opts = []) {
    $service = $opts['service'] ?? '';
    $status = trim($opts['status'] ?? '');
    $search = trim($opts['search'] ?? '');
    $page = max(1, (int) ($opts['page'] ?? 1));
    $per_page = max(1, (int) ($opts['per_page'] ?? 20));
    $offset = ($page - 1) * $per_page;

    $where = ['1=1'];
    if ($service !== '') {
        $where[] = admin_service_type_sql($service);
    }
    if ($status !== '') {
        $s = mysqli_real_escape_string($conn, $status);
        $where[] = "LOWER(t.status) = LOWER('$s')";
    }
    if ($search !== '') {
        $s = mysqli_real_escape_string($conn, $search);
        $where[] = "(t.transaction_id LIKE '%$s%' OR t.phone LIKE '%$s%'
            OR u.fullname LIKE '%$s%' OR u.email LIKE '%$s%')";
    }

    $where_sql = implode(' AND ', $where);

    $count_q = mysqli_query($conn,
        "SELECT COUNT(*) AS c FROM transactions t
         LEFT JOIN users u ON u.id = t.user_id WHERE $where_sql"
    );
    $total = $count_q ? (int) mysqli_fetch_assoc($count_q)['c'] : 0;
    $pages = max(1, (int) ceil($total / $per_page));

    $rows = [];
    $q = mysqli_query($conn,
        "SELECT t.*, u.fullname AS user_name, u.email AS user_email
         FROM transactions t
         LEFT JOIN users u ON u.id = t.user_id
         WHERE $where_sql
         ORDER BY t.id DESC LIMIT $per_page OFFSET $offset"
    );
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }

    return [
        'rows' => $rows,
        'total' => $total,
        'pages' => $pages,
        'page' => $page,
        'per_page' => $per_page,
    ];
}

function admin_service_stats($conn, $service) {
    $filter = admin_service_type_sql($service);
    $q = mysqli_query($conn,
        "SELECT COUNT(*) AS total,
            SUM(LOWER(status) IN ('success','successful')) AS success_count,
            COALESCE(SUM(CASE WHEN LOWER(status) IN ('success','successful') THEN amount ELSE 0 END), 0) AS volume
         FROM transactions t WHERE $filter"
    );
    if (!$q) {
        return ['total' => 0, 'success_count' => 0, 'volume' => 0];
    }
    $r = mysqli_fetch_assoc($q);
    return [
        'total' => (int) $r['total'],
        'success_count' => (int) $r['success_count'],
        'volume' => (float) $r['volume'],
    ];
}

function admin_render_transactions_page(array $config) {
    global $conn;

    $title = $config['title'] ?? 'Transactions';
    $subtitle = $config['subtitle'] ?? '';
    $service = $config['service'] ?? '';
    $page_file = $config['page_file'] ?? 'transactions.php';
    $icon = $config['icon'] ?? 'bi-receipt';

    $status = trim($_GET['status'] ?? '');
    $search = trim($_GET['q'] ?? '');
    $page = max(1, (int) ($_GET['page'] ?? 1));

    $result = admin_fetch_transactions($conn, [
        'service' => $service,
        'status' => $status,
        'search' => $search,
        'page' => $page,
    ]);

    $rows = $result['rows'];
    $total = $result['total'];
    $pages = $result['pages'];

    if ($subtitle === '') {
        $subtitle = number_format($total) . ' records';
    }

    $stats = $service !== '' ? admin_service_stats($conn, $service) : null;
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?> — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .admin-filters { display:grid; grid-template-columns:1fr 160px auto; gap:12px; margin-bottom:20px; }
        .admin-filters input, .admin-filters select { padding:12px 14px; border:1px solid var(--admin-border); border-radius:10px; font-size:14px; width:100%; }
        .admin-pagination { display:flex; gap:8px; margin-top:20px; flex-wrap:wrap; }
        .admin-pagination a, .admin-pagination span { padding:8px 14px; border-radius:8px; font-size:13px; text-decoration:none; border:1px solid var(--admin-border); color:var(--admin-text); }
        .admin-pagination .current { background:var(--admin-accent); color:#fff; border-color:var(--admin-accent); }
        @media (max-width:768px) { .admin-filters { grid-template-columns:1fr; } }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/header.php'; ?>
<?php include __DIR__ . '/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi <?php echo htmlspecialchars($icon); ?>"></i> <?php echo htmlspecialchars($title); ?></h1>
        <p><?php echo htmlspecialchars($subtitle); ?></p>
    </div>

    <?php if ($stats): ?>
    <div class="admin-stats" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px;">
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-receipt"></i></div>
            <div><p>Total</p><h3><?php echo number_format($stats['total']); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-check-circle"></i></div>
            <div><p>Successful</p><h3><?php echo number_format($stats['success_count']); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon orange"><i class="bi bi-currency-exchange"></i></div>
            <div><p>Volume</p><h3><?php echo admin_money($stats['volume']); ?></h3></div>
        </div>
    </div>
    <?php endif; ?>

    <form class="admin-filters" method="GET">
        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search ID, phone, user...">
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
                <div class="admin-empty"><i class="bi <?php echo htmlspecialchars($icon); ?>"></i>No transactions found</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Ref</th>
                        <th>User</th>
                        <th>Type</th>
                        <th>Network</th>
                        <th>Phone</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $t):
                        $badge = vtu_status_badge($t['status']);
                    ?>
                    <tr>
                        <td><small><?php echo htmlspecialchars($t['transaction_id']); ?></small></td>
                        <td><?php echo htmlspecialchars($t['user_name'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($t['type']); ?></td>
                        <td><?php echo htmlspecialchars($t['network'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($t['phone'] ?? '—'); ?></td>
                        <td><?php echo admin_money($t['amount']); ?></td>
                        <td><span class="admin-badge <?php echo $badge; ?>"><?php echo htmlspecialchars($t['status']); ?></span></td>
                        <td><?php echo date('M j, H:i', strtotime($t['created_at'] ?? 'now')); ?></td>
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
            $qs = http_build_query(array_filter(['q' => $search, 'status' => $status, 'page' => $i]));
        ?>
            <?php if ($i === $page): ?>
                <span class="current"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="<?php echo htmlspecialchars($page_file); ?>?<?php echo $qs; ?>"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
    <?php
}
