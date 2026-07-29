<?php

function admin_funding_pages() {
    return [
        'funding-provider.php',
        'virtual-accounts.php',
        'wallet-funding.php',
    ];
}

function admin_funding_esc($conn, $value) {
    return mysqli_real_escape_string($conn, (string) $value);
}

function admin_ensure_funding_tables($conn) {
    mysqli_query($conn,
        "CREATE TABLE IF NOT EXISTS funding_providers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            provider_name VARCHAR(100) NOT NULL,
            provider_key VARCHAR(50) NOT NULL UNIQUE,
            api_url VARCHAR(255) DEFAULT '',
            bearer_token TEXT,
            api_key TEXT,
            business_id VARCHAR(255) DEFAULT '',
            bank_codes TEXT,
            min_amount DECIMAL(12,2) NOT NULL DEFAULT 100.00,
            max_amount DECIMAL(12,2) NOT NULL DEFAULT 500000.00,
            webhook_url VARCHAR(255) DEFAULT '',
            webhook_secret TEXT,
            status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
            is_default TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $secret_col = mysqli_query($conn, "SHOW COLUMNS FROM funding_providers LIKE 'webhook_secret'");
    if (!$secret_col || mysqli_num_rows($secret_col) === 0) {
        mysqli_query($conn, "ALTER TABLE funding_providers ADD webhook_secret TEXT NULL DEFAULT NULL AFTER webhook_url");
    }

    $q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM funding_providers");
    $count = $q ? (int) mysqli_fetch_assoc($q)['c'] : 0;
    if ($count === 0) {
        admin_seed_funding_provider($conn);
    }
}

function admin_seed_funding_provider($conn) {
    mysqli_query($conn,
        "INSERT INTO funding_providers
        (provider_name, provider_key, api_url, business_id, bank_codes, min_amount, max_amount, status, is_default)
        VALUES (
            'PaymentPoint',
            'paymentpoint',
            'https://api.paymentpoint.co/api/v1/createVirtualAccount',
            '',
            '[\"20946\"]',
            100.00,
            500000.00,
            'Active',
            1
        )"
    );
}

function admin_fetch_funding_providers($conn, $search = '') {
    admin_ensure_funding_tables($conn);
    $where = '1=1';
    if ($search !== '') {
        $s = admin_funding_esc($conn, $search);
        $where = "(provider_name LIKE '%$s%' OR provider_key LIKE '%$s%')";
    }

    $rows = [];
    $q = mysqli_query($conn, "SELECT * FROM funding_providers WHERE $where ORDER BY is_default DESC, provider_name ASC");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function admin_get_funding_provider($conn, $id) {
    $id = (int) $id;
    $q = mysqli_query($conn, "SELECT * FROM funding_providers WHERE id='$id' LIMIT 1");
    return ($q && mysqli_num_rows($q) > 0) ? mysqli_fetch_assoc($q) : null;
}

function admin_get_default_funding_provider($conn) {
    admin_ensure_funding_tables($conn);
    $q = mysqli_query($conn, "SELECT * FROM funding_providers WHERE is_default=1 LIMIT 1");
    if ($q && mysqli_num_rows($q) > 0) {
        return mysqli_fetch_assoc($q);
    }
    $q = mysqli_query($conn, "SELECT * FROM funding_providers WHERE status='Active' ORDER BY id ASC LIMIT 1");
    return ($q && mysqli_num_rows($q) > 0) ? mysqli_fetch_assoc($q) : null;
}

function admin_save_funding_provider($conn, array $data, $id = 0) {
    admin_ensure_funding_tables($conn);
    $id = (int) $id;

    $name = trim($data['provider_name'] ?? '');
    $key = trim($data['provider_key'] ?? '');
    $url = trim($data['api_url'] ?? '');
    $bearer = trim($data['bearer_token'] ?? '');
    $api_key = trim($data['api_key'] ?? '');
    $business = trim($data['business_id'] ?? '');
    $bank_codes = trim($data['bank_codes'] ?? '20946');
    $min = max(0, (float) ($data['min_amount'] ?? 100));
    $max = max($min, (float) ($data['max_amount'] ?? 500000));
    $webhook = trim($data['webhook_url'] ?? '');
    $webhook_secret = trim($data['webhook_secret'] ?? '');
    $status = in_array($data['status'] ?? 'Active', ['Active', 'Inactive'], true) ? $data['status'] : 'Active';
    $is_default = !empty($data['is_default']) ? 1 : 0;

    if ($name === '' || $key === '') {
        return ['ok' => false, 'message' => 'Provider name and key are required.'];
    }

    $n = admin_funding_esc($conn, $name);
    $k = admin_funding_esc($conn, $key);
    $u = admin_funding_esc($conn, $url);
    $b = admin_funding_esc($conn, $business);
    $w = admin_funding_esc($conn, $webhook);
    $st = admin_funding_esc($conn, $status);

    $codes = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $bank_codes))));
    $codes_json = admin_funding_esc($conn, json_encode($codes));

    $dup = mysqli_query($conn,
        "SELECT id FROM funding_providers WHERE provider_key='$k'" . ($id > 0 ? " AND id!='$id'" : '') . " LIMIT 1"
    );
    if ($dup && mysqli_num_rows($dup) > 0) {
        return ['ok' => false, 'message' => 'Provider key already exists.'];
    }

    if ($is_default) {
        mysqli_query($conn, "UPDATE funding_providers SET is_default=0");
    }

    if ($id > 0) {
        $existing = admin_get_funding_provider($conn, $id);
        if (!$existing) {
            return ['ok' => false, 'message' => 'Provider not found.'];
        }

        $set = "provider_name='$n', provider_key='$k', api_url='$u', business_id='$b',
                bank_codes='$codes_json', min_amount='$min', max_amount='$max',
                webhook_url='$w', status='$st', is_default='$is_default'";

        if ($bearer !== '') {
            $bt = admin_funding_esc($conn, $bearer);
            $set .= ", bearer_token='$bt'";
        }
        if ($api_key !== '') {
            $ak = admin_funding_esc($conn, $api_key);
            $set .= ", api_key='$ak'";
        }
        if ($webhook_secret !== '') {
            $ws = admin_funding_esc($conn, $webhook_secret);
            $set .= ", webhook_secret='$ws'";
        }

        $ok = mysqli_query($conn, "UPDATE funding_providers SET $set WHERE id='$id'");
    } else {
        $bt = admin_funding_esc($conn, $bearer);
        $ak = admin_funding_esc($conn, $api_key);
        $ws = admin_funding_esc($conn, $webhook_secret);
        $ok = mysqli_query($conn,
            "INSERT INTO funding_providers
            (provider_name, provider_key, api_url, bearer_token, api_key, business_id, bank_codes,
             min_amount, max_amount, webhook_url, webhook_secret, status, is_default)
            VALUES ('$n', '$k', '$u', '$bt', '$ak', '$b', '$codes_json', '$min', '$max', '$w', '$ws', '$st', '$is_default')"
        );
    }

    admin_set_setting($conn, 'funding_min_amount', (string) $min);
    admin_set_setting($conn, 'funding_max_amount', (string) $max);

    return $ok
        ? ['ok' => true, 'message' => $id > 0 ? 'Funding provider updated.' : 'Funding provider added.']
        : ['ok' => false, 'message' => 'Failed to save funding provider.'];
}

