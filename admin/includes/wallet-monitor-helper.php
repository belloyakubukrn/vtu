<?php

function admin_wallet_monitor_pages() {
    return [
        'wallet-audit.php',
        'wallet-integrity.php',
        'wallet-activity-log.php',
    ];
}

function admin_wallet_activity_types_sql($alias = 't') {
    $p = $alias !== '' ? $alias . '.' : '';
    return "(LOWER({$p}type) LIKE '%fund%'
        OR LOWER({$p}type) LIKE '%wallet%'
        OR LOWER({$p}type) LIKE '%deposit%'
        OR LOWER({$p}type) LIKE '%credit%'
        OR LOWER({$p}type) LIKE '%debit%'
        OR LOWER({$p}type) LIKE '%transfer%'
        OR LOWER({$p}type) LIKE '%admin%'
        OR {$p}balance_before IS NOT NULL)";
}

function admin_fetch_wallet_activity($conn, array $opts = []) {
    $search = trim($opts['search'] ?? '');
    $type = trim($opts['type'] ?? '');
    $status = trim($opts['status'] ?? '');
    $page = max(1, (int) ($opts['page'] ?? 1));
    $per_page = max(1, min(100, (int) ($opts['per_page'] ?? 25)));
    $offset = ($page - 1) * $per_page;

    $where = [admin_wallet_activity_types_sql()];
    if ($search !== '') {
        $s = mysqli_real_escape_string($conn, $search);
        $where[] = "(t.transaction_id LIKE '%$s%' OR u.fullname LIKE '%$s%'
            OR u.email LIKE '%$s%' OR t.description LIKE '%$s%' OR t.type LIKE '%$s%')";
    }
    if ($type !== '') {
        $t = mysqli_real_escape_string($conn, $type);
        $where[] = "LOWER(t.type) LIKE LOWER('%$t%')";
    }
    if ($status !== '') {
        $st = mysqli_real_escape_string($conn, $status);
        $where[] = "LOWER(t.status) = LOWER('$st')";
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
        "SELECT t.*, u.fullname AS user_name, u.email AS user_email, u.balance AS current_balance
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

function admin_wallet_activity_types($conn) {
    $types = [];
    $q = mysqli_query($conn,
        "SELECT DISTINCT type FROM transactions
         WHERE " . admin_wallet_activity_types_sql('') . "
         ORDER BY type ASC"
    );
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $types[] = $r['type'];
        }
    }
    return $types;
}

function admin_wallet_audit_summary($conn) {
    $stats = admin_get_stats($conn);

    $ledger_q = mysqli_query($conn,
        "SELECT COALESCE(SUM(
            CASE
                WHEN LOWER(status) IN ('success','successful') THEN
                    CASE
                        WHEN LOWER(type) LIKE '%debit%' OR LOWER(type) LIKE '%purchase%'
                            OR LOWER(type) IN ('data','airtime','tv','cable','electricity') THEN -amount
                        ELSE amount
                    END
                ELSE 0
            END
        ), 0) AS net FROM transactions"
    );
    $ledger_net = $ledger_q ? (float) mysqli_fetch_assoc($ledger_q)['net'] : 0;

    $admin_q = mysqli_query($conn,
        "SELECT COUNT(*) AS c, COALESCE(SUM(amount), 0) AS total
         FROM transactions
         WHERE LOWER(type) LIKE '%admin%'
         AND LOWER(status) IN ('success','successful')"
    );
    $admin_row = $admin_q ? mysqli_fetch_assoc($admin_q) : ['c' => 0, 'total' => 0];

    $fund_q = mysqli_query($conn,
        "SELECT COUNT(*) AS c, COALESCE(SUM(amount), 0) AS total
         FROM transactions
         WHERE (LOWER(type) LIKE '%fund%' OR LOWER(type) LIKE '%deposit%')
         AND LOWER(status) IN ('success','successful')"
    );
    $fund_row = $fund_q ? mysqli_fetch_assoc($fund_q) : ['c' => 0, 'total' => 0];

    return [
        'total_balance' => (float) $stats['total_balance'],
        'user_count' => (int) $stats['users'],
        'ledger_net' => $ledger_net,
        'admin_adjustments' => (int) $admin_row['c'],
        'admin_volume' => (float) $admin_row['total'],
        'fund_count' => (int) $fund_row['c'],
        'fund_volume' => (float) $fund_row['total'],
    ];
}

