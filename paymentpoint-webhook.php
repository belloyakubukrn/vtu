<?php
/**
 * PaymentPoint deposit webhook.
 * Configure this URL in your PaymentPoint dashboard.
 * Credits user wallet when payment is verified via HMAC signature.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/referral-helper.php';
require_once __DIR__ . '/includes/user-api-helper.php';
require_once __DIR__ . '/includes/paymentpoint-webhook-helper.php';

header('Content-Type: application/json');

$raw = file_get_contents('php://input');
$secret = vtu_get_paymentpoint_webhook_secret($conn);
$signature = vtu_get_paymentpoint_signature_header();

if ($secret === '') {
    http_response_code(503);
    echo json_encode(['ok' => false, 'message' => 'Webhook secret not configured. Set it in Admin → Funding Provider.']);
    exit;
}

if (!vtu_verify_paymentpoint_signature($raw, $secret, $signature)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid signature.']);
    exit;
}

$payload = json_decode($raw, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid JSON data received.']);
    exit;
}

$parsed = vtu_paymentpoint_parse_webhook_payload($payload);
if (!$parsed || ($parsed['account_number'] ?? '') === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Missing required receiver account number.']);
    exit;
}

if (!vtu_paymentpoint_webhook_is_successful($parsed)) {
    http_response_code(200);
    echo json_encode([
        'ok' => false,
        'message' => 'Payment not successful.',
        'transaction_id' => $parsed['reference'] ?? '',
    ]);
    exit;
}

if (empty($parsed['reference']) || (float) ($parsed['amount'] ?? 0) <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Missing required data.']);
    exit;
}

$result = vtu_process_deposit_webhook(
    $conn,
    $parsed['account_number'],
    $parsed['amount'],
    $parsed['reference'],
    $parsed['status']
);

http_response_code(200);
echo json_encode([
    'ok' => (bool) ($result['ok'] ?? false),
    'message' => $result['message'] ?? 'Webhook processed successfully.',
    'transaction_id' => $parsed['reference'],
    'user_id' => $result['user_id'] ?? null,
]);
