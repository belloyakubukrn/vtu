<?php

require_once __DIR__ . '/user-helper.php';

$networks = [
    'MTN' => [
        'label' => 'MTN',
        'logo'  => 'assets/images/networks/mtn.svg',
        'color' => '#FFCC00',
        'prefixes' => ['0803','0806','0703','0706','0813','0816','0810','0814','0903','0906','0913','0916'],
    ],
    'Airtel' => [
        'label' => 'Airtel',
        'logo'  => 'assets/images/networks/airtel.svg',
        'color' => '#ED1C24',
        'prefixes' => ['0802','0808','0708','0812','0701','0902','0907','0901','0912'],
    ],
    'Glo' => [
        'label' => 'Glo',
        'logo'  => 'assets/images/networks/glo.svg',
        'color' => '#006847',
        'prefixes' => ['0805','0807','0705','0815','0811','0905','0915'],
    ],
    '9mobile' => [
        'label' => '9mobile',
        'logo'  => 'assets/images/networks/9mobile.svg',
        'color' => '#006E51',
        'prefixes' => ['0809','0817','0818','0909','0908'],
    ],
];

function vtu_network_logo_path($logo, $network_key = '') {
    static $defaults = [
        'MTN'      => 'assets/images/networks/mtn.svg',
        'Airtel'   => 'assets/images/networks/airtel.svg',
        'Glo'      => 'assets/images/networks/glo.svg',
        '9mobile'  => 'assets/images/networks/9mobile.svg',
    ];

    $logo = trim((string) $logo);
    if ($logo !== '') {
        $logo = str_replace('img/networks/', 'assets/images/networks/', $logo);
        $logo = ltrim(str_replace('\\', '/', $logo), '/');
        $full = dirname(__DIR__) . '/' . $logo;
        if (is_file($full)) {
            return $logo;
        }
    }

    if ($network_key !== '' && isset($defaults[$network_key])) {
        return $defaults[$network_key];
    }
    foreach ($defaults as $key => $path) {
        if (strcasecmp($network_key, $key) === 0) {
            return $path;
        }
    }

    return $logo;
}

function vtu_networks_migrate_logo_paths($conn) {
    static $done = false;
    if ($done || !$conn) {
        return;
    }
    $q = mysqli_query($conn, "SHOW TABLES LIKE 'data_networks'");
    if (!$q || mysqli_num_rows($q) === 0) {
        return;
    }
    mysqli_query($conn,
        "UPDATE data_networks
         SET logo = REPLACE(logo, 'img/networks/', 'assets/images/networks/')
         WHERE logo LIKE 'img/networks/%'"
    );
    $done = true;
}

function vtu_load_networks_from_db($conn) {
    if (!$conn) {
        return null;
    }

    $q = mysqli_query($conn, "SHOW TABLES LIKE 'data_networks'");
    if (!$q || mysqli_num_rows($q) === 0) {
        return null;
    }

    vtu_networks_migrate_logo_paths($conn);

    $rows = [];
    $nq = mysqli_query($conn,
        "SELECT * FROM data_networks WHERE status='Active' ORDER BY sort_order ASC, label ASC"
    );
    if (!$nq || mysqli_num_rows($nq) === 0) {
        return null;
    }

    while ($row = mysqli_fetch_assoc($nq)) {
        $prefixes = json_decode($row['prefixes'] ?? '[]', true);
        if (!is_array($prefixes)) {
            $prefixes = [];
        }
        $rows[$row['network_key']] = [
            'label' => $row['label'],
            'logo' => vtu_network_logo_path($row['logo'] ?? '', $row['network_key']),
            'color' => $row['color'],
            'prefixes' => $prefixes,
            'api_network_id' => (int) ($row['api_network_id'] ?? 0),
        ];
    }

    return !empty($rows) ? $rows : null;
}

if (isset($conn) && $conn) {
    $db_networks = vtu_load_networks_from_db($conn);
    if ($db_networks) {
        $networks = $db_networks;
    }
}

function vtu_alert_class($message) {
    if (empty($message)) return '';
    $lower = strtolower($message);
    if (strpos($lower, 'success') !== false) return 'success';
    if (strpos($lower, 'fail') !== false || strpos($lower, 'invalid') !== false || strpos($lower, 'insufficient') !== false) return 'error';
    return 'info';
}
