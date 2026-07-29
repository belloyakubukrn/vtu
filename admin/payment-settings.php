<?php
require_once __DIR__ . '/includes/settings-page.php';
admin_render_settings_page([
    'title' => 'Payment Settings',
    'icon' => 'bi-credit-card',
    'subtitle' => 'Payment methods, fees, and checkout options',
    'save_key' => 'save_payment',
    'defaults' => [
        'payment_wallet' => 'on',
        'payment_bank_transfer' => 'on',
        'payment_card' => 'off',
        'payment_fee_percent' => '0',
        'payment_fee_flat' => '0',
        'payment_min_checkout' => '100',
        'payment_auto_confirm' => 'on',
    ],
    'fields' => [
        ['name' => 'payment_wallet', 'label' => 'Wallet Payments', 'type' => 'select', 'options' => ['on' => 'Enabled', 'off' => 'Disabled']],
        ['name' => 'payment_bank_transfer', 'label' => 'Bank Transfer (Virtual Account)', 'type' => 'select', 'options' => ['on' => 'Enabled', 'off' => 'Disabled']],
        ['name' => 'payment_card', 'label' => 'Card Payments', 'type' => 'select', 'options' => ['on' => 'Enabled', 'off' => 'Disabled']],
        ['type' => 'row', 'fields' => [
            ['name' => 'payment_fee_percent', 'label' => 'Fee (%)', 'type' => 'number'],
            ['name' => 'payment_fee_flat', 'label' => 'Flat Fee (₦)', 'type' => 'number'],
        ]],
        ['type' => 'row', 'fields' => [
            ['name' => 'payment_min_checkout', 'label' => 'Minimum Checkout (₦)', 'type' => 'number'],
            ['name' => 'payment_auto_confirm', 'label' => 'Auto-Confirm Deposits', 'type' => 'select', 'options' => ['on' => 'Yes', 'off' => 'No']],
        ]],
    ],
]);
