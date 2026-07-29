<?php
require_once __DIR__ . '/includes/settings-page.php';
admin_render_settings_page([
    'title' => 'Push Notifications',
    'icon' => 'bi-bell',
    'subtitle' => 'Firebase and push notification service configuration',
    'save_key' => 'save_push',
    'defaults' => [
        'push_enabled' => 'off',
        'push_provider' => 'firebase',
        'firebase_server_key' => '',
        'firebase_project_id' => '',
        'push_on_funding' => 'on',
        'push_on_purchase' => 'on',
        'push_on_failed' => 'on',
    ],
    'fields' => [
        ['name' => 'push_enabled', 'label' => 'Push Notifications', 'type' => 'select', 'options' => ['off' => 'Disabled', 'on' => 'Enabled']],
        ['type' => 'row', 'fields' => [
            ['name' => 'push_provider', 'label' => 'Provider', 'type' => 'select', 'options' => ['firebase' => 'Firebase', 'onesignal' => 'OneSignal']],
            ['name' => 'firebase_project_id', 'label' => 'Project ID', 'type' => 'text'],
        ]],
        ['name' => 'firebase_server_key', 'label' => 'Server Key / API Key', 'type' => 'password', 'placeholder' => 'Leave blank to keep existing'],
        ['name' => 'push_on_funding', 'label' => 'Notify on Wallet Funding', 'type' => 'select', 'options' => ['on' => 'Yes', 'off' => 'No']],
        ['name' => 'push_on_purchase', 'label' => 'Notify on Successful Purchase', 'type' => 'select', 'options' => ['on' => 'Yes', 'off' => 'No']],
        ['name' => 'push_on_failed', 'label' => 'Notify on Failed Purchase', 'type' => 'select', 'options' => ['on' => 'Yes', 'off' => 'No']],
    ],
    'password_fields' => ['firebase_server_key'],
]);
