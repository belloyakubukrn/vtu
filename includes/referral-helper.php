<?php

require_once __DIR__ . '/user-helper.php';

function vtu_referral_ensure_settings_table($conn) {
    mysqli_query($conn,
        "CREATE TABLE IF NOT EXISTS service_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) NOT NULL UNIQUE,
            setting_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function vtu_referral_get_setting($conn, $key, $default = '') {
    vtu_referral_ensure_settings_table($conn);
    $k = mysqli_real_escape_string($conn, $key);
    $q = mysqli_query($conn, "SELECT setting_value FROM service_settings WHERE setting_key='$k' LIMIT 1");
    if ($q && mysqli_num_rows($q) > 0) {
        $val = mysqli_fetch_assoc($q)['setting_value'];
        return $val !== null && $val !== '' ? $val : $default;
    }
    return $default;
}

function vtu_referral_table_exists($conn, $table) {
    $t = mysqli_real_escape_string($conn, $table);
    $q = mysqli_query($conn, "SHOW TABLES LIKE '$t'");
    return $q && mysqli_num_rows($q) > 0;
}

function vtu_referral_ensure_earnings_log($conn) {
    static $done = false;
    if ($done) {
        return;
    }

    mysqli_query($conn,
        "CREATE TABLE IF NOT EXISTS referral_earnings_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            referrer_id INT NOT NULL,
            referred_user_id INT NOT NULL,
            commission_type VARCHAR(50) NOT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            source_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            reference VARCHAR(100) DEFAULT NULL,
            description VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_referrer (referrer_id),
            KEY idx_referred (referred_user_id),
            KEY idx_type_ref (commission_type, reference)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $done = true;
}

function vtu_referral_is_enabled($conn) {
    return strtolower(vtu_referral_get_setting($conn, 'referral_enabled', 'on')) === 'on';
}

function vtu_referral_get_referrer_id($conn, $user_id) {
    vtu_ensure_referral_schema($conn);

    $user_id = (int) $user_id;
    if ($user_id <= 0) {
        return 0;
    }

    $q = mysqli_query($conn, "SELECT referred_by FROM users WHERE id='$user_id' LIMIT 1");
    if ($q && ($row = mysqli_fetch_assoc($q))) {
        $ref = (int) ($row['referred_by'] ?? 0);
        return $ref > 0 ? $ref : 0;
    }

    return 0;
}

function vtu_referral_credit($conn, $referrer_id, $referred_user_id, $commission, $type, $source_amount, $reference, $description) {
    if ($referrer_id <= 0 || $commission <= 0 || !vtu_referral_is_enabled($conn)) {
        return false;
    }

    vtu_ensure_referral_schema($conn);
    vtu_referral_ensure_earnings_log($conn);

    $referrer_id = (int) $referrer_id;
    $referred_user_id = (int) $referred_user_id;
    $commission = round((float) $commission, 2);
    $source_amount = round((float) $source_amount, 2);
    $type_esc = mysqli_real_escape_string($conn, $type);
    $ref_esc = mysqli_real_escape_string($conn, (string) $reference);

    if ($ref_esc !== '') {
        $dup = mysqli_query($conn,
            "SELECT id FROM referral_earnings_log
             WHERE commission_type='$type_esc' AND reference='$ref_esc' LIMIT 1"
        );
        if ($dup && mysqli_num_rows($dup) > 0) {
            return false;
        }
    }

    mysqli_query($conn,
        "UPDATE users
         SET referral_balance = referral_balance + $commission,
             referral_earnings = referral_earnings + $commission
         WHERE id='$referrer_id'"
    );

    $desc_esc = mysqli_real_escape_string($conn, $description);
    mysqli_query($conn,
        "INSERT INTO referral_earnings_log
        (referrer_id, referred_user_id, commission_type, amount, source_amount, reference, description)
        VALUES
        ('$referrer_id', '$referred_user_id', '$type_esc', '$commission', '$source_amount', '$ref_esc', '$desc_esc')"
    );

    return true;
}

function vtu_referral_user_had_first_deposit($conn, $referred_user_id) {
    vtu_referral_ensure_earnings_log($conn);

    $referred_user_id = (int) $referred_user_id;
    if ($referred_user_id <= 0) {
        return false;
    }

    $q = mysqli_query($conn,
        "SELECT id FROM referral_earnings_log
         WHERE referred_user_id='$referred_user_id'
           AND commission_type IN ('first_deposit', 'first funding')
         LIMIT 1"
    );

    return $q && mysqli_num_rows($q) > 0;
}

function vtu_referral_on_signup($conn, $new_user_id, $referrer_id) {
    $referrer_id = (int) $referrer_id;
    $new_user_id = (int) $new_user_id;

    if ($referrer_id <= 0 || $new_user_id <= 0 || $referrer_id === $new_user_id) {
        return false;
    }

    $bonus = (float) vtu_referral_get_setting($conn, 'referral_signup_bonus', '500');
    if ($bonus <= 0) {
        return false;
    }

    return vtu_referral_credit(
        $conn,
        $referrer_id,
        $new_user_id,
        $bonus,
        'signup',
        0,
        'signup-' . $new_user_id,
        'Signup bonus for new referral'
    );
}

function vtu_referral_count_referrals($conn, $referrer_id) {
    vtu_ensure_referral_schema($conn);

    $referrer_id = (int) $referrer_id;
    if ($referrer_id <= 0) {
        return 0;
    }

    $q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE referred_by='$referrer_id'");
    if ($q && ($row = mysqli_fetch_assoc($q))) {
        return (int) $row['c'];
    }

    return 0;
}

function vtu_referral_milestone_claimed($conn, $referrer_id, $target) {
    vtu_referral_ensure_earnings_log($conn);

    $referrer_id = (int) $referrer_id;
    $target = (int) $target;
    $ref_key = 'milestone-' . $target;
    $ref_esc = mysqli_real_escape_string($conn, $ref_key);

    $q = mysqli_query($conn,
        "SELECT id FROM referral_earnings_log
         WHERE referrer_id='$referrer_id'
           AND commission_type='milestone'
           AND reference='$ref_esc'
         LIMIT 1"
    );

    return $q && mysqli_num_rows($q) > 0;
}

function vtu_referral_check_milestone($conn, $referrer_id, $trigger_user_id = 0) {
    if (!vtu_referral_is_enabled($conn)) {
        return false;
    }

    if (strtolower(vtu_referral_get_setting($conn, 'referral_milestone_enabled', 'on')) !== 'on') {
        return false;
    }

    $referrer_id = (int) $referrer_id;
    $target = (int) vtu_referral_get_setting($conn, 'referral_milestone_count', '5');
    $bonus = (float) vtu_referral_get_setting($conn, 'referral_milestone_bonus', '2000');

    if ($referrer_id <= 0 || $target <= 0 || $bonus <= 0) {
        return false;
    }

    if (vtu_referral_milestone_claimed($conn, $referrer_id, $target)) {
        return false;
    }

    $count = vtu_referral_count_referrals($conn, $referrer_id);
    if ($count < $target) {
        return false;
    }

    $trigger_user_id = (int) $trigger_user_id;

    return vtu_referral_credit(
        $conn,
        $referrer_id,
        $trigger_user_id,
        $bonus,
        'milestone',
        $target,
        'milestone-' . $target,
        'Milestone bonus: ' . $target . ' referrals'
    );
}

function vtu_referral_milestone_progress($conn, $referrer_id) {
    $target = (int) vtu_referral_get_setting($conn, 'referral_milestone_count', '5');
    $bonus = (float) vtu_referral_get_setting($conn, 'referral_milestone_bonus', '2000');
    $enabled = strtolower(vtu_referral_get_setting($conn, 'referral_milestone_enabled', 'on')) === 'on';
    $count = vtu_referral_count_referrals($conn, $referrer_id);
    $claimed = vtu_referral_milestone_claimed($conn, $referrer_id, $target);

    return [
        'enabled' => $enabled && $target > 0 && $bonus > 0,
        'target' => $target,
        'bonus' => $bonus,
        'count' => $count,
        'claimed' => $claimed,
        'percent' => $target > 0 ? min(100, (int) round(($count / $target) * 100)) : 0,
        'remaining' => max(0, $target - $count),
    ];
}

function vtu_referral_on_funding($conn, $user_id, $amount, $reference) {
    $referrer_id = vtu_referral_get_referrer_id($conn, $user_id);
    if ($referrer_id <= 0) {
        return false;
    }

    $amount = (float) $amount;
    if ($amount <= 0) {
        return false;
    }

    $is_first = !vtu_referral_user_had_first_deposit($conn, (int) $user_id);

    if ($is_first) {
        $percent = (float) vtu_referral_get_setting($conn, 'referral_first_deposit_percent', '5');
        $type = 'first_deposit';
        $label = 'First deposit commission';
    } else {
        $percent = (float) vtu_referral_get_setting($conn, 'referral_funding_percent', '2');
        $type = 'funding';
        $label = 'Wallet funding commission';
    }

    if ($percent <= 0) {
        return false;
    }

    $commission = round($amount * $percent / 100, 2);
    if ($commission <= 0) {
        return false;
    }

    return vtu_referral_credit(
        $conn,
        $referrer_id,
        (int) $user_id,
        $commission,
        $type,
        $amount,
        $reference,
        $label . ' (' . $percent . '%)'
    );
}

function vtu_referral_user_had_first_purchase($conn, $referred_user_id) {
    vtu_referral_ensure_earnings_log($conn);

    $referred_user_id = (int) $referred_user_id;
    if ($referred_user_id <= 0) {
        return false;
    }

    $q = mysqli_query($conn,
        "SELECT id FROM referral_earnings_log
         WHERE referred_user_id='$referred_user_id'
           AND commission_type IN ('first_purchase', 'first purchase')
         LIMIT 1"
    );

    return $q && mysqli_num_rows($q) > 0;
}

function vtu_referral_on_purchase($conn, $user_id, $amount, $reference, $service_label = 'purchase') {
    $referrer_id = vtu_referral_get_referrer_id($conn, $user_id);
    if ($referrer_id <= 0) {
        return false;
    }

    $amount = (float) $amount;
    if ($amount <= 0) {
        return false;
    }

    $is_first = !vtu_referral_user_had_first_purchase($conn, (int) $user_id);

    if ($is_first) {
        $percent = (float) vtu_referral_get_setting($conn, 'referral_first_purchase_percent', '5');
        $cap = (float) vtu_referral_get_setting($conn, 'referral_first_purchase_cap', '1000');
        $type = 'first_purchase';
        $label = 'First purchase commission';
    } else {
        $percent = (float) vtu_referral_get_setting($conn, 'referral_purchase_percent', '2');
        $cap = 0;
        $type = 'purchase';
        $label = ucfirst($service_label) . ' commission';
    }

    if ($percent <= 0) {
        return false;
    }

    $commission = round($amount * $percent / 100, 2);
    if ($cap > 0 && $commission > $cap) {
        $commission = $cap;
    }
    if ($commission <= 0) {
        return false;
    }

    $desc = $label . ' (' . $percent . '%)';
    if ($is_first && $cap > 0) {
        $desc .= ', max ' . '₦' . number_format($cap, 0);
    }

    return vtu_referral_credit(
        $conn,
        $referrer_id,
        (int) $user_id,
        $commission,
        $type,
        $amount,
        $reference,
        $desc
    );
}

function vtu_referral_settings_summary($conn) {
    return [
        'enabled' => vtu_referral_is_enabled($conn),
        'signup_bonus' => (float) vtu_referral_get_setting($conn, 'referral_signup_bonus', '500'),
        'first_deposit_percent' => (float) vtu_referral_get_setting($conn, 'referral_first_deposit_percent', '5'),
        'funding_percent' => (float) vtu_referral_get_setting($conn, 'referral_funding_percent', '2'),
        'first_purchase_percent' => (float) vtu_referral_get_setting($conn, 'referral_first_purchase_percent', '5'),
        'first_purchase_cap' => (float) vtu_referral_get_setting($conn, 'referral_first_purchase_cap', '1000'),
        'purchase_percent' => (float) vtu_referral_get_setting($conn, 'referral_purchase_percent', '2'),
        'min_withdrawal' => (float) vtu_referral_get_setting($conn, 'referral_min_withdrawal', '500'),
        'milestone_enabled' => strtolower(vtu_referral_get_setting($conn, 'referral_milestone_enabled', 'on')) === 'on',
        'milestone_count' => (int) vtu_referral_get_setting($conn, 'referral_milestone_count', '5'),
        'milestone_bonus' => (float) vtu_referral_get_setting($conn, 'referral_milestone_bonus', '2000'),
    ];
}

function vtu_referral_earnings_history($conn, $referrer_id, $limit = 30) {
    vtu_referral_ensure_earnings_log($conn);

    $referrer_id = (int) $referrer_id;
    $limit = max(1, min(100, (int) $limit));
    $rows = [];

    $q = mysqli_query($conn,
        "SELECT l.*, u.fullname AS referred_name
         FROM referral_earnings_log l
         LEFT JOIN users u ON u.id = l.referred_user_id
         WHERE l.referrer_id='$referrer_id'
         ORDER BY l.id DESC
         LIMIT $limit"
    );

    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $rows[] = $row;
        }
    }

    return $rows;
}

function vtu_referral_referred_user_status($conn, $referred_user_id) {
    vtu_referral_ensure_earnings_log($conn);

    $referred_user_id = (int) $referred_user_id;
    $status = [
        'registered' => true,
        'first_deposit' => false,
        'first_purchase' => false,
        'signup_paid' => false,
    ];

    $q = mysqli_query($conn,
        "SELECT commission_type FROM referral_earnings_log
         WHERE referred_user_id='$referred_user_id'
           AND commission_type IN ('signup', 'first_deposit', 'first funding', 'first_purchase', 'first purchase')"
    );

    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $type = strtolower($row['commission_type']);
            if ($type === 'signup') {
                $status['signup_paid'] = true;
            }
            if ($type === 'first_deposit' || $type === 'first funding') {
                $status['first_deposit'] = true;
            }
            if ($type === 'first_purchase' || $type === 'first purchase') {
                $status['first_purchase'] = true;
            }
        }
    }

    return $status;
}

