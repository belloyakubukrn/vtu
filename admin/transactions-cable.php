<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
admin_require_login();

admin_render_transactions_page([
    'title' => 'Cable TV Transactions',
    'service' => 'cable',
    'page_file' => 'transactions-cable.php',
    'icon' => 'bi-tv',
]);