function admin_wallet_audit_users($conn, $search = '', $limit = 50) {
    $where = '1=1';
    if ($search !== '') {
        $s = mysqli_real_escape_string($conn, $search);
        $where = "(u.fullname LIKE '%$s%' OR u.email LIKE '%$s%' OR u.phone LIKE '%$s%')";
    }

    $rows = [];
    $q = mysqli_query($conn,
        "SELECT u.id, u.fullname, u.email, u.phone, u.balance,
            (SELECT t.balance_after FROM transactions t
             WHERE t.user_id = u.id ORDER BY t.id DESC LIMIT 1) AS last_ledger_balance,
            (SELECT COUNT(*) FROM transactions t WHERE t.user_id = u.id) AS tx_count
         FROM users u
         WHERE $where
         ORDER BY u.balance DESC
         LIMIT " . (int) $limit
    );

    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $current = (float) $r['balance'];
            $last = $r['last_ledger_balance'] !== null ? (float) $r['last_ledger_balance'] : null;
            $diff = ($last !== null) ? round($current - $last, 2) : null;
            $r['difference'] = $diff;
            $r['match'] = ($diff === null || abs($diff) < 0.01);
            $rows[] = $r;
        }
    }

    return $rows;
}

function admin_wallet_integrity_checks($conn) {
    $checks = [];

    $neg_q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE balance < 0");
    $neg_count = $neg_q ? (int) mysqli_fetch_assoc($neg_q)['c'] : 0;
    $checks[] = [
        'id' => 'negative_balance',
        'title' => 'Negative Wallet Balances',
        'description' => 'Users whose wallet balance is below zero.',
        'status' => $neg_count === 0 ? 'pass' : 'fail',
        'count' => $neg_count,
        'severity' => 'high',
    ];

    $mismatch_q = mysqli_query($conn,
        "SELECT COUNT(*) AS c FROM users u
         INNER JOIN (
            SELECT user_id, balance_after FROM transactions t1
            WHERE id = (SELECT MAX(id) FROM transactions t2 WHERE t2.user_id = t1.user_id)
         ) last_tx ON last_tx.user_id = u.id
         WHERE ABS(u.balance - last_tx.balance_after) >= 0.01"
    );
    $mismatch_count = $mismatch_q ? (int) mysqli_fetch_assoc($mismatch_q)['c'] : 0;
    $checks[] = [
        'id' => 'balance_mismatch',
        'title' => 'Balance vs Last Transaction',
        'description' => 'User wallet does not match their latest transaction balance_after.',
        'status' => $mismatch_count === 0 ? 'pass' : 'fail',
        'count' => $mismatch_count,
        'severity' => 'high',
    ];

    $dup_q = mysqli_query($conn,
        "SELECT COUNT(*) AS c FROM (
            SELECT transaction_id FROM transactions GROUP BY transaction_id HAVING COUNT(*) > 1
         ) d"
    );
    $dup_count = $dup_q ? (int) mysqli_fetch_assoc($dup_q)['c'] : 0;
    $checks[] = [
        'id' => 'duplicate_refs',
        'title' => 'Duplicate Transaction References',
        'description' => 'Multiple records sharing the same transaction_id.',
        'status' => $dup_count === 0 ? 'pass' : 'fail',
        'count' => $dup_count,
        'severity' => 'medium',
    ];

    $orphan_q = mysqli_query($conn,
        "SELECT COUNT(*) AS c FROM transactions t
         LEFT JOIN users u ON u.id = t.user_id WHERE u.id IS NULL"
    );
    $orphan_count = $orphan_q ? (int) mysqli_fetch_assoc($orphan_q)['c'] : 0;
    $checks[] = [
        'id' => 'orphan_transactions',
        'title' => 'Orphan Transactions',
        'description' => 'Transactions linked to deleted or missing user accounts.',
        'status' => $orphan_count === 0 ? 'pass' : 'fail',
        'count' => $orphan_count,
        'severity' => 'medium',
    ];

    $pending_q = mysqli_query($conn,
        "SELECT COUNT(*) AS c FROM transactions
         WHERE LOWER(status) = 'pending'
         AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)"
    );
    $pending_count = $pending_q ? (int) mysqli_fetch_assoc($pending_q)['c'] : 0;
    $checks[] = [
        'id' => 'stale_pending',
        'title' => 'Stale Pending Transactions',
        'description' => 'Pending wallet or purchase transactions older than 24 hours.',
        'status' => $pending_count === 0 ? 'pass' : 'warn',
        'count' => $pending_count,
        'severity' => 'low',
    ];

    $no_balance_q = mysqli_query($conn,
        "SELECT COUNT(*) AS c FROM transactions
         WHERE balance_before = 0 AND balance_after = 0 AND amount > 0
         AND LOWER(type) NOT LIKE '%admin%'"
    );
    $no_balance_count = $no_balance_q ? (int) mysqli_fetch_assoc($no_balance_q)['c'] : 0;
    $checks[] = [
        'id' => 'missing_ledger',
        'title' => 'Missing Balance Ledger Fields',
        'description' => 'Transactions with amount but no balance_before/after recorded.',
        'status' => $no_balance_count === 0 ? 'pass' : 'warn',
        'count' => $no_balance_count,
        'severity' => 'low',
    ];

    $pass = 0;
    $fail = 0;
    $warn = 0;
    foreach ($checks as $c) {
        if ($c['status'] === 'pass') $pass++;
        elseif ($c['status'] === 'fail') $fail++;
        else $warn++;
    }

    return [
        'checks' => $checks,
        'pass' => $pass,
        'fail' => $fail,
        'warn' => $warn,
        'healthy' => ($fail === 0),
    ];
}

