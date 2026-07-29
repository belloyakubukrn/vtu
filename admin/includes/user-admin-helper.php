<?php

require_once __DIR__ . '/../../includes/user-helper.php';

function admin_user_status_sql($alias = 'u') {
    $p = $alias !== '' ? $alias . '.' : '';
    return "({$p}account_status IS NULL OR {$p}account_status = '' OR LOWER({$p}account_status) = 'active')";
}

function admin_month_trx_where($alias = 't') {
    $p = $alias !== '' ? $alias . '.' : '';
    return "YEAR({$p}created_at) = YEAR(CURDATE()) AND MONTH({$p}created_at) = MONTH(CURDATE())";
}

function admin_month_trx_subquery_sql() {
    return "(
        SELECT user_id,
            COUNT(*) AS month_trx_count,
            SUM(LOWER(status) IN ('success','successful')) AS month_success_count,
            COALESCE(SUM(CASE WHEN LOWER(status) IN ('success','successful') THEN amount ELSE 0 END), 0) AS month_volume,
            MAX(created_at) AS month_last_trx_at
        FROM transactions
        WHERE " . admin_month_trx_where('') . "
        GROUP BY user_id
    ) mt";
}

function admin_count_month_active_users($conn) {
    $q = mysqli_query($conn,
        "SELECT COUNT(DISTINCT t.user_id) AS c
         FROM transactions t
         INNER JOIN users u ON u.id = t.user_id
         WHERE " . admin_month_trx_where('t') . "
           AND " . admin_user_status_sql('u')
    );
    return $q ? (int) mysqli_fetch_assoc($q)['c'] : 0;
}

function admin_month_transaction_stats($conn) {
    $stats = ['trx_count' => 0, 'volume' => 0.0, 'success_count' => 0];

    $q = mysqli_query($conn,
        "SELECT COUNT(*) AS trx_count,
            SUM(LOWER(status) IN ('success','successful')) AS success_count,
            COALESCE(SUM(CASE WHEN LOWER(status) IN ('success','successful') THEN amount ELSE 0 END), 0) AS volume
         FROM transactions
         WHERE " . admin_month_trx_where('')
    );

    if ($q && ($row = mysqli_fetch_assoc($q))) {
        $stats['trx_count'] = (int) $row['trx_count'];
        $stats['success_count'] = (int) $row['success_count'];
        $stats['volume'] = (float) $row['volume'];
    }

    return $stats;
}

function admin_count_users_by_filter($conn, $filter = 'all') {
    vtu_ensure_user_activity_schema($conn);

    $where = '1=1';
    if ($filter === 'active') {
        return admin_count_month_active_users($conn);
    } elseif ($filter === 'suspended') {
        $where = "LOWER(account_status) = 'suspended'";
    }

    $q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE $where");
    return $q ? (int) mysqli_fetch_assoc($q)['c'] : 0;
}

function admin_user_stats_summary($conn) {
    $month = admin_month_transaction_stats($conn);

    return [
        'total' => admin_count_users_by_filter($conn, 'all'),
        'active' => admin_count_month_active_users($conn),
        'month_trx' => $month['trx_count'],
        'month_volume' => $month['volume'],
        'suspended' => admin_count_users_by_filter($conn, 'suspended'),
    ];
}

function admin_set_user_status($conn, $user_id, $status) {
    vtu_ensure_user_activity_schema($conn);

    $user_id = (int) $user_id;
    $status = strtolower(trim($status)) === 'suspended' ? 'suspended' : 'active';

    if ($user_id <= 0) {
        return ['ok' => false, 'message' => 'Invalid user.'];
    }

    $status_esc = mysqli_real_escape_string($conn, $status);
    mysqli_query($conn, "UPDATE users SET account_status='$status_esc' WHERE id='$user_id'");

    return [
        'ok' => true,
        'message' => $status === 'suspended' ? 'User suspended successfully.' : 'User activated successfully.',
    ];
}

function admin_format_last_seen($datetime) {
    if (empty($datetime)) {
        return 'Never';
    }

    $ts = strtotime($datetime);
    if (!$ts) {
        return 'Never';
    }

    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        return (int) floor($diff / 60) . 'm ago';
    }
    if ($diff < 86400) {
        return (int) floor($diff / 3600) . 'h ago';
    }
    if ($diff < 604800) {
        return (int) floor($diff / 86400) . 'd ago';
    }

    return date('M j, Y', $ts);
}

function admin_month_label() {
    return date('F Y');
}

function admin_user_status_badge($status) {
    $status = strtolower(trim((string) $status));
    if ($status === 'suspended') {
        return '<span class="admin-badge failed">Suspended</span>';
    }
    return '<span class="admin-badge success">Active</span>';
}

function admin_rank_badge_class($rank) {
    if ($rank === 1) {
        return 'gold';
    }
    if ($rank === 2) {
        return 'silver';
    }
    if ($rank === 3) {
        return 'bronze';
    }
    return '';
}

function admin_alltime_trx_subquery_sql() {
    return "(
        SELECT user_id,
            COUNT(*) AS alltime_trx_count,
            SUM(LOWER(status) IN ('success','successful')) AS alltime_success_count,
            COALESCE(SUM(CASE WHEN LOWER(status) IN ('success','successful') THEN amount ELSE 0 END), 0) AS alltime_volume,
            MAX(created_at) AS alltime_last_trx_at
        FROM transactions
        GROUP BY user_id
    ) at";
}

