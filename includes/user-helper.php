<?php

function vtu_user_column_exists($conn, $column, $force_refresh = false) {
    static $cache = [];
    if ($force_refresh) {
        unset($cache[$column]);
    }
    if (!isset($cache[$column])) {
        $col = mysqli_real_escape_string($conn, $column);
        $q = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE '$col'");
        $cache[$column] = $q && mysqli_num_rows($q) > 0;
    }
    return $cache[$column];
}

function vtu_user_column_cache_refresh($conn, $column) {
    vtu_user_column_exists($conn, $column, true);
}

function vtu_normalize_phone($phone) {
    $digits = preg_replace('/\D/', '', (string) $phone);
    if ($digits === '') {
        return '';
    }
    if (strlen($digits) === 13 && substr($digits, 0, 3) === '234') {
        $digits = '0' . substr($digits, 3);
    }
    if (strlen($digits) === 10) {
        $digits = '0' . $digits;
    }
    return $digits;
}

function vtu_ensure_referral_schema($conn) {
    static $done = false;
    if ($done) {
        return;
    }

    if (!vtu_user_column_exists($conn, 'referred_by')) {
        mysqli_query($conn, "ALTER TABLE users ADD referred_by INT NULL DEFAULT NULL");
        vtu_user_column_cache_refresh($conn, 'referred_by');
    }
    if (!vtu_user_column_exists($conn, 'referral_code')) {
        mysqli_query($conn, "ALTER TABLE users ADD referral_code VARCHAR(20) NULL DEFAULT NULL");
        vtu_user_column_cache_refresh($conn, 'referral_code');
    }
    if (!vtu_user_column_exists($conn, 'referral_balance')) {
        mysqli_query($conn, "ALTER TABLE users ADD referral_balance DECIMAL(12,2) NOT NULL DEFAULT 0");
        vtu_user_column_cache_refresh($conn, 'referral_balance');
    }
    if (!vtu_user_column_exists($conn, 'referral_earnings')) {
        mysqli_query($conn, "ALTER TABLE users ADD referral_earnings DECIMAL(12,2) NOT NULL DEFAULT 0");
        vtu_user_column_cache_refresh($conn, 'referral_earnings');
    }
    if (!vtu_user_column_exists($conn, 'referral_withdrawn')) {
        mysqli_query($conn, "ALTER TABLE users ADD referral_withdrawn DECIMAL(12,2) NOT NULL DEFAULT 0");
        vtu_user_column_cache_refresh($conn, 'referral_withdrawn');
    }

    vtu_sync_referral_codes($conn);
    $done = true;
}

function vtu_sync_referral_codes($conn) {
    if (!vtu_user_column_exists($conn, 'referral_code')) {
        return;
    }

    $q = mysqli_query($conn, "SELECT id, phone, referral_code FROM users WHERE phone IS NOT NULL AND phone != ''");
    if (!$q) {
        return;
    }

    while ($row = mysqli_fetch_assoc($q)) {
        $phone_code = vtu_normalize_phone($row['phone']);
        if ($phone_code === '') {
            continue;
        }
        $current = vtu_normalize_phone($row['referral_code'] ?? '');
        if ($current === $phone_code) {
            continue;
        }
        $id = (int) $row['id'];
        $code_esc = mysqli_real_escape_string($conn, $phone_code);
        mysqli_query($conn, "UPDATE users SET referral_code='$code_esc' WHERE id='$id'");
    }
}

function vtu_get_referral_code($user) {
    $phone = vtu_normalize_phone($user['phone'] ?? '');
    if ($phone !== '') {
        return $phone;
    }
    if (!empty($user['referral_code'])) {
        return vtu_normalize_phone($user['referral_code']);
    }
    return '';
}

function vtu_find_referrer_by_code($conn, $code) {
    vtu_ensure_referral_schema($conn);

    $normalized = vtu_normalize_phone($code);
    if ($normalized === '') {
        return null;
    }

    $esc = mysqli_real_escape_string($conn, $normalized);
    $q = mysqli_query($conn,
        "SELECT id, phone, fullname FROM users
         WHERE phone='$esc' OR referral_code='$esc'
         LIMIT 1"
    );

    if ($q && mysqli_num_rows($q) > 0) {
        return mysqli_fetch_assoc($q);
    }

    return null;
}

function vtu_referral_link($user) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    $code = vtu_get_referral_code($user);
    return $protocol . '://' . $host . ($dir ? $dir : '') . '/register.php?ref=' . urlencode($code);
}

function vtu_user_initials($fullname) {
    $initials = strtoupper(substr(trim($fullname), 0, 1));
    if (strpos(trim($fullname), ' ') !== false) {
        $parts = explode(' ', trim($fullname));
        $initials = strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
    }
    return $initials;
}

function vtu_alert_type($message) {
    if (empty($message)) return '';
    $lower = strtolower($message);
    if (strpos($lower, 'success') !== false) return 'success';
    if (strpos($lower, 'fail') !== false || strpos($lower, 'invalid') !== false || strpos($lower, 'incorrect') !== false) return 'error';
    return 'info';
}

function vtu_verify_pin($pin, $stored_pin) {
    if (password_get_info($stored_pin)['algo'] !== 0) {
        return password_verify($pin, $stored_pin);
    }
    return $pin === $stored_pin;
}

function vtu_user_field($user, $field, $default = 0) {
    return isset($user[$field]) ? $user[$field] : $default;
}

function vtu_ensure_user_activity_schema($conn) {
    static $done = false;
    if ($done) {
        return;
    }

    if (!vtu_user_column_exists($conn, 'account_status')) {
        mysqli_query($conn, "ALTER TABLE users ADD account_status VARCHAR(20) NOT NULL DEFAULT 'active'");
        vtu_user_column_cache_refresh($conn, 'account_status');
    }
    if (!vtu_user_column_exists($conn, 'last_login_at')) {
        mysqli_query($conn, "ALTER TABLE users ADD last_login_at DATETIME NULL DEFAULT NULL");
        vtu_user_column_cache_refresh($conn, 'last_login_at');
    }
    if (!vtu_user_column_exists($conn, 'last_active_at')) {
        mysqli_query($conn, "ALTER TABLE users ADD last_active_at DATETIME NULL DEFAULT NULL");
        vtu_user_column_cache_refresh($conn, 'last_active_at');
    }

    $done = true;
}

function vtu_user_account_status($user) {
    $status = strtolower(trim((string) ($user['account_status'] ?? 'active')));
    return $status === 'suspended' ? 'suspended' : 'active';
}

function vtu_user_login_allowed($user) {
    return vtu_user_account_status($user) === 'active';
}

function vtu_user_record_login($conn, $user_id) {
    vtu_ensure_user_activity_schema($conn);

    $user_id = (int) $user_id;
    if ($user_id <= 0) {
        return;
    }

    $now = date('Y-m-d H:i:s');
    mysqli_query($conn,
        "UPDATE users SET last_login_at='$now', last_active_at='$now' WHERE id='$user_id'"
    );
}

function vtu_user_touch_activity($conn, $user_id) {
    vtu_ensure_user_activity_schema($conn);

    $user_id = (int) $user_id;
    if ($user_id <= 0) {
        return;
    }

    if (!empty($_SESSION['activity_touch_at']) && (time() - (int) $_SESSION['activity_touch_at']) < 300) {
        return;
    }

    $_SESSION['activity_touch_at'] = time();
    $now = date('Y-m-d H:i:s');
    mysqli_query($conn, "UPDATE users SET last_active_at='$now' WHERE id='$user_id'");
}
