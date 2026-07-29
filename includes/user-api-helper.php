<?php

require_once __DIR__ . '/../config/app.php';

function vtu_ensure_user_api_schema($conn) {
    static $done = false;
    if ($done) {
        return;
    }

    if (!function_exists('vtu_user_column_exists') || !vtu_user_column_exists($conn, 'api_key')) {
        $q = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'api_key'");
        if (!$q || mysqli_num_rows($q) === 0) {
            mysqli_query($conn, "ALTER TABLE users ADD api_key VARCHAR(80) NULL DEFAULT NULL");
            mysqli_query($conn, "ALTER TABLE users ADD UNIQUE KEY uniq_users_api_key (api_key)");
        }
        if (function_exists('vtu_user_column_cache_refresh')) {
            vtu_user_column_cache_refresh($conn, 'api_key');
        }
    }

    $done = true;
}

function vtu_generate_user_api_key() {
    return bin2hex(random_bytes(32));
}

function vtu_ensure_user_api_key($conn, $user_id) {
    vtu_ensure_user_api_schema($conn);

    $user_id = (int) $user_id;
    $q = mysqli_query($conn, "SELECT api_key FROM users WHERE id='$user_id' LIMIT 1");
    if (!$q || !($row = mysqli_fetch_assoc($q))) {
        return null;
    }

    if (!empty($row['api_key'])) {
        return $row['api_key'];
    }

    $key = vtu_generate_user_api_key();
    $key_esc = mysqli_real_escape_string($conn, $key);
    mysqli_query($conn, "UPDATE users SET api_key='$key_esc' WHERE id='$user_id'");

    return $key;
}

function vtu_regenerate_user_api_key($conn, $user_id) {
    vtu_ensure_user_api_schema($conn);

    $user_id = (int) $user_id;
    $key = vtu_generate_user_api_key();
    $key_esc = mysqli_real_escape_string($conn, $key);
    mysqli_query($conn, "UPDATE users SET api_key='$key_esc' WHERE id='$user_id'");

    return $key;
}

function vtu_get_request_authorization_token() {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

    if ($header === '' && function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $name => $value) {
            if (strtolower($name) === 'authorization') {
                $header = $value;
                break;
            }
        }
    }

    if (preg_match('/^\s*Token\s+(\S+)\s*$/i', $header, $matches)) {
        return trim($matches[1]);
    }

    return '';
}

function vtu_authenticate_api_user($conn) {
    vtu_ensure_user_api_schema($conn);

    $token = vtu_get_request_authorization_token();
    if ($token === '') {
        return null;
    }

    $token_esc = mysqli_real_escape_string($conn, $token);
    $q = mysqli_query($conn, "SELECT * FROM users WHERE api_key='$token_esc' LIMIT 1");
    if (!$q || mysqli_num_rows($q) === 0) {
        return null;
    }

    $user = mysqli_fetch_assoc($q);
    if (function_exists('vtu_user_login_allowed') && !vtu_user_login_allowed($user)) {
        return null;
    }

    return $user;
}

