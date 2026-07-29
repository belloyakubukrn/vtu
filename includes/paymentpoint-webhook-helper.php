<?php

function vtu_paymentpoint_ensure_webhook_secret_column($conn) {
    static $done = false;
    if ($done) {
        return;
    }

    $q = mysqli_query($conn, "SHOW COLUMNS FROM funding_providers LIKE 'webhook_secret'");
    if (!$q || mysqli_num_rows($q) === 0) {
        mysqli_query($conn, "ALTER TABLE funding_providers ADD webhook_secret TEXT NULL DEFAULT NULL AFTER webhook_url");
    }

    $done = true;
}

function vtu_get_paymentpoint_webhook_secret($conn) {
    vtu_paymentpoint_ensure_webhook_secret_column($conn);

    $q = mysqli_query($conn, "SELECT webhook_secret FROM funding_providers WHERE is_default=1 LIMIT 1");
    if (!$q || mysqli_num_rows($q) === 0) {
        $q = mysqli_query($conn, "SELECT webhook_secret FROM funding_providers WHERE status='Active' ORDER BY id ASC LIMIT 1");
    }

    if (!$q || mysqli_num_rows($q) === 0) {
        return '';
    }

    return trim((string) mysqli_fetch_assoc($q)['webhook_secret']);
}

function vtu_get_paymentpoint_signature_header() {
    $header = $_SERVER['HTTP_PAYMENTPOINT_SIGNATURE'] ?? '';

    if ($header === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strtolower($name) === 'paymentpoint-signature') {
                $header = $value;
                break;
            }
        }
    }

    return trim((string) $header);
}

function vtu_verify_paymentpoint_signature($raw_body, $secret, $signature_header) {
    if ($secret === '' || $signature_header === '' || $raw_body === '') {
        return false;
    }

    $calculated = hash_hmac('sha256', $raw_body, $secret);

    return hash_equals($calculated, $signature_header);
}

function vtu_paymentpoint_webhook_url() {
    if (function_exists('vtu_api_base_url')) {
        return vtu_api_base_url() . '/paymentpoint-webhook.php';
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return rtrim($scheme . '://' . $host, '/') . '/paymentpoint-webhook.php';
}

function vtu_paymentpoint_parse_webhook_payload($payload) {
    if (!is_array($payload)) {
        return null;
    }

    if (!empty($payload['receiver']) && is_array($payload['receiver'])) {
        $account = trim((string) ($payload['receiver']['account_number'] ?? ''));
        $amount = $payload['settlement_amount'] ?? $payload['amount_paid'] ?? 0;
        $reference = trim((string) ($payload['transaction_id'] ?? ''));
        $status = (string) ($payload['transaction_status'] ?? $payload['notification_status'] ?? '');

        if ($account !== '' && (float) $amount > 0) {
            return [
                'account_number' => $account,
                'amount' => (float) $amount,
                'reference' => $reference,
                'status' => $status,
                'amount_paid' => (float) ($payload['amount_paid'] ?? $amount),
                'settlement_amount' => (float) ($payload['settlement_amount'] ?? $amount),
                'notification_status' => (string) ($payload['notification_status'] ?? ''),
            ];
        }
    }

    if (function_exists('vtu_paymentpoint_parse_webhook')) {
        return vtu_paymentpoint_parse_webhook($payload);
    }

    return null;
}

function vtu_paymentpoint_webhook_is_successful($parsed) {
    if (!is_array($parsed)) {
        return false;
    }

    $parts = [
        strtolower((string) ($parsed['status'] ?? '')),
        strtolower((string) ($parsed['notification_status'] ?? '')),
    ];

    $text = implode(' ', $parts);
    return strpos($text, 'success') !== false;
}