function admin_fetch_users($conn, array $opts = []) {
    vtu_ensure_user_activity_schema($conn);

    $filter = $opts['filter'] ?? 'all';
    if ($filter === 'active') {
        return admin_fetch_monthly_active_users($conn, $opts);
    }
    if ($filter === 'all' && !empty($opts['alltime_ranking'])) {
        return admin_fetch_alltime_active_users($conn, $opts);
    }

    $search = trim($opts['search'] ?? '');
    $page = max(1, (int) ($opts['page'] ?? 1));
    $per_page = max(1, min(50, (int) ($opts['per_page'] ?? 15)));
    $offset = ($page - 1) * $per_page;

    $where = ['1=1'];
    if ($filter === 'suspended') {
        $where[] = "LOWER(u.account_status) = 'suspended'";
    }

    if ($search !== '') {
        $s = mysqli_real_escape_string($conn, $search);
        $where[] = "(u.fullname LIKE '%$s%' OR u.email LIKE '%$s%' OR u.phone LIKE '%$s%')";
    }

    $where_sql = implode(' AND ', $where);

    $count_q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users u WHERE $where_sql");
    $total = $count_q ? (int) mysqli_fetch_assoc($count_q)['c'] : 0;

    $users = [];
    $q = mysqli_query($conn,
        "SELECT u.id, u.fullname, u.email, u.phone, u.balance, u.created_at,
                u.account_status, u.last_login_at, u.last_active_at,
                (SELECT COUNT(*) FROM transactions t WHERE t.user_id = u.id) AS trx_count
         FROM users u
         WHERE $where_sql
         ORDER BY u.id DESC
         LIMIT $per_page OFFSET $offset"
    );

    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $users[] = $row;
        }
    }

    return [
        'users' => $users,
        'total' => $total,
        'pages' => max(1, (int) ceil($total / $per_page)),
        'page' => $page,
        'ranked' => false,
    ];
}

function admin_fetch_monthly_active_users($conn, array $opts = []) {
    vtu_ensure_user_activity_schema($conn);

    $search = trim($opts['search'] ?? '');
    $page = max(1, (int) ($opts['page'] ?? 1));
    $per_page = max(1, min(50, (int) ($opts['per_page'] ?? 15)));
    $offset = ($page - 1) * $per_page;

    $where = [admin_user_status_sql('u')];
    if ($search !== '') {
        $s = mysqli_real_escape_string($conn, $search);
        $where[] = "(u.fullname LIKE '%$s%' OR u.email LIKE '%$s%' OR u.phone LIKE '%$s%')";
    }

    $where_sql = implode(' AND ', $where);
    $mt = admin_month_trx_subquery_sql();

    $count_q = mysqli_query($conn,
        "SELECT COUNT(*) AS c
         FROM users u
         INNER JOIN $mt ON mt.user_id = u.id
         WHERE $where_sql"
    );
    $total = $count_q ? (int) mysqli_fetch_assoc($count_q)['c'] : 0;

    $users = [];
    $q = mysqli_query($conn,
        "SELECT u.id, u.fullname, u.email, u.phone, u.balance, u.created_at,
                u.account_status, u.last_login_at, u.last_active_at,
                mt.month_trx_count,
                mt.month_success_count,
                mt.month_volume,
                mt.month_last_trx_at,
                (SELECT COUNT(*) FROM transactions t WHERE t.user_id = u.id) AS trx_count
         FROM users u
         INNER JOIN $mt ON mt.user_id = u.id
         WHERE $where_sql
         ORDER BY mt.month_trx_count DESC, mt.month_volume DESC, mt.month_last_trx_at DESC
         LIMIT $per_page OFFSET $offset"
    );

    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $users[] = $row;
        }
    }

    return [
        'users' => $users,
        'total' => $total,
        'pages' => max(1, (int) ceil($total / $per_page)),
        'page' => $page,
        'ranked' => true,
        'ranking_type' => 'month',
    ];
}

function admin_fetch_alltime_active_users($conn, array $opts = []) {
    vtu_ensure_user_activity_schema($conn);

    $search = trim($opts['search'] ?? '');
    $page = max(1, (int) ($opts['page'] ?? 1));
    $per_page = max(1, min(50, (int) ($opts['per_page'] ?? 15)));
    $offset = ($page - 1) * $per_page;

    $where = [admin_user_status_sql('u')];
    if ($search !== '') {
        $s = mysqli_real_escape_string($conn, $search);
        $where[] = "(u.fullname LIKE '%$s%' OR u.email LIKE '%$s%' OR u.phone LIKE '%$s%')";
    }

    $where_sql = implode(' AND ', $where);
    $at = admin_alltime_trx_subquery_sql();

    $count_q = mysqli_query($conn,
        "SELECT COUNT(*) AS c
         FROM users u
         INNER JOIN $at ON at.user_id = u.id
         WHERE $where_sql"
    );
    $total = $count_q ? (int) mysqli_fetch_assoc($count_q)['c'] : 0;

    $users = [];
    $q = mysqli_query($conn,
        "SELECT u.id, u.fullname, u.email, u.phone, u.balance, u.created_at,
                u.account_status, u.last_login_at, u.last_active_at,
                at.alltime_trx_count,
                at.alltime_success_count,
                at.alltime_volume,
                at.alltime_last_trx_at,
                at.alltime_trx_count AS trx_count
         FROM users u
         INNER JOIN $at ON at.user_id = u.id
         WHERE $where_sql
         ORDER BY at.alltime_trx_count DESC, at.alltime_volume DESC, at.alltime_last_trx_at DESC
         LIMIT $per_page OFFSET $offset"
    );

    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $users[] = $row;
        }
    }

    return [
        'users' => $users,
        'total' => $total,
        'pages' => max(1, (int) ceil($total / $per_page)),
        'page' => $page,
        'ranked' => true,
        'ranking_type' => 'alltime',
    ];
}
