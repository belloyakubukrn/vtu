<?php
require_once __DIR__ . '/includes/settings-page.php';
admin_render_settings_page([
    'title' => 'Email Settings',
    'icon' => 'bi-envelope',
    'subtitle' => 'SMTP and outbound email configuration',
    'save_key' => 'save_email',
    'defaults' => [
        'email_enabled' => 'off',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_username' => '',
        'smtp_password' => '',
        'smtp_encryption' => 'tls',
        'email_from_name' => 'MYVTU',
        'email_from_address' => 'noreply@myvtu.com',
    ],
    'fields' => [
        ['name' => 'email_enabled', 'label' => 'Email Notifications', 'type' => 'select', 'options' => ['off' => 'Disabled', 'on' => 'Enabled']],
        ['type' => 'row', 'fields' => [
            ['name' => 'smtp_host', 'label' => 'SMTP Host', 'type' => 'text', 'placeholder' => 'smtp.gmail.com'],
            ['name' => 'smtp_port', 'label' => 'SMTP Port', 'type' => 'number'],
        ]],
        ['type' => 'row', 'fields' => [
            ['name' => 'smtp_username', 'label' => 'SMTP Username', 'type' => 'text'],
            ['name' => 'smtp_password', 'label' => 'SMTP Password', 'type' => 'password', 'placeholder' => 'Leave blank to keep existing'],
        ]],
        ['name' => 'smtp_encryption', 'label' => 'Encryption', 'type' => 'select', 'options' => ['tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'None']],
        ['type' => 'row', 'fields' => [
            ['name' => 'email_from_name', 'label' => 'From Name', 'type' => 'text'],
            ['name' => 'email_from_address', 'label' => 'From Email', 'type' => 'email'],
        ]],
    ],
    'tips' => [
        'Use TLS on port 587 for most SMTP providers.',
        'Test email after saving by triggering a user notification.',
    ],
    'password_fields' => ['smtp_password'],
]);
