<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Session expired. Please log in again.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

include __DIR__ . '/../db.php';
include __DIR__ . '/../includes/user-helper.php';
include __DIR__ . '/../includes/virtual-account-helper.php';

$result = vtu_generate_virtual_account($conn, (int) $_SESSION['user_id']);
echo json_encode($result);
