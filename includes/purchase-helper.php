<?php

function vtu_parse_api_purchase_status($api_result) {
    if (!is_array($api_result)) {
        return 'failed';
    }

    $parts = [];
    foreach (['status', 'Status', 'message', 'Message', 'response_description'] as $key) {
        if (isset($api_result[$key]) && $api_result[$key] !== '') {
            $parts[] = strtolower(trim((string) $api_result[$key]));
        }
    }

    $text = implode(' ', $parts);
    if ($text === '') {
        return 'failed';
    }
    if (strpos($text, 'success') !== false) {
        return 'success';
    }
    if (strpos($text, 'pending') !== false || strpos($text, 'process') !== false) {
        return 'pending';
    }
    return 'failed';
}

function vtu_api_error_message($api_result, $fallback) {
    if (!is_array($api_result)) {
        return $fallback;
    }
    foreach (['message', 'Message', 'response_description', 'error'] as $key) {
        if (!empty($api_result[$key])) {
            return (string) $api_result[$key];
        }
    }
    return $fallback;
}

function vtu_purchase_json_response($result) {
    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}

function vtu_buy_data($conn, $user_id, $network, $plan_id, $phone, $pin, $networks, $options = []) {
    $skip_pin = !empty($options['skip_pin']);
    $network_is_id = !empty($options['network_is_id']);
    $ported = !empty($options['ported']);

    $user_query = mysqli_query($conn, "SELECT * FROM users WHERE id='" . mysqli_real_escape_string($conn, $user_id) . "' LIMIT 1");
    if (!$user_query || mysqli_num_rows($user_query) === 0) {
        return ['ok' => false, 'status' => 'failed', 'message' => 'User not found.'];
    }

    $user = mysqli_fetch_assoc($user_query);
    $plan_id = trim($plan_id);
    $phone = trim($phone);
    $pin = trim((string) $pin);

    if ($network_is_id) {
        require_once __DIR__ . '/user-api-helper.php';
        $network_id = (int) $network;
        $network_name = vtu_network_name_from_id($network_id, $networks);
        if ($network_name === null) {
            return ['ok' => false, 'status' => 'failed', 'message' => 'Invalid Network.'];
        }
        $network = $network_name;
    } else {
        $network = trim($network);
    }

    if ($network === '' || $plan_id === '' || $phone === '') {
        return ['ok' => false, 'status' => 'failed', 'message' => 'Please complete all fields.'];
    }
    if (!$skip_pin && $pin === '') {
        return ['ok' => false, 'status' => 'failed', 'message' => 'Please complete all fields.'];
    }
    if (strlen($phone) !== 11) {
        return ['ok' => false, 'status' => 'failed', 'message' => 'Invalid phone number. Must be 11 digits.'];
    }
    if (!$skip_pin && !vtu_verify_pin($pin, $user['transaction_pin'])) {
        return ['ok' => false, 'status' => 'failed', 'message' => 'Invalid Transaction PIN.'];
    }

    $plan_id_esc = mysqli_real_escape_string($conn, $plan_id);
    $plan_query = mysqli_query($conn, "SELECT * FROM data_plans WHERE api_plan_id='$plan_id_esc' LIMIT 1");
    if (!$plan_query || mysqli_num_rows($plan_query) === 0) {
        return ['ok' => false, 'status' => 'failed', 'message' => 'Invalid Data Plan.'];
    }

    $plan = mysqli_fetch_assoc($plan_query);
    $amount = (float) $plan['amount'];

    if ((float) $user['balance'] < $amount) {
        return [
            'ok' => false,
            'status' => 'failed',
            'message' => 'Insufficient Balance.',
            'balance_before' => (float) $user['balance'],
            'balance' => (float) $user['balance'],
        ];
    }

    if (!$network_is_id) {
        if ($network === 'MTN') {
            $network_id = 1;
        } elseif ($network === 'Glo') {
            $network_id = 2;
        } elseif ($network === '9mobile') {
            $network_id = 3;
        } elseif ($network === 'Airtel') {
            $network_id = 4;
        } elseif (isset($networks[$network]['api_network_id']) && (int) $networks[$network]['api_network_id'] > 0) {
            $network_id = (int) $networks[$network]['api_network_id'];
        } else {
            return ['ok' => false, 'status' => 'failed', 'message' => 'Invalid Network.'];
        }
    }

    $trxid = 'DATA' . time() . rand(100, 999);
    $balance_before = (float) $user['balance'];
    $new_balance = $balance_before - $amount;

    mysqli_query($conn, "UPDATE users SET balance='$new_balance' WHERE id='$user_id'");
    mysqli_query($conn,
        "INSERT INTO transactions
        (user_id, transaction_id, type, network, phone, amount, status, balance_before, balance_after, description)
        VALUES
        ('$user_id','$trxid','Data','$network','$phone','$amount','Pending','$balance_before','$new_balance','" . mysqli_real_escape_string($conn, $plan['plan_name']) . "')"
    );

    $payload = [
        'network' => (int) $network_id,
        'mobile_number' => $phone,
        'plan' => (int) $plan_id,
        'Ported_number' => $ported,
    ];

    $api_query = mysqli_query($conn, "SELECT * FROM api_settings WHERE api_name='Data API' AND status='Active' LIMIT 1");
    if (!$api_query || mysqli_num_rows($api_query) === 0) {
        mysqli_query($conn, "UPDATE users SET balance = balance + $amount WHERE id='$user_id'");
        mysqli_query($conn, "UPDATE transactions SET status='Failed', balance_after='$balance_before' WHERE transaction_id='$trxid'");
        return ['ok' => false, 'status' => 'failed', 'message' => 'No API provider configured.', 'trxid' => $trxid];
    }

    $api = mysqli_fetch_assoc($api_query);
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $api['api_url'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            "Authorization: Token {$api['api_key']}",
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT => 60,
    ]);

    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        mysqli_query($conn, "UPDATE users SET balance = balance + $amount WHERE id='$user_id'");
        mysqli_query($conn, "UPDATE transactions SET status='Failed', balance_after='$balance_before' WHERE transaction_id='$trxid'");
        return ['ok' => false, 'status' => 'failed', 'message' => 'Failed to connect to API.', 'trxid' => $trxid];
    }

    $api_result = json_decode($response, true);
    $api_status = vtu_parse_api_purchase_status($api_result);

    if ($api_status === 'success') {
        mysqli_query($conn, "UPDATE transactions SET status='Success' WHERE transaction_id='$trxid'");
        vtu_referral_on_purchase($conn, $user_id, $amount, $trxid, 'Data');
        $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));
        return [
            'ok' => true,
            'status' => 'success',
            'message' => 'Data purchase successful!',
            'trxid' => $trxid,
            'balance_before' => $balance_before,
            'balance' => (float) $user['balance'],
            'plan_name' => $plan['plan_name'],
        ];
    }

    if ($api_status === 'pending') {
        $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));
        return [
            'ok' => true,
            'status' => 'pending',
            'message' => 'Your data purchase is being processed. You will receive it shortly.',
            'trxid' => $trxid,
            'balance_before' => $balance_before,
            'balance' => (float) $user['balance'],
            'plan_name' => $plan['plan_name'],
        ];
    }

    mysqli_query($conn, "UPDATE users SET balance = balance + $amount WHERE id='$user_id'");
    mysqli_query($conn, "UPDATE transactions SET status='Failed', balance_after='$balance_before' WHERE transaction_id='$trxid'");
    $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));
    return [
        'ok' => false,
        'status' => 'failed',
        'message' => vtu_api_error_message($api_result, 'Data purchase failed.'),
        'trxid' => $trxid,
        'balance_before' => $balance_before,
        'balance' => (float) $user['balance'],
    ];
}

