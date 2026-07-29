<?php

function admin_data_esc($conn, $value) {
    return mysqli_real_escape_string($conn, (string) $value);
}

function admin_data_default_networks() {
    return [
        'MTN' => [
            'label' => 'MTN',
            'logo'  => 'assets/images/networks/mtn.svg',
            'color' => '#FFCC00',
            'prefixes' => ['0803','0806','0703','0706','0813','0816','0810','0814','0903','0906','0913','0916'],
            'api_network_id' => 1,
        ],
        'Airtel' => [
            'label' => 'Airtel',
            'logo'  => 'assets/images/networks/airtel.svg',
            'color' => '#ED1C24',
            'prefixes' => ['0802','0808','0708','0812','0701','0902','0907','0901','0912'],
            'api_network_id' => 4,
        ],
        'Glo' => [
            'label' => 'Glo',
            'logo'  => 'assets/images/networks/glo.svg',
            'color' => '#006847',
            'prefixes' => ['0805','0807','0705','0815','0811','0905','0915'],
            'api_network_id' => 2,
        ],
        '9mobile' => [
            'label' => '9mobile',
            'logo'  => 'assets/images/networks/9mobile.svg',
            'color' => '#006E51',
            'prefixes' => ['0809','0817','0818','0909','0908'],
            'api_network_id' => 3,
        ],
    ];
}

