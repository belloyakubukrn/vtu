<?php

function vtu_ensure_virtual_account_schema($conn) {
    static $done = false;
    if ($done) {
        return;
    }

    $columns = [
        'account_number' => "VARCHAR(30) NULL DEFAULT NULL",
        'account_name' => "VARCHAR(120) NULL DEFAULT NULL",
        'bank_name' => "VARCHAR(120) NULL DEFAULT NULL",
        'reserved_account_id' => "VARCHAR(80) NULL DEFAULT NULL",
    ];

    foreach ($columns as $column => $definition) {
        if (!function_exists('vtu_user_column_exists') || !vtu_user_column_exists($conn, $column)) {
            $q = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE '" . mysqli_real_escape_string($conn, $column) . "'");
            if (!$q || mysqli_num_rows($q) === 0) {
                mysqli_query($conn, "ALTER TABLE users ADD `$column` $definition");
            }
            if (function_exists('vtu_user_column_cache_refresh')) {
                vtu_user_column_cache_refresh($conn, $column);
            }
        }
    }

    $done = true;
}

function vtu_get_funding_provider_config($conn) {
    $fallback = [
        'api_url' => 'https://api.paymentpoint.co/api/v1/createVirtualAccount',
        'bearer_token' => '9c7ec2b628a87d9e9504c3a94264afdb7ae2b580d00700301bad307ebf8b2ab81738d956fce4c1098d5abd7770db547bf2d8d6ae77f3efb782398565',
        'api_key' => 'b4bc768c77046121fa2672ad35fc0b349f1e7f5d',
        'business_id' => '2d9a0155df290a8a7c00f1c2fb0daafab097217f',
        'bank_codes' => ['20946'],
        'id_type' => 'nin',
        'id_number' => '59609566136',
    ];

    $table_q = mysqli_query($conn, "SHOW TABLES LIKE 'funding_providers'");
    if (!$table_q || mysqli_num_rows($table_q) === 0) {
        return $fallback;
    }

    $pq = mysqli_query($conn, "SELECT * FROM funding_providers WHERE is_default=1 AND status='Active' LIMIT 1");
    if (!$pq || mysqli_num_rows($pq) === 0) {
        $pq = mysqli_query($conn, "SELECT * FROM funding_providers WHERE status='Active' ORDER BY id ASC LIMIT 1");
    }
    if (!$pq || mysqli_num_rows($pq) === 0) {
        return $fallback;
    }

    $provider = mysqli_fetch_assoc($pq);
    $bank_codes = json_decode($provider['bank_codes'] ?? '[]', true);
    if (!is_array($bank_codes) || empty($bank_codes)) {
        $bank_codes = $fallback['bank_codes'];
    }

    return [
        'api_url' => trim($provider['api_url'] ?? '') ?: $fallback['api_url'],
        'bearer_token' => trim($provider['bearer_token'] ?? '') ?: $fallback['bearer_token'],
        'api_key' => trim($provider['api_key'] ?? '') ?: $fallback['api_key'],
        'business_id' => trim($provider['business_id'] ?? '') ?: $fallback['business_id'],
        'bank_codes' => $bank_codes,
        'id_type' => $fallback['id_type'],
        'id_number' => $fallback['id_number'],
    ];
}

function vtu_generate_virtual_account($conn, $user_id) {
    vtu_ensure_virtual_account_schema($conn);

    $user_id = (int) $user_id;
    $user_q = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
    if (!$user_q || !($user = mysqli_fetch_assoc($user_q))) {
        return ['ok' => false, 'message' => 'User not found.'];
    }

    if (!empty($user['account_number'])) {
        return [
            'ok' => true,
            'message' => 'Virtual account is already active.',
            'account_number' => $user['account_number'],
            'account_name' => $user['account_name'] ?? '',
            'bank_name' => $user['bank_name'] ?? '',
        ];
    }

    $email = trim((string) ($user['email'] ?? ''));
    $name = trim((string) ($user['fullname'] ?? ''));
    $phone = trim((string) ($user['phone'] ?? ''));

    if ($email === '' || $name === '' || $phone === '') {
        return ['ok' => false, 'message' => 'Complete your profile (name, email, phone) before generating an account.'];
    }

    $config = vtu_get_funding_provider_config($conn);
    if ($config['bearer_token'] === '' || $config['api_key'] === '') {
        return ['ok' => false, 'message' => 'Payment provider is not configured. Contact support.'];
    }

    $payload = [
        'email' => $email,
        'name' => $name,
        'phoneNumber' => $phone,
        'bankCode' => $config['bank_codes'],
        'businessId' => $config['business_id'],
        'idType' => $config['id_type'],
        'idNumber' => $config['id_number'],
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $config['api_url'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $config['bearer_token'],
            'api-key: ' . $config['api_key'],
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT => 60,
    ]);

    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        return ['ok' => false, 'message' => 'Unable to connect to payment provider. Please try again.'];
    }

    $api_result = json_decode($response, true);
    if (!is_array($api_result) || !isset($api_result['status']) || $api_result['status'] !== 'success') {
        $message = 'Unable to create virtual account. Please try again.';
        if (is_array($api_result)) {
            foreach (['message', 'Message', 'response_description'] as $key) {
                if (!empty($api_result[$key])) {
                    $message = (string) $api_result[$key];
                    break;
                }
            }
        }
        return ['ok' => false, 'message' => $message];
    }

    if (empty($api_result['bankAccounts'][0])) {
        return ['ok' => false, 'message' => 'Payment provider returned an invalid account response.'];
    }

    $account = $api_result['bankAccounts'][0];
    $account_number = mysqli_real_escape_string($conn, (string) ($account['accountNumber'] ?? ''));
    $account_name = mysqli_real_escape_string($conn, (string) ($account['accountName'] ?? ''));
    $bank_name = mysqli_real_escape_string($conn, (string) ($account['bankName'] ?? ''));
    $reserved_id = mysqli_real_escape_string($conn, (string) ($account['Reserved_Account_Id'] ?? ''));

    if ($account_number === '') {
        return ['ok' => false, 'message' => 'Payment provider did not return an account number.'];
    }

    $updated = mysqli_query($conn,
        "UPDATE users SET
            account_number='$account_number',
            account_name='$account_name',
            bank_name='$bank_name',
            reserved_account_id='$reserved_id'
         WHERE id='$user_id'"
    );

    if (!$updated) {
        return ['ok' => false, 'message' => 'Account was created but could not be saved. Contact support.'];
    }

    return [
        'ok' => true,
        'message' => 'Virtual account created successfully!',
        'account_number' => $account['accountNumber'] ?? '',
        'account_name' => $account['accountName'] ?? '',
        'bank_name' => $account['bankName'] ?? '',
    ];
}