function vtu_api_base_url() {
    if (defined('VTU_PUBLIC_BASE_URL') && VTU_PUBLIC_BASE_URL !== '') {
        return rtrim(VTU_PUBLIC_BASE_URL, '/');
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    if (strpos($script, '/api/') !== false) {
        $base = substr($script, 0, strpos($script, '/api/'));
    } else {
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if ($base === '.') {
            $base = '';
        }
    }

    $legacyPaths = ['/t/my-new-VTU', '/my-new-VTU'];
    foreach ($legacyPaths as $legacyPath) {
        if ($base !== '' && substr($base, -strlen($legacyPath)) === $legacyPath) {
            $base = substr($base, 0, -strlen($legacyPath));
            break;
        }
    }

    if ($base === '') {
        return rtrim($scheme . '://' . $host, '/');
    }

    return rtrim($scheme . '://' . $host . $base, '/');
}

function vtu_network_name_from_id($network_id, $networks) {
    $network_id = (int) $network_id;
    $defaults = [
        1 => 'MTN',
        2 => 'Glo',
        3 => '9mobile',
        4 => 'Airtel',
    ];

    if (isset($defaults[$network_id])) {
        return $defaults[$network_id];
    }

    foreach ($networks as $name => $net) {
        if ((int) ($net['api_network_id'] ?? 0) === $network_id) {
            return $name;
        }
    }

    return null;
}

function vtu_external_api_payload($ok, $message, $balance_before, $balance_after, $api_response = null) {
    if ($ok) {
        return [
            'Status' => 'successful',
            'status' => 'success',
            'api_response' => $api_response ?? [
                'status' => 'success',
                'message' => $message,
            ],
            'message' => $message,
            'balance_before' => number_format((float) $balance_before, 2, '.', ''),
            'balance_after' => number_format((float) $balance_after, 2, '.', ''),
        ];
    }

    return [
        'Status' => 'fail',
        'status' => 'fail',
        'message' => $message,
        'api_response' => $api_response,
        'balance_before' => number_format((float) $balance_before, 2, '.', ''),
        'balance_after' => number_format((float) $balance_after, 2, '.', ''),
    ];
}

function vtu_external_buy_data($conn, $user, array $body, $networks) {
    $balance_before = (float) ($user['balance'] ?? 0);
    $user_id = (int) $user['id'];

    $network = isset($body['network']) ? (int) $body['network'] : 0;
    $phone = trim((string) ($body['mobile_number'] ?? ''));
    $plan_id = trim((string) ($body['plan'] ?? ''));
    $ported = !empty($body['Ported_number']);

    if ($network <= 0 || $phone === '' || $plan_id === '') {
        return [
            'http_code' => 422,
            'body' => vtu_external_api_payload(
                false,
                'network, mobile_number and plan are required.',
                $balance_before,
                $balance_before
            ),
        ];
    }

    if (strlen($phone) !== 11 || !ctype_digit($phone)) {
        return [
            'http_code' => 422,
            'body' => vtu_external_api_payload(
                false,
                'mobile_number must be an 11-digit phone number.',
                $balance_before,
                $balance_before
            ),
        ];
    }

    if (vtu_network_name_from_id($network, $networks) === null) {
        return [
            'http_code' => 422,
            'body' => vtu_external_api_payload(
                false,
                'Invalid network ID. Use 1=MTN, 2=Glo, 3=9mobile, 4=Airtel.',
                $balance_before,
                $balance_before
            ),
        ];
    }

    require_once __DIR__ . '/purchase-helper.php';

    $result = vtu_buy_data(
        $conn,
        $user_id,
        (string) $network,
        $plan_id,
        $phone,
        '',
        $networks,
        [
            'skip_pin' => true,
            'network_is_id' => true,
            'ported' => $ported,
        ]
    );

    $balance_after = isset($result['balance']) ? (float) $result['balance'] : $balance_before;
    if (isset($result['balance_before'])) {
        $balance_before = (float) $result['balance_before'];
    }

    if (!empty($result['ok']) && ($result['status'] ?? '') === 'success') {
        return [
            'http_code' => 200,
            'body' => vtu_external_api_payload(
                true,
                $result['message'] ?? 'Data purchase successful',
                $balance_before,
                $balance_after,
                [
                    'status' => 'success',
                    'message' => $result['message'] ?? 'Data purchase successful',
                    'reference' => $result['trxid'] ?? null,
                ]
            ),
        ];
    }

    if (!empty($result['ok']) && ($result['status'] ?? '') === 'pending') {
        return [
            'http_code' => 200,
            'body' => [
                'Status' => 'pending',
                'status' => 'pending',
                'message' => $result['message'] ?? 'Data purchase is being processed.',
                'api_response' => [
                    'status' => 'pending',
                    'message' => $result['message'] ?? 'Data purchase is being processed.',
                    'reference' => $result['trxid'] ?? null,
                ],
                'balance_before' => number_format($balance_before, 2, '.', ''),
                'balance_after' => number_format($balance_after, 2, '.', ''),
            ],
        ];
    }

    $message = $result['message'] ?? 'Data purchase failed.';
    if (stripos($message, 'insufficient') !== false) {
        $message = 'Insufficient wallet balance';
    }

    return [
        'http_code' => 200,
        'body' => vtu_external_api_payload(
            false,
            $message,
            $balance_before,
            $balance_after
        ),
    ];
}

function vtu_fetch_public_data_plans($conn) {
    $rows = [];
    $q = mysqli_query($conn, "SELECT api_plan_id, plan_name, network, category, amount, validity, status FROM data_plans WHERE status='Active' ORDER BY network ASC, category ASC, amount ASC");
    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $rows[] = $row;
        }
    }
    return $rows;
}