function admin_ensure_data_tables($conn) {
    mysqli_query($conn,
        "CREATE TABLE IF NOT EXISTS data_networks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            network_key VARCHAR(50) NOT NULL UNIQUE,
            label VARCHAR(100) NOT NULL,
            logo VARCHAR(255) DEFAULT '',
            color VARCHAR(20) DEFAULT '#003291',
            prefixes TEXT,
            api_network_id INT DEFAULT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    mysqli_query($conn,
        "CREATE TABLE IF NOT EXISTS data_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            network_key VARCHAR(50) NOT NULL,
            name VARCHAR(100) NOT NULL,
            description VARCHAR(255) DEFAULT '',
            sort_order INT NOT NULL DEFAULT 0,
            status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_network_category (network_key, name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM data_networks");
    $count = $q ? (int) mysqli_fetch_assoc($q)['c'] : 0;
    if ($count === 0) {
        admin_seed_data_networks($conn);
    }

    $cq = mysqli_query($conn, "SELECT COUNT(*) AS c FROM data_categories");
    $cat_count = $cq ? (int) mysqli_fetch_assoc($cq)['c'] : 0;
    if ($cat_count === 0) {
        admin_seed_data_categories($conn);
    }
}

function admin_seed_data_categories($conn) {
    $q = mysqli_query($conn,
        "SELECT DISTINCT network, category FROM data_plans
         WHERE network IS NOT NULL AND network != '' AND category IS NOT NULL AND category != ''"
    );
    if (!$q) return;

    $order = 0;
    while ($row = mysqli_fetch_assoc($q)) {
        $order++;
        $n = admin_data_esc($conn, $row['network']);
        $c = admin_data_esc($conn, $row['category']);
        mysqli_query($conn,
            "INSERT IGNORE INTO data_categories (network_key, name, sort_order, status)
             VALUES ('$n', '$c', '$order', 'Active')"
        );
    }
}

function admin_seed_data_networks($conn) {
    $order = 0;
    foreach (admin_data_default_networks() as $key => $net) {
        $order++;
        $k = admin_data_esc($conn, $key);
        $label = admin_data_esc($conn, $net['label']);
        $logo = admin_data_esc($conn, $net['logo']);
        $color = admin_data_esc($conn, $net['color']);
        $prefixes = admin_data_esc($conn, json_encode($net['prefixes']));
        $api_id = (int) ($net['api_network_id'] ?? 0);
        mysqli_query($conn,
            "INSERT IGNORE INTO data_networks
            (network_key, label, logo, color, prefixes, api_network_id, sort_order, status)
            VALUES ('$k', '$label', '$logo', '$color', '$prefixes', $api_id, $order, 'Active')"
        );
    }
}

function admin_networks_from_db($conn) {
    admin_ensure_data_tables($conn);
    $rows = [];
    $q = mysqli_query($conn,
        "SELECT * FROM data_networks ORDER BY sort_order ASC, label ASC"
    );
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function admin_networks_map($conn) {
    $map = [];
    foreach (admin_networks_from_db($conn) as $row) {
        $prefixes = json_decode($row['prefixes'] ?? '[]', true);
        if (!is_array($prefixes)) {
            $prefixes = [];
        }
        $map[$row['network_key']] = [
            'id' => (int) $row['id'],
            'label' => $row['label'],
            'logo' => $row['logo'],
            'color' => $row['color'],
            'prefixes' => $prefixes,
            'api_network_id' => (int) ($row['api_network_id'] ?? 0),
            'sort_order' => (int) $row['sort_order'],
            'status' => $row['status'],
        ];
    }
    return $map;
}

function admin_fetch_networks($conn, array $opts = []) {
    admin_ensure_data_tables($conn);
    $search = trim($opts['search'] ?? '');
    $status = trim($opts['status'] ?? '');

    $where = ['1=1'];
    if ($search !== '') {
        $s = admin_data_esc($conn, $search);
        $where[] = "(network_key LIKE '%$s%' OR label LIKE '%$s%')";
    }
    if ($status !== '') {
        $st = admin_data_esc($conn, $status);
        $where[] = "status='$st'";
    }

    $sql = "SELECT n.*,
            (SELECT COUNT(*) FROM data_plans p WHERE p.network = n.network_key) AS plan_count,
            (SELECT COUNT(*) FROM data_categories c WHERE c.network_key = n.network_key) AS category_count
            FROM data_networks n
            WHERE " . implode(' AND ', $where) . "
            ORDER BY n.sort_order ASC, n.label ASC";

    $rows = [];
    $q = mysqli_query($conn, $sql);
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function admin_get_network($conn, $id) {
    $id = (int) $id;
    $q = mysqli_query($conn, "SELECT * FROM data_networks WHERE id='$id' LIMIT 1");
    return ($q && mysqli_num_rows($q) > 0) ? mysqli_fetch_assoc($q) : null;
}

function admin_save_network($conn, array $data, $id = 0) {
    admin_ensure_data_tables($conn);
    $id = (int) $id;

    $key = trim($data['network_key'] ?? '');
    $label = trim($data['label'] ?? '');
    $logo = trim($data['logo'] ?? '');
    $color = trim($data['color'] ?? '#003291');
    $prefixes_raw = trim($data['prefixes'] ?? '');
    $api_id = (int) ($data['api_network_id'] ?? 0);
    $sort = (int) ($data['sort_order'] ?? 0);
    $status = in_array($data['status'] ?? 'Active', ['Active', 'Inactive'], true)
        ? $data['status'] : 'Active';

    if ($key === '' || $label === '') {
        return ['ok' => false, 'message' => 'Network key and label are required.'];
    }

    $prefixes = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $prefixes_raw))));
    if (empty($prefixes)) {
        return ['ok' => false, 'message' => 'Enter at least one phone prefix.'];
    }

    $k = admin_data_esc($conn, $key);
    $l = admin_data_esc($conn, $label);
    $lo = admin_data_esc($conn, $logo);
    $co = admin_data_esc($conn, $color);
    $pr = admin_data_esc($conn, json_encode($prefixes));
    $st = admin_data_esc($conn, $status);

    $dup = mysqli_query($conn,
        "SELECT id FROM data_networks WHERE network_key='$k'" . ($id > 0 ? " AND id!='$id'" : '') . " LIMIT 1"
    );
    if ($dup && mysqli_num_rows($dup) > 0) {
        return ['ok' => false, 'message' => 'Network key already exists.'];
    }

    if ($id > 0) {
        $old = admin_get_network($conn, $id);
        if (!$old) {
            return ['ok' => false, 'message' => 'Network not found.'];
        }
        $ok = mysqli_query($conn,
            "UPDATE data_networks SET
                network_key='$k', label='$l', logo='$lo', color='$co',
                prefixes='$pr', api_network_id='$api_id', sort_order='$sort', status='$st'
             WHERE id='$id'"
        );
        if ($ok && $old['network_key'] !== $key) {
            $old_key = admin_data_esc($conn, $old['network_key']);
            mysqli_query($conn, "UPDATE data_plans SET network='$k' WHERE network='$old_key'");
            mysqli_query($conn, "UPDATE data_categories SET network_key='$k' WHERE network_key='$old_key'");
        }
    } else {
        $ok = mysqli_query($conn,
            "INSERT INTO data_networks
            (network_key, label, logo, color, prefixes, api_network_id, sort_order, status)
            VALUES ('$k', '$l', '$lo', '$co', '$pr', '$api_id', '$sort', '$st')"
        );
    }

    return $ok
        ? ['ok' => true, 'message' => $id > 0 ? 'Network updated successfully.' : 'Network added successfully.']
        : ['ok' => false, 'message' => 'Failed to save network.'];
}

function admin_delete_network($conn, $id) {
    $id = (int) $id;
    $net = admin_get_network($conn, $id);
    if (!$net) {
        return ['ok' => false, 'message' => 'Network not found.'];
    }

    $key = admin_data_esc($conn, $net['network_key']);
    $pq = mysqli_query($conn, "SELECT COUNT(*) AS c FROM data_plans WHERE network='$key'");
    $plan_count = $pq ? (int) mysqli_fetch_assoc($pq)['c'] : 0;
    if ($plan_count > 0) {
        return ['ok' => false, 'message' => "Cannot delete: $plan_count plan(s) still use this network."];
    }

    mysqli_query($conn, "DELETE FROM data_categories WHERE network_key='$key'");
    $ok = mysqli_query($conn, "DELETE FROM data_networks WHERE id='$id'");
    return $ok
        ? ['ok' => true, 'message' => 'Network deleted successfully.']
        : ['ok' => false, 'message' => 'Failed to delete network.'];
}

function admin_fetch_categories($conn, array $opts = []) {
    admin_ensure_data_tables($conn);
    $search = trim($opts['search'] ?? '');
    $network = trim($opts['network'] ?? '');
    $status = trim($opts['status'] ?? '');

    $where = ['1=1'];
    if ($search !== '') {
        $s = admin_data_esc($conn, $search);
        $where[] = "(c.name LIKE '%$s%' OR c.description LIKE '%$s%' OR c.network_key LIKE '%$s%')";
    }
    if ($network !== '') {
        $n = admin_data_esc($conn, $network);
        $where[] = "c.network_key='$n'";
    }
    if ($status !== '') {
        $st = admin_data_esc($conn, $status);
        $where[] = "c.status='$st'";
    }

    $rows = [];
    $q = mysqli_query($conn,
        "SELECT c.*,
            (SELECT COUNT(*) FROM data_plans p
             WHERE p.network = c.network_key AND p.category = c.name) AS plan_count
         FROM data_categories c
         WHERE " . implode(' AND ', $where) . "
         ORDER BY c.network_key ASC, c.sort_order ASC, c.name ASC"
    );
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function admin_get_category($conn, $id) {
    $id = (int) $id;
    $q = mysqli_query($conn, "SELECT * FROM data_categories WHERE id='$id' LIMIT 1");
    return ($q && mysqli_num_rows($q) > 0) ? mysqli_fetch_assoc($q) : null;
}

function admin_save_category($conn, array $data, $id = 0) {
    admin_ensure_data_tables($conn);
    $id = (int) $id;

    $network = trim($data['network_key'] ?? '');
    $name = trim($data['name'] ?? '');
    $description = trim($data['description'] ?? '');
    $sort = (int) ($data['sort_order'] ?? 0);
    $status = in_array($data['status'] ?? 'Active', ['Active', 'Inactive'], true)
        ? $data['status'] : 'Active';

    if ($network === '' || $name === '') {
        return ['ok' => false, 'message' => 'Network and category name are required.'];
    }

    $n = admin_data_esc($conn, $network);
    $nm = admin_data_esc($conn, $name);
    $desc = admin_data_esc($conn, $description);
    $st = admin_data_esc($conn, $status);

    $nq = mysqli_query($conn, "SELECT id FROM data_networks WHERE network_key='$n' LIMIT 1");
    if (!$nq || mysqli_num_rows($nq) === 0) {
        return ['ok' => false, 'message' => 'Selected network does not exist.'];
    }

    $dup = mysqli_query($conn,
        "SELECT id FROM data_categories WHERE network_key='$n' AND name='$nm'"
        . ($id > 0 ? " AND id!='$id'" : '') . " LIMIT 1"
    );
    if ($dup && mysqli_num_rows($dup) > 0) {
        return ['ok' => false, 'message' => 'This category already exists for the network.'];
    }

    if ($id > 0) {
        $old = admin_get_category($conn, $id);
        if (!$old) {
            return ['ok' => false, 'message' => 'Category not found.'];
        }
        $ok = mysqli_query($conn,
            "UPDATE data_categories SET
                network_key='$n', name='$nm', description='$desc', sort_order='$sort', status='$st'
             WHERE id='$id'"
        );
        if ($ok && ($old['network_key'] !== $network || $old['name'] !== $name)) {
            $old_n = admin_data_esc($conn, $old['network_key']);
            $old_nm = admin_data_esc($conn, $old['name']);
            mysqli_query($conn,
                "UPDATE data_plans SET network='$n', category='$nm'
                 WHERE network='$old_n' AND category='$old_nm'"
            );
        }
    } else {
        $ok = mysqli_query($conn,
            "INSERT INTO data_categories (network_key, name, description, sort_order, status)
             VALUES ('$n', '$nm', '$desc', '$sort', '$st')"
        );
    }

    return $ok
        ? ['ok' => true, 'message' => $id > 0 ? 'Category updated successfully.' : 'Category added successfully.']
        : ['ok' => false, 'message' => 'Failed to save category.'];
}

function admin_delete_category($conn, $id) {
    $id = (int) $id;
    $cat = admin_get_category($conn, $id);
    if (!$cat) {
        return ['ok' => false, 'message' => 'Category not found.'];
    }

    $n = admin_data_esc($conn, $cat['network_key']);
    $nm = admin_data_esc($conn, $cat['name']);
    $pq = mysqli_query($conn, "SELECT COUNT(*) AS c FROM data_plans WHERE network='$n' AND category='$nm'");
    $plan_count = $pq ? (int) mysqli_fetch_assoc($pq)['c'] : 0;
    if ($plan_count > 0) {
        return ['ok' => false, 'message' => "Cannot delete: $plan_count plan(s) use this category."];
    }

    $ok = mysqli_query($conn, "DELETE FROM data_categories WHERE id='$id'");
    return $ok
        ? ['ok' => true, 'message' => 'Category deleted successfully.']
        : ['ok' => false, 'message' => 'Failed to delete category.'];
}

function admin_fetch_plans($conn, array $opts = []) {
    $search = trim($opts['search'] ?? '');
    $network = trim($opts['network'] ?? '');
    $category = trim($opts['category'] ?? '');
    $status = trim($opts['status'] ?? '');
    $page = max(1, (int) ($opts['page'] ?? 1));
    $per_page = max(1, min(100, (int) ($opts['per_page'] ?? 20)));
    $offset = ($page - 1) * $per_page;

    $where = ['1=1'];
    if ($search !== '') {
        $s = admin_data_esc($conn, $search);
        $where[] = "(network LIKE '%$s%' OR category LIKE '%$s%' OR plan_name LIKE '%$s%'
            OR validity LIKE '%$s%' OR api_plan_id LIKE '%$s%')";
    }
    if ($network !== '') {
        $n = admin_data_esc($conn, $network);
        $where[] = "network='$n'";
    }
    if ($category !== '') {
        $c = admin_data_esc($conn, $category);
        $where[] = "category='$c'";
    }
    if ($status !== '') {
        $st = admin_data_esc($conn, $status);
        $where[] = "status='$st'";
    }

    $where_sql = implode(' AND ', $where);

    $count_q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM data_plans WHERE $where_sql");
    $total = $count_q ? (int) mysqli_fetch_assoc($count_q)['c'] : 0;
    $pages = max(1, (int) ceil($total / $per_page));

    $rows = [];
    $q = mysqli_query($conn,
        "SELECT * FROM data_plans WHERE $where_sql
         ORDER BY network ASC, category ASC, amount ASC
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
        'per_page' => $per_page,
    ];
}

function admin_get_plan($conn, $id) {
    $id = (int) $id;
    $q = mysqli_query($conn, "SELECT * FROM data_plans WHERE id='$id' LIMIT 1");
    return ($q && mysqli_num_rows($q) > 0) ? mysqli_fetch_assoc($q) : null;
}

function admin_save_plan($conn, array $data, $id = 0) {
    admin_ensure_data_tables($conn);
    $id = (int) $id;

    $network = trim($data['network'] ?? '');
    $category = trim($data['category'] ?? '');
    $plan_name = trim($data['plan_name'] ?? '');
    $api_plan_id = (int) ($data['api_plan_id'] ?? 0);
    $amount = (float) ($data['amount'] ?? 0);
    $validity = trim($data['validity'] ?? '');
    $status = in_array($data['status'] ?? 'Active', ['Active', 'Inactive'], true)
        ? $data['status'] : 'Active';

    if ($network === '' || $category === '' || $plan_name === '') {
        return ['ok' => false, 'message' => 'Network, category, and plan name are required.'];
    }
    if ($amount <= 0) {
        return ['ok' => false, 'message' => 'Enter a valid plan price.'];
    }
    if ($api_plan_id <= 0) {
        return ['ok' => false, 'message' => 'API plan ID is required.'];
    }

    $n = admin_data_esc($conn, $network);
    $c = admin_data_esc($conn, $category);
    $pn = admin_data_esc($conn, $plan_name);
    $v = admin_data_esc($conn, $validity);
    $st = admin_data_esc($conn, $status);

    $dup = mysqli_query($conn,
        "SELECT id FROM data_plans WHERE api_plan_id='$api_plan_id'"
        . ($id > 0 ? " AND id!='$id'" : '') . " LIMIT 1"
    );
    if ($dup && mysqli_num_rows($dup) > 0) {
        return ['ok' => false, 'message' => 'API plan ID already exists.'];
    }

    if ($id > 0) {
        $ok = mysqli_query($conn,
            "UPDATE data_plans SET
                network='$n', category='$c', plan_name='$pn', api_plan_id='$api_plan_id',
                amount='$amount', validity='$v', status='$st'
             WHERE id='$id'"
        );
    } else {
        $ok = mysqli_query($conn,
            "INSERT INTO data_plans
            (network, category, plan_name, api_plan_id, amount, validity, status)
            VALUES ('$n', '$c', '$pn', '$api_plan_id', '$amount', '$v', '$st')"
        );
    }

    return $ok
        ? ['ok' => true, 'message' => $id > 0 ? 'Plan updated successfully.' : 'Plan added successfully.']
        : ['ok' => false, 'message' => 'Failed to save plan.'];
}

function admin_delete_plan($conn, $id) {
    $id = (int) $id;
    $ok = mysqli_query($conn, "DELETE FROM data_plans WHERE id='$id'");
    return $ok
        ? ['ok' => true, 'message' => 'Plan deleted successfully.']
        : ['ok' => false, 'message' => 'Failed to delete plan.'];
}

function admin_duplicate_plan($conn, $id) {
    $plan = admin_get_plan($conn, $id);
    if (!$plan) {
        return ['ok' => false, 'message' => 'Plan not found.'];
    }

    $max_q = mysqli_query($conn, "SELECT MAX(api_plan_id) AS m FROM data_plans");
    $next_api = $max_q ? ((int) mysqli_fetch_assoc($max_q)['m'] + 1) : ((int) $plan['api_plan_id'] + 1);

    $n = admin_data_esc($conn, $plan['network']);
    $c = admin_data_esc($conn, $plan['category']);
    $pn = admin_data_esc($conn, $plan['plan_name'] . ' (Copy)');
    $v = admin_data_esc($conn, $plan['validity'] ?? '');
    $amount = (float) $plan['amount'];
    $st = admin_data_esc($conn, $plan['status'] ?? 'Inactive');

    $ok = mysqli_query($conn,
        "INSERT INTO data_plans (network, category, plan_name, api_plan_id, amount, validity, status)
         VALUES ('$n', '$c', '$pn', '$next_api', '$amount', '$v', '$st')"
    );

    return $ok
        ? ['ok' => true, 'message' => 'Plan duplicated successfully.']
        : ['ok' => false, 'message' => 'Failed to duplicate plan.'];
}

function admin_bulk_plan_action($conn, array $ids, $action) {
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (empty($ids)) {
        return ['ok' => false, 'message' => 'No plans selected.'];
    }

    $id_list = implode(',', $ids);

    if ($action === 'delete') {
        $ok = mysqli_query($conn, "DELETE FROM data_plans WHERE id IN ($id_list)");
        return $ok
            ? ['ok' => true, 'message' => count($ids) . ' plan(s) deleted.']
            : ['ok' => false, 'message' => 'Bulk delete failed.'];
    }

    if (in_array($action, ['activate', 'deactivate'], true)) {
        $status = $action === 'activate' ? 'Active' : 'Inactive';
        $ok = mysqli_query($conn, "UPDATE data_plans SET status='$status' WHERE id IN ($id_list)");
        return $ok
            ? ['ok' => true, 'message' => count($ids) . ' plan(s) updated.']
            : ['ok' => false, 'message' => 'Bulk update failed.'];
    }

    return ['ok' => false, 'message' => 'Invalid bulk action.'];
}

function admin_category_options($conn, $network = '') {
    admin_ensure_data_tables($conn);
    $where = ['1=1'];
    if ($network !== '') {
        $n = admin_data_esc($conn, $network);
        $where[] = "network_key='$n'";
    }
    $where[] = "status='Active'";

    $opts = [];
    $q = mysqli_query($conn,
        "SELECT network_key, name FROM data_categories
         WHERE " . implode(' AND ', $where) . "
         ORDER BY network_key ASC, sort_order ASC, name ASC"
    );
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $opts[] = $r;
        }
    }

    if (empty($opts)) {
        $pq = mysqli_query($conn,
            "SELECT DISTINCT network, category AS name FROM data_plans"
            . ($network !== '' ? " WHERE network='" . admin_data_esc($conn, $network) . "'" : '')
            . " ORDER BY network, category"
        );
        if ($pq) {
            while ($r = mysqli_fetch_assoc($pq)) {
                $opts[] = ['network_key' => $r['network'], 'name' => $r['name']];
            }
        }
    }

    return $opts;
}

function admin_data_pagination($page_file, array $params, $page, $pages) {
    if ($pages <= 1) {
        return '';
    }
    $html = '<div class="admin-pagination">';
    $max = min($pages, 10);
    for ($i = 1; $i <= $max; $i++) {
        $params['page'] = $i;
        $qs = http_build_query(array_filter($params, function ($v) {
            return $v !== '' && $v !== null;
        }));
        if ($i === $page) {
            $html .= '<span class="current">' . $i . '</span>';
        } else {
            $html .= '<a href="' . htmlspecialchars($page_file) . '?' . htmlspecialchars($qs) . '">' . $i . '</a>';
        }
    }
    $html .= '</div>';
    return $html;
}