function admin_wallet_integrity_details($conn, $check_id) {
    $rows = [];
    switch ($check_id) {
        case 'negative_balance':
            $q = mysqli_query($conn,
                "SELECT id, fullname, email, balance FROM users WHERE balance < 0 ORDER BY balance ASC LIMIT 100"
            );
            break;
        case 'balance_mismatch':
            $q = mysqli_query($conn,
                "SELECT u.id, u.fullname, u.email, u.balance, last_tx.balance_after,
                    (u.balance - last_tx.balance_after) AS difference
                 FROM users u
                 INNER JOIN (
                    SELECT user_id, balance_after FROM transactions t1
                    WHERE id = (SELECT MAX(id) FROM transactions t2 WHERE t2.user_id = t1.user_id)
                 ) last_tx ON last_tx.user_id = u.id
                 WHERE ABS(u.balance - last_tx.balance_after) >= 0.01
                 ORDER BY ABS(u.balance - last_tx.balance_after) DESC LIMIT 100"
            );
            break;
        case 'duplicate_refs':
            $q = mysqli_query($conn,
                "SELECT transaction_id, COUNT(*) AS copies, MAX(created_at) AS last_seen
                 FROM transactions GROUP BY transaction_id HAVING COUNT(*) > 1
                 ORDER BY copies DESC LIMIT 100"
            );
            break;
        case 'orphan_transactions':
            $q = mysqli_query($conn,
                "SELECT t.id, t.transaction_id, t.user_id, t.type, t.amount, t.created_at
                 FROM transactions t LEFT JOIN users u ON u.id = t.user_id
                 WHERE u.id IS NULL ORDER BY t.id DESC LIMIT 100"
            );
            break;
        case 'stale_pending':
            $q = mysqli_query($conn,
                "SELECT t.id, t.transaction_id, u.fullname, t.type, t.amount, t.status, t.created_at
                 FROM transactions t LEFT JOIN users u ON u.id = t.user_id
                 WHERE LOWER(t.status) = 'pending'
                 AND t.created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)
                 ORDER BY t.created_at ASC LIMIT 100"
            );
            break;
        case 'missing_ledger':
            $q = mysqli_query($conn,
                "SELECT t.id, t.transaction_id, u.fullname, t.type, t.amount, t.created_at
                 FROM transactions t LEFT JOIN users u ON u.id = t.user_id
                 WHERE t.balance_before = 0 AND t.balance_after = 0 AND t.amount > 0
                 AND LOWER(t.type) NOT LIKE '%admin%'
                 ORDER BY t.id DESC LIMIT 100"
            );
            break;
        default:
            return [];
    }

    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }
    return $rows;
}