function admin_delete_funding_provider($conn, $id) {
    $id = (int) $id;
    $p = admin_get_funding_provider($conn, $id);
    if (!$p) {
        return ['ok' => false, 'message' => 'Provider not found.'];
    }
    if ((int) $p['is_default'] === 1) {
        return ['ok' => false, 'message' => 'Cannot delete the default provider. Set another as default first.'];
    }
    $ok = mysqli_query($conn, "DELETE FROM funding_providers WHERE id='$id'");
    return $ok
        ? ['ok' => true, 'message' => 'Funding provider deleted.']
        : ['ok' => false, 'message' => 'Failed to delete provider.'];
}

function admin_mask_secret($value, $visible = 4) {
    if ($value === null || $value === '') return '—';
    $len = strlen($value);
    if ($len <= $visible) return str_repeat('•', $len);
    return str_repeat('•', max(8, $len - $visible)) . substr($value, -$visible);
}

function admin_fetch_virtual_accounts($conn, array $opts = []) {
    $search = trim($opts['search'] ?? '');
    $filter = trim($opts['filter'] ?? '');
    $page = max(1, (int) ($opts['page'] ?? 1));
    $per_page = max(1, min(100, (int) ($opts['per_page'] ?? 25)));
    $offset = ($page - 1) * $per_page;

    $where = ['1=1'];
    if ($search !== '') {
        $s = admin_funding_esc($conn, $search);
        $where[] = "(u.fullname LIKE '%$s%' OR u.email LIKE '%$s%' OR u.phone LIKE '%$s%'
            OR u.account_number LIKE '%$s%' OR u.bank_name LIKE '%$s%' OR u.account_name LIKE '%$s%')";
    }
    if ($filter === 'with_va') {
        $where[] = "(u.account_number IS NOT NULL AND u.account_number != '')";
    } elseif ($filter === 'without_va') {
        $where[] = "(u.account_number IS NULL OR u.account_number = '')";
    }

    $where_sql = implode(' AND ', $where);

    $count_q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users u WHERE $where_sql");
    $total = $count_q ? (int) mysqli_fetch_assoc($count_q)['c'] : 0;
    $pages = max(1, (int) ceil($total / $per_page));

    $rows = [];
    $q = mysqli_query($conn,
        "SELECT u.id, u.fullname, u.email, u.phone, u.balance, u.account_number, u.bank_name,
                u.account_name, u.reserved_account_id, u.created_at,
                (SELECT COUNT(*) FROM deposit d WHERE d.user_id = u.id) AS deposit_count,
                (SELECT COALESCE(SUM(amount),0) FROM deposit d
                 WHERE d.user_id = u.id AND LOWER(d.status) IN ('success','successful')) AS deposit_total
         FROM users u
         WHERE $where_sql
         ORDER BY (u.account_number IS NOT NULL AND u.account_number != '') DESC, u.fullname ASC
         LIMIT $per_page OFFSET $offset"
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
    ];
}

