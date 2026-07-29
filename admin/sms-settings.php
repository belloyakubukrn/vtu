<?php
require_once __DIR__ . '/includes/settings-page.php';
admin_render_settings_page([
    'title' => 'SMS Settings',
    'icon' => 'bi-chat-dots',
    'subtitle' => 'SMS gateway and OTP configuration',
    'save_key' => 'save_sms',
    'defaults' => [
        'sms_enabled' => 'off',
        'sms_provider' => 'termii',
        'sms_api_key' => '',
        'sms_sender_id' => 'MYVTU',
        'sms_api_url' => 'https://api.ng.termii.com/api/sms/send',
        'otp_enabled' => 'off',
        'otp_length' => '6',
    ],
    'fields' => [
        ['name' => 'sms_enabled', 'label' => 'SMS Notifications', 'type' => 'select', 'options' => ['off' => 'Disabled', 'on' => 'Enabled']],
        ['type' => 'row', 'fields' => [
            ['name' => 'sms_provider', 'label' => 'SMS Provider', 'type' => 'text', 'placeholder' => 'termii, bulksms, etc.'],
            ['name' => 'sms_sender_id', 'label' => 'Sender ID', 'type' => 'text'],
        ]],
        ['name' => 'sms_api_url', 'label' => 'API URL', 'type' => 'url'],
        ['name' => 'sms_api_key', 'label' => 'API Key', 'type' => 'password', 'placeholder' => 'Leave blank to keep existing'],
        ['type' => 'row', 'fields' => [
            ['name' => 'otp_enabled', 'label' => 'OTP Verification', 'type' => 'select', 'options' => ['off' => 'Disabled', 'on' => 'Enabled']],
            ['name' => 'otp_length', 'label' => 'OTP Length', 'type' => 'number'],
        ]],
    ],
    'password_fields' => ['sms_api_key'],
]);
