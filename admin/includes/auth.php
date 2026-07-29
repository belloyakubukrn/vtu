<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../db.php';

function admin_table_exists($conn) {
    static $exists = null;
    if ($exists === null) {
        $q = mysqli_query($conn, "SHOW TABLES LIKE 'admins'");
        $exists = $q && mysqli_num_rows($q) > 0;
    }
    return $exists;
}

function admin_require_login() {
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit();
    }
}

function admin_user($conn) {
    if (empty($_SESSION['admin_id'])) return null;
    $id = (int) $_SESSION['admin_id'];
    if (admin_table_exists($conn)) {
        $q = mysqli_query($conn, "SELECT * FROM admins WHERE id='$id' LIMIT 1");
        if ($q && mysqli_num_rows($q) > 0) {
            return mysqli_fetch_assoc($q);
        }
    }
    $q = mysqli_query($conn, "SELECT * FROM users WHERE id='$id' LIMIT 1");
    return $q ? mysqli_fetch_assoc($q) : null;
}

function admin_initials($name) {
    $name = trim($name);
    if ($name === '') return 'A';
    $parts = explode(' ', $name);
    if (count($parts) > 1) {
        return strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
    }
    return strtoupper(substr($name, 0, 2));
}

function admin_try_login($conn, $email, $password) {
    $email = mysqli_real_escape_string($conn, trim($email));

    if (admin_table_exists($conn)) {
        $q = mysqli_query($conn, "SELECT * FROM admins WHERE email='$email' OR username='$email' LIMIT 1");
        if ($q && mysqli_num_rows($q) > 0) {
            $admin = mysqli_fetch_assoc($q);
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['fullname'] ?? $admin['username'];
                $_SESSION['admin_email'] = $admin['email'];
                return true;
            }
        }
    }

    $col = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'role'");
    if ($col && mysqli_num_rows($col) > 0) {
        $q = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' AND role='admin' LIMIT 1");
        if ($q && mysqli_num_rows($q) > 0) {
            $user = mysqli_fetch_assoc($q);
            if (password_verify($password, $user['password'])) {
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_name'] = $user['fullname'];
                $_SESSION['admin_email'] = $user['email'];
                return true;
            }
        }
    }

    return false;
}

function admin_get_stats($conn) {
    $stats = [
        'users' => 0,
        'transactions' => 0,
        'today_trx' => 0,
        'success_trx' => 0,
        'pending_trx' => 0,
        'failed_trx' => 0,
        'total_volume' => 0,
        'today_volume' => 0,
        'total_balance' => 0,
        'active_users' => 0,
        'month_trx' => 0,
        'suspended_users' => 0,
    ];

    $q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users");
    if ($q) $stats['users'] = (int) mysqli_fetch_assoc($q)['c'];

    $q = mysqli_query($conn,
        "SELECT COUNT(*) AS total,
            SUM(LOWER(status) IN ('success','successful')) AS success_count,
            SUM(LOWER(status)='pending') AS pending_count,
            SUM(LOWER(status) IN ('failed','fail')) AS failed_count,
            COALESCE(SUM(CASE WHEN LOWER(status) IN ('success','successful') THEN amount ELSE 0 END), 0) AS volume
         FROM transactions"
    );
    if ($q) {
        $r = mysqli_fetch_assoc($q);
        $stats['transactions'] = (int) $r['total'];
        $stats['success_trx'] = (int) $r['success_count'];
        $stats['pending_trx'] = (int) $r['pending_count'];
        $stats['failed_trx'] = (int) $r['failed_count'];
        $stats['total_volume'] = (float) $r['volume'];
    }

    $q = mysqli_query($conn,
        "SELECT COUNT(*) AS c,
            COALESCE(SUM(CASE WHEN LOWER(status) IN ('success','successful') THEN amount ELSE 0 END), 0) AS vol
         FROM transactions WHERE DATE(created_at) = CURDATE()"
    );
    if ($q) {
        $r = mysqli_fetch_assoc($q);
        $stats['today_trx'] = (int) $r['c'];
        $stats['today_volume'] = (float) $r['vol'];
    }

    $q = mysqli_query($conn, "SELECT COALESCE(SUM(balance), 0) AS bal FROM users");
    if ($q) $stats['total_balance'] = (float) mysqli_fetch_assoc($q)['bal'];

    require_once __DIR__ . '/user-admin-helper.php';
    $stats['active_users'] = admin_count_users_by_filter($conn, 'active');
    $month_stats = admin_month_transaction_stats($conn);
    $stats['month_trx'] = $month_stats['trx_count'];
    $stats['suspended_users'] = admin_count_users_by_filter($conn, 'suspended');

    return $stats;
}

function admin_chart_data($conn, $days = 7) {
    $data = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $label = date('D', strtotime($date));
        $q = mysqli_query($conn,
            "SELECT COUNT(*) AS c,
                COALESCE(SUM(CASE WHEN LOWER(status) IN ('success','successful') THEN amount ELSE 0 END), 0) AS vol
             FROM transactions WHERE DATE(created_at) = '$date'"
        );
        $r = mysqli_fetch_assoc($q);
        $data[] = [
            'label' => $label,
            'count' => (int) $r['c'],
            'volume' => (float) $r['vol'],
        ];
    }
    return $data;
}

function admin_service_breakdown($conn) {
    $q = mysqli_query($conn,
        "SELECT type, COUNT(*) AS cnt,
            COALESCE(SUM(CASE WHEN LOWER(status) IN ('success','successful') THEN amount ELSE 0 END), 0) AS vol
         FROM transactions GROUP BY type ORDER BY vol DESC LIMIT 8"
    );
    $rows = [];
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }
    return $rows;
}
