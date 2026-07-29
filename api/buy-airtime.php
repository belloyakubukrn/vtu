<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'status' => 'failed', 'message' => 'Session expired. Please log in again.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'status' => 'failed', 'message' => 'Method not allowed.']);
    exit;
}

include __DIR__ . '/../db.php';
include __DIR__ . '/../includes/networks.php';
include __DIR__ . '/../includes/referral-helper.php';
include __DIR__ . '/../includes/purchase-helper.php';

$result = vtu_buy_airtime(
    $conn,
    $_SESSION['user_id'],
    $_POST['network'] ?? '',
    $_POST['amount'] ?? 0,
    $_POST['phone'] ?? '',
    $_POST['pin'] ?? '',
    $networks
);

echo json_encode($result);