function admin_virtual_account_stats($conn) {
    $total_users = 0;
    $with_va = 0;
    $tu = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users");
    if ($tu) $total_users = (int) mysqli_fetch_assoc($tu)['c'];

    $va = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE account_number IS NOT NULL AND account_number != ''");
    if ($va) $with_va = (int) mysqli_fetch_assoc($va)['c'];

    $dep_q = mysqli_query($conn,
        "SELECT COUNT(*) AS c, COALESCE(SUM(amount),0) AS total
         FROM deposit WHERE LOWER(status) IN ('success','successful')"
    );
    $dep = $dep_q ? mysqli_fetch_assoc($dep_q) : ['c' => 0, 'total' => 0];

    return [
        'total_users' => $total_users,
        'with_va' => $with_va,
        'without_va' => max(0, $total_users - $with_va),
        'deposit_count' => (int) $dep['c'],
        'deposit_volume' => (float) $dep['total'],
    ];
}

function admin_wallet_funding_adjust($conn, $uid, $amount, $action, $note = '') {
    $uid = (int) $uid;
    $amount = (float) $amount;
    $action = $action === 'debit' ? 'debit' : 'credit';

    if ($uid <= 0 || $amount <= 0) {
        return ['ok' => false, 'message' => 'Select a user and enter a valid amount.'];
    }

    $uq = mysqli_query($conn, "SELECT * FROM users WHERE id='$uid' LIMIT 1");
    if (!$uq || mysqli_num_rows($uq) === 0) {
        return ['ok' => false, 'message' => 'User not found.'];
    }

    $user = mysqli_fetch_assoc($uq);
    $before = (float) $user['balance'];
    $after = $action === 'debit' ? $before - $amount : $before + $amount;

    if ($after < 0) {
        return ['ok' => false, 'message' => 'Insufficient balance for debit.'];
    }

    mysqli_query($conn, "UPDATE users SET balance='$after' WHERE id='$uid'");
    $trxid = 'FND' . date('YmdHis') . rand(1000, 9999);
    $type = $action === 'debit' ? 'Admin Debit' : 'Admin Credit';
    $desc = trim($note) !== '' ? trim($note) : ($action === 'debit' ? 'Admin wallet debit' : 'Admin wallet credit');
    $desc_esc = admin_funding_esc($conn, $desc);
    $status = 'Success';

    mysqli_query($conn,
        "INSERT INTO transactions
        (user_id, transaction_id, type, amount, balance_before, balance_after, status, description)
        VALUES ('$uid', '$trxid', '$type', '$amount', '$before', '$after', '$status', '$desc_esc')"
    );

    return [
        'ok' => true,
        'message' => ucfirst($action) . ' of ' . admin_money($amount) . ' applied successfully.',
    ];
}

function admin_recent_wallet_funding($conn, $limit = 15) {
    $rows = [];
    $q = mysqli_query($conn,
        "SELECT t.*, u.fullname AS user_name, u.email AS user_email
         FROM transactions t
         LEFT JOIN users u ON u.id = t.user_id
         WHERE LOWER(t.type) LIKE '%admin%'
            OR (LOWER(t.type) LIKE '%credit%' AND LOWER(t.description) LIKE '%admin%')
            OR (LOWER(t.type) LIKE '%debit%' AND LOWER(t.description) LIKE '%admin%')
         ORDER BY t.id DESC LIMIT " . (int) $limit
    );
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }
    return $rows;
}
