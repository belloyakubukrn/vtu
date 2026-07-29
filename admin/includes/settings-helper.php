<?php

function admin_system_settings_pages() {
    return [
        'user-levels.php',
        'general-settings.php',
        'email-settings.php',
        'sms-settings.php',
        'push-notifications.php',
        'push-templates.php',
        'push-broadcast.php',
        'payment-settings.php',
        'data-rollover.php',
        'system-updates.php',
        'referral-settings.php',
        'referral-help-guide.php',
    ];
}

function admin_settings_esc($conn, $value) {
    return mysqli_real_escape_string($conn, (string) $value);
}

function admin_save_settings($conn, array $fields) {
    foreach ($fields as $key => $value) {
        admin_set_setting($conn, $key, (string) $value);
    }
}

function admin_load_settings($conn, array $defaults) {
    $out = [];
    foreach ($defaults as $key => $default) {
        $out[$key] = admin_get_setting($conn, $key, $default);
    }
    return $out;
}

function admin_ensure_user_levels_table($conn) {
    mysqli_query($conn,
        "CREATE TABLE IF NOT EXISTS user_levels (
            id INT AUTO_INCREMENT PRIMARY KEY,
            level_name VARCHAR(100) NOT NULL,
            level_key VARCHAR(50) NOT NULL UNIQUE,
            discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            min_funding DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            description VARCHAR(255) DEFAULT '',
            sort_order INT NOT NULL DEFAULT 0,
            status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM user_levels");
    if ($q && (int) mysqli_fetch_assoc($q)['c'] === 0) {
        $levels = [
            ['Normal', 'normal', 0, 0, 'Default user level', 1],
            ['VIP', 'vip', 2, 50000, 'VIP users get 2% discount', 2],
            ['Agent', 'agent', 5, 100000, 'Agent reseller level', 3],
            ['Super Agent', 'super_agent', 8, 250000, 'Top reseller level', 4],
        ];
        foreach ($levels as $l) {
            $n = admin_settings_esc($conn, $l[0]);
            $k = admin_settings_esc($conn, $l[1]);
            $d = admin_settings_esc($conn, $l[4]);
            mysqli_query($conn,
                "INSERT INTO user_levels (level_name, level_key, discount_percent, min_funding, description, sort_order)
                 VALUES ('$n', '$k', '{$l[2]}', '{$l[3]}', '$d', '{$l[5]}')"
            );
        }
    }
}

function admin_fetch_user_levels($conn) {
    admin_ensure_user_levels_table($conn);
    $rows = [];
    $q = mysqli_query($conn, "SELECT * FROM user_levels ORDER BY sort_order ASC, level_name ASC");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function admin_get_user_level($conn, $id) {
    $id = (int) $id;
    $q = mysqli_query($conn, "SELECT * FROM user_levels WHERE id='$id' LIMIT 1");
    return ($q && mysqli_num_rows($q) > 0) ? mysqli_fetch_assoc($q) : null;
}

function admin_save_user_level($conn, array $data, $id = 0) {
    admin_ensure_user_levels_table($conn);
    $id = (int) $id;
    $name = trim($data['level_name'] ?? '');
    $key = trim($data['level_key'] ?? '');
    $discount = max(0, min(100, (float) ($data['discount_percent'] ?? 0)));
    $min = max(0, (float) ($data['min_funding'] ?? 0));
    $desc = trim($data['description'] ?? '');
    $sort = (int) ($data['sort_order'] ?? 0);
    $status = in_array($data['status'] ?? 'Active', ['Active', 'Inactive'], true) ? $data['status'] : 'Active';

    if ($name === '' || $key === '') {
        return ['ok' => false, 'message' => 'Level name and key are required.'];
    }

    $n = admin_settings_esc($conn, $name);
    $k = admin_settings_esc($conn, $key);
    $d = admin_settings_esc($conn, $desc);
    $st = admin_settings_esc($conn, $status);

    $dup = mysqli_query($conn,
        "SELECT id FROM user_levels WHERE level_key='$k'" . ($id > 0 ? " AND id!='$id'" : '') . " LIMIT 1"
    );
    if ($dup && mysqli_num_rows($dup) > 0) {
        return ['ok' => false, 'message' => 'Level key already exists.'];
    }

    if ($id > 0) {
        $ok = mysqli_query($conn,
            "UPDATE user_levels SET level_name='$n', level_key='$k', discount_percent='$discount',
             min_funding='$min', description='$d', sort_order='$sort', status='$st' WHERE id='$id'"
        );
    } else {
        $ok = mysqli_query($conn,
            "INSERT INTO user_levels (level_name, level_key, discount_percent, min_funding, description, sort_order, status)
             VALUES ('$n', '$k', '$discount', '$min', '$d', '$sort', '$st')"
        );
    }

    return $ok
        ? ['ok' => true, 'message' => $id > 0 ? 'User level updated.' : 'User level added.']
        : ['ok' => false, 'message' => 'Failed to save user level.'];
}

function admin_delete_user_level($conn, $id) {
    $id = (int) $id;
    $ok = mysqli_query($conn, "DELETE FROM user_levels WHERE id='$id'");
    return $ok
        ? ['ok' => true, 'message' => 'User level deleted.']
        : ['ok' => false, 'message' => 'Failed to delete user level.'];
}

function admin_ensure_push_templates_table($conn) {
    mysqli_query($conn,
        "CREATE TABLE IF NOT EXISTS push_templates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            template_name VARCHAR(100) NOT NULL,
            template_key VARCHAR(50) NOT NULL UNIQUE,
            title VARCHAR(200) NOT NULL,
            body TEXT NOT NULL,
            status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM push_templates");
    if ($q && (int) mysqli_fetch_assoc($q)['c'] === 0) {
        $templates = [
            ['Wallet Funded', 'wallet_funded', 'Wallet Credited', 'Your wallet has been credited with ₦{amount}. New balance: ₦{balance}.'],
            ['Purchase Success', 'purchase_success', 'Transaction Successful', 'Your {service} purchase was successful. Ref: {ref}'],
            ['Purchase Failed', 'purchase_failed', 'Transaction Failed', 'Your {service} purchase failed. Amount refunded to wallet.'],
        ];
        foreach ($templates as $t) {
            $n = admin_settings_esc($conn, $t[0]);
            $k = admin_settings_esc($conn, $t[1]);
            $ti = admin_settings_esc($conn, $t[2]);
            $b = admin_settings_esc($conn, $t[3]);
            mysqli_query($conn,
                "INSERT INTO push_templates (template_name, template_key, title, body)
                 VALUES ('$n', '$k', '$ti', '$b')"
            );
        }
    }
}

function admin_fetch_push_templates($conn) {
    admin_ensure_push_templates_table($conn);
    $rows = [];
    $q = mysqli_query($conn, "SELECT * FROM push_templates ORDER BY template_name ASC");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function admin_save_push_template($conn, array $data, $id = 0) {
    admin_ensure_push_templates_table($conn);
    $id = (int) $id;
    $name = trim($data['template_name'] ?? '');
    $key = trim($data['template_key'] ?? '');
    $title = trim($data['title'] ?? '');
    $body = trim($data['body'] ?? '');
    $status = in_array($data['status'] ?? 'Active', ['Active', 'Inactive'], true) ? $data['status'] : 'Active';

    if ($name === '' || $key === '' || $title === '' || $body === '') {
        return ['ok' => false, 'message' => 'All template fields are required.'];
    }

    $n = admin_settings_esc($conn, $name);
    $k = admin_settings_esc($conn, $key);
    $ti = admin_settings_esc($conn, $title);
    $b = admin_settings_esc($conn, $body);
    $st = admin_settings_esc($conn, $status);

    $dup = mysqli_query($conn,
        "SELECT id FROM push_templates WHERE template_key='$k'" . ($id > 0 ? " AND id!='$id'" : '') . " LIMIT 1"
    );
    if ($dup && mysqli_num_rows($dup) > 0) {
        return ['ok' => false, 'message' => 'Template key already exists.'];
    }

    if ($id > 0) {
        $ok = mysqli_query($conn,
            "UPDATE push_templates SET template_name='$n', template_key='$k', title='$ti', body='$b', status='$st' WHERE id='$id'"
        );
    } else {
        $ok = mysqli_query($conn,
            "INSERT INTO push_templates (template_name, template_key, title, body, status)
             VALUES ('$n', '$k', '$ti', '$b', '$st')"
        );
    }

    return $ok
        ? ['ok' => true, 'message' => $id > 0 ? 'Template updated.' : 'Template added.']
        : ['ok' => false, 'message' => 'Failed to save template.'];
}

function admin_delete_push_template($conn, $id) {
    $id = (int) $id;
    $ok = mysqli_query($conn, "DELETE FROM push_templates WHERE id='$id'");
    return $ok
        ? ['ok' => true, 'message' => 'Template deleted.']
        : ['ok' => false, 'message' => 'Failed to delete template.'];
}

function admin_ensure_push_broadcasts_table($conn) {
    mysqli_query($conn,
        "CREATE TABLE IF NOT EXISTS push_broadcasts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            message TEXT NOT NULL,
            audience VARCHAR(50) NOT NULL DEFAULT 'all',
            template_id INT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'sent',
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function admin_system_info($conn) {
    return [
        'php' => PHP_VERSION,
        'app' => 'MYVTU',
        'version' => admin_get_setting($conn, 'app_version', '1.0.0'),
    ];
}