function vtu_buy_airtime($conn, $user_id, $network, $amount, $phone, $pin, $networks, $options = []) {
    $skip_pin = !empty($options['skip_pin']);
    $network_is_id = !empty($options['network_is_id']);
    $ported = array_key_exists('ported', $options) ? !empty($options['ported']) : true;
    $airtime_type = trim((string) ($options['airtime_type'] ?? 'VTU'));
    if ($airtime_type === '') {
        $airtime_type = 'VTU';
    }

    $user_query = mysqli_query($conn, "SELECT * FROM users WHERE id='" . mysqli_real_escape_string($conn, $user_id) . "' LIMIT 1");
    if (!$user_query || mysqli_num_rows($user_query) === 0) {
        return ['ok' => false, 'status' => 'failed', 'message' => 'User not found.'];
    }

    $user = mysqli_fetch_assoc($user_query);
    $amount = (float) $amount;
    $phone = trim($phone);
    $pin = trim((string) $pin);

    if ($network_is_id) {
        require_once __DIR__ . '/user-api-helper.php';
        $network_name = vtu_network_name_from_id((int) $network, $networks);
        if ($network_name === null) {
            return ['ok' => false, 'status' => 'failed', 'message' => 'Invalid Network.'];
        }
        $network = $network_name;
    } else {
        $network = trim($network);
    }

    if ($network === '' || $amount <= 0 || $phone === '') {
        return ['ok' => false, 'status' => 'failed', 'message' => 'Please complete all fields.'];
    }
    if (!$skip_pin && $pin === '') {
        return ['ok' => false, 'status' => 'failed', 'message' => 'Please complete all fields.'];
    }
    if (strlen($phone) !== 11) {
        return ['ok' => false, 'status' => 'failed', 'message' => 'Invalid phone number. Must be 11 digits.'];
    }
    if (!$skip_pin && !vtu_verify_pin($pin, $user['transaction_pin'])) {
        return ['ok' => false, 'status' => 'failed', 'message' => 'Invalid Transaction PIN.'];
    }
    if ($amount < 50) {
        return ['ok' => false, 'status' => 'failed', 'message' => 'Minimum airtime amount is ₦50.'];
    }
    if ((float) $user['balance'] < $amount) {
        return [
            'ok' => false,
            'status' => 'failed',
            'message' => 'Insufficient wallet balance.',
            'balance_before' => (float) $user['balance'],
            'balance' => (float) $user['balance'],
        ];
    }
    if (!isset($networks[$network])) {
        return ['ok' => false, 'status' => 'failed', 'message' => 'Invalid Network.'];
    }

    $network_id = $network;
    $balance_before = (float) $user['balance'];
    $balance_after = $balance_before - $amount;
    $trxid = 'AIR' . date('YmdHis') . rand(1000, 9999);

    mysqli_query($conn, "UPDATE users SET balance='$balance_after' WHERE id='$user_id'");
    mysqli_query($conn,
        "INSERT INTO transactions
        (user_id, transaction_id, type, network, phone, amount, balance_before, balance_after, status, description)
        VALUES
        ('$user_id','$trxid','Airtime','$network','$phone','$amount','$balance_before','$balance_after','Pending','Airtime Purchase')"
    );

    $api_query = mysqli_query($conn, "SELECT * FROM api_settings WHERE api_name='Airtime API' AND status='Active' LIMIT 1");
    if (!$api_query || mysqli_num_rows($api_query) === 0) {
        mysqli_query($conn, "UPDATE users SET balance=balance+$amount WHERE id='$user_id'");
        mysqli_query($conn, "UPDATE transactions SET status='Failed', balance_after='$balance_before' WHERE transaction_id='$trxid'");
        return ['ok' => false, 'status' => 'failed', 'message' => 'No API provider configured.', 'trxid' => $trxid];
    }

    $api = mysqli_fetch_assoc($api_query);
    $payload = [
        'network' => $network_id,
        'amount' => $amount,
        'mobile_number' => $phone,
        'Ported_number' => $ported,
        'airtime_type' => $airtime_type,
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $api['api_url'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            "Authorization: Token {$api['api_key']}",
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT => 60,
    ]);

    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        mysqli_query($conn, "UPDATE users SET balance=balance+$amount WHERE id='$user_id'");
        mysqli_query($conn, "UPDATE transactions SET status='Failed', balance_after='$balance_before' WHERE transaction_id='$trxid'");
        return ['ok' => false, 'status' => 'failed', 'message' => 'Unable to connect to API.', 'trxid' => $trxid];
    }

    $api_result = json_decode($response, true);
    $api_status = vtu_parse_api_purchase_status($api_result);

    if ($api_status === 'success') {
        mysqli_query($conn, "UPDATE transactions SET status='Success' WHERE transaction_id='$trxid'");
        vtu_referral_on_purchase($conn, $user_id, $amount, $trxid, 'Airtime');
        $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));
        return [
            'ok' => true,
            'status' => 'success',
            'message' => 'Airtime purchase successful!',
            'trxid' => $trxid,
            'balance_before' => $balance_before,
            'balance' => (float) $user['balance'],
        ];
    }

    if ($api_status === 'pending') {
        $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));
        return [
            'ok' => true,
            'status' => 'pending',
            'message' => 'Your airtime purchase is being processed.',
            'trxid' => $trxid,
            'balance_before' => $balance_before,
            'balance' => (float) $user['balance'],
        ];
    }

    mysqli_query($conn, "UPDATE users SET balance=balance+$amount WHERE id='$user_id'");
    mysqli_query($conn, "UPDATE transactions SET status='Failed', balance_after='$balance_before' WHERE transaction_id='$trxid'");
    $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));
    return [
        'ok' => false,
        'status' => 'failed',
        'message' => vtu_api_error_message($api_result, 'Airtime purchase failed.'),
        'trxid' => $trxid,
        'balance_before' => $balance_before,
        'balance' => (float) $user['balance'],
    ];
}
