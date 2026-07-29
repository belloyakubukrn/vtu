<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
admin_require_login();

admin_render_transactions_page([
    'title' => 'Airtime Transactions',
    'service' => 'airtime',
    'page_file' => 'transactions-airtime.php',
    'icon' => 'bi-phone',
]);
