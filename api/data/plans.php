<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../includes/user-helper.php';
require_once __DIR__ . '/../../includes/user-api-helper.php';

$user = vtu_authenticate_api_user($conn);
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Invalid or missing API key.']);
    exit;
}

$plans = vtu_fetch_public_data_plans($conn);
echo json_encode([
    'ok' => true,
    'plans' => array_map(function ($plan) {
        return [
            'plan' => (int) $plan['api_plan_id'],
            'name' => $plan['plan_name'],
            'network' => $plan['network'],
            'category' => $plan['category'],
            'amount' => number_format((float) $plan['amount'], 2, '.', ''),
            'validity' => $plan['validity'] ?? '',
        ];
    }, $plans),
]);
