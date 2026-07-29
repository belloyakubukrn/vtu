<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
admin_require_login();

admin_render_transactions_page([
    'title' => 'Data Transactions',
    'service' => 'data',
    'page_file' => 'transactions-data.php',
    'icon' => 'bi-wifi',
]);