function vtu_ensure_deposit_table($conn) {
    mysqli_query($conn,
        "CREATE TABLE IF NOT EXISTS deposit (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            reference VARCHAR(100) DEFAULT NULL,
            account_number VARCHAR(30) DEFAULT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'successful',
            payload TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_deposit_reference (reference)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function vtu_wallet_credit_funding($conn, $user_id, $amount, $description = 'Wallet funding', $external_ref = '') {
    $user_id = (int) $user_id;
    $amount = (float) $amount;

    if ($user_id <= 0 || $amount <= 0) {
        return ['ok' => false, 'message' => 'Invalid credit request'];
    }

    $uq = mysqli_query($conn, "SELECT balance FROM users WHERE id='$user_id' LIMIT 1");
    if (!$uq || !($user = mysqli_fetch_assoc($uq))) {
        return ['ok' => false, 'message' => 'User not found'];
    }

    $before = (float) $user['balance'];
    $after = $before + $amount;

    mysqli_query($conn, "UPDATE users SET balance='$after' WHERE id='$user_id'");

    $trxid = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $external_ref);
    if ($trxid === '') {
        $trxid = 'FND' . date('YmdHis') . rand(1000, 9999);
    }
    $trxid = substr($trxid, 0, 80);
    $trxid_esc = mysqli_real_escape_string($conn, $trxid);
    $desc_esc = mysqli_real_escape_string($conn, $description);

    mysqli_query($conn,
        "INSERT INTO transactions
        (user_id, transaction_id, type, amount, balance_before, balance_after, status, description)
        VALUES
        ('$user_id', '$trxid_esc', 'Wallet Funding', '$amount', '$before', '$after', 'Success', '$desc_esc')"
    );

    vtu_referral_on_funding($conn, $user_id, $amount, $trxid_esc);

    return [
        'ok' => true,
        'message' => 'Wallet credited',
        'transaction_id' => $trxid_esc,
        'balance_after' => $after,
    ];
}

function vtu_process_deposit_webhook($conn, $account_number, $amount, $reference, $status = 'successful') {
    vtu_ensure_deposit_table($conn);

    $status_lower = strtolower((string) $status);
    if (!in_array($status_lower, ['success', 'successful', 'completed', 'paid'], true)) {
        return ['ok' => false, 'message' => 'Payment not successful'];
    }

    $amount = (float) $amount;
    if ($amount <= 0) {
        return ['ok' => false, 'message' => 'Invalid amount'];
    }

    $acct = trim((string) $account_number);
    if ($acct === '') {
        return ['ok' => false, 'message' => 'Missing account number'];
    }

    $acct_esc = mysqli_real_escape_string($conn, $acct);
    $ref_esc = mysqli_real_escape_string($conn, (string) $reference);

    if ($ref_esc !== '') {
        $exists = mysqli_query($conn, "SELECT id FROM deposit WHERE reference='$ref_esc' LIMIT 1");
        if ($exists && mysqli_num_rows($exists) > 0) {
            return ['ok' => true, 'message' => 'Already processed'];
        }
    }

    $uq = mysqli_query($conn, "SELECT id FROM users WHERE account_number='$acct_esc' LIMIT 1");
    if (!$uq || mysqli_num_rows($uq) === 0) {
        return ['ok' => false, 'message' => 'No user for account ' . $acct];
    }

    $user_id = (int) mysqli_fetch_assoc($uq)['id'];

    mysqli_query($conn,
        "INSERT INTO deposit (user_id, amount, reference, account_number, status)
         VALUES ('$user_id', '$amount', '$ref_esc', '$acct_esc', 'successful')"
    );

    $credit = vtu_wallet_credit_funding(
        $conn,
        $user_id,
        $amount,
        'Wallet deposit via virtual account',
        $reference !== '' ? $reference : ('DEP' . date('YmdHis') . $user_id)
    );

    return [
        'ok' => $credit['ok'],
        'message' => $credit['ok'] ? 'Wallet credited' : ($credit['message'] ?? 'Credit failed'),
        'user_id' => $user_id,
        'transaction_id' => $credit['transaction_id'] ?? '',
    ];
}

function vtu_paymentpoint_parse_webhook($payload) {
    if (!is_array($payload)) {
        return null;
    }

    $account = $payload['accountNumber'] ?? $payload['account_number'] ?? '';
    if ($account === '' && !empty($payload['data']['accountNumber'])) {
        $account = $payload['data']['accountNumber'];
    }
    if ($account === '' && !empty($payload['virtualAccount']['accountNumber'])) {
        $account = $payload['virtualAccount']['accountNumber'];
    }

    $amount = $payload['amount'] ?? $payload['amountPaid'] ?? $payload['paidAmount'] ?? 0;
    if (!$amount && !empty($payload['data']['amount'])) {
        $amount = $payload['data']['amount'];
    }

    $reference = $payload['reference'] ?? $payload['transactionReference'] ?? $payload['transactionId'] ?? $payload['paymentReference'] ?? '';
    if ($reference === '' && !empty($payload['data']['reference'])) {
        $reference = $payload['data']['reference'];
    }

    $status = $payload['status'] ?? $payload['paymentStatus'] ?? 'successful';
    if (!empty($payload['data']['status'])) {
        $status = $payload['data']['status'];
    }

    return [
        'account_number' => trim((string) $account),
        'amount' => (float) $amount,
        'reference' => trim((string) $reference),
        'status' => (string) $status,
    ];
}
