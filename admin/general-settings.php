<?php
require_once __DIR__ . '/includes/settings-page.php';
admin_render_settings_page([
    'title' => 'General Settings',
    'icon' => 'bi-gear-wide-connected',
    'subtitle' => 'Site name, contact info, and platform defaults',
    'save_key' => 'save_general',
    'defaults' => [
        'site_name' => 'MYVTU',
        'site_tagline' => 'Cheap Data, Airtime & Bills',
        'support_email' => 'support@myvtu.com',
        'support_phone' => '08000000000',
        'support_whatsapp' => '2348000000000',
        'currency_symbol' => '₦',
        'maintenance_mode' => 'off',
        'user_registration' => 'on',
    ],
    'fields' => [
        ['type' => 'row', 'fields' => [
            ['name' => 'site_name', 'label' => 'Site Name', 'type' => 'text'],
            ['name' => 'site_tagline', 'label' => 'Tagline', 'type' => 'text'],
        ]],
        ['type' => 'row', 'fields' => [
            ['name' => 'support_email', 'label' => 'Support Email', 'type' => 'email'],
            ['name' => 'support_phone', 'label' => 'Support Phone', 'type' => 'text'],
        ]],
        ['name' => 'support_whatsapp', 'label' => 'WhatsApp Number (with country code)', 'type' => 'text'],
        ['name' => 'currency_symbol', 'label' => 'Currency Symbol', 'type' => 'text'],
        ['type' => 'row', 'fields' => [
            ['name' => 'maintenance_mode', 'label' => 'Maintenance Mode', 'type' => 'select', 'options' => ['off' => 'Off', 'on' => 'On']],
            ['name' => 'user_registration', 'label' => 'User Registration', 'type' => 'select', 'options' => ['on' => 'Enabled', 'off' => 'Disabled']],
        ]],
    ],
]);
