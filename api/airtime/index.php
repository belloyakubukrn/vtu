<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'Status' => 'fail',
        'status' => 'fail',
        'message' => 'Method not allowed. Use POST.',
        'api_response' => null,
        'balance_before' => '0.00',
        'balance_after' => '0.00',
    ]);
    exit;
}

require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/user-helper.php';
require_once __DIR__ . '/../../includes/networks.php';
require_once __DIR__ . '/../../includes/referral-helper.php';
require_once __DIR__ . '/../../includes/user-api-helper.php';

$user = vtu_authenticate_api_user($conn);
if (!$user) {
    http_response_code(401);
    echo json_encode([
        'Status' => 'fail',
        'status' => 'fail',
        'message' => 'Invalid or missing API key.',
        'api_response' => null,
        'balance_before' => '0.00',
        'balance_after' => '0.00',
    ]);
    exit;
}

$raw = file_get_contents('php://input');
$body = json_decode($raw, true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(vtu_external_api_payload(
        false,
        'Invalid JSON request body.',
        (float) $user['balance'],
        (float) $user['balance']
    ));
    exit;
}

$result = vtu_external_buy_airtime($conn, $user, $body, $networks);
http_response_code($result['http_code'] ?? 200);
echo json_encode($result['body']);
