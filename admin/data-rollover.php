<?php
require_once __DIR__ . '/includes/settings-page.php';
admin_render_settings_page([
    'title' => 'Data Rollover',
    'icon' => 'bi-arrow-repeat',
    'subtitle' => 'Configure unused data rollover and expiry rules',
    'save_key' => 'save_rollover',
    'defaults' => [
        'data_rollover_enabled' => 'off',
        'data_rollover_days' => '7',
        'data_rollover_max_percent' => '100',
        'data_rollover_networks' => 'all',
        'data_rollover_notify' => 'on',
        'data_expiry_reminder_days' => '1',
    ],
    'fields' => [
        ['name' => 'data_rollover_enabled', 'label' => 'Data Rollover', 'type' => 'select', 'options' => ['off' => 'Disabled', 'on' => 'Enabled']],
        ['type' => 'row', 'fields' => [
            ['name' => 'data_rollover_days', 'label' => 'Rollover Window (days)', 'type' => 'number', 'hint' => 'Days unused data can roll to next cycle'],
            ['name' => 'data_rollover_max_percent', 'label' => 'Max Rollover (%)', 'type' => 'number'],
        ]],
        ['name' => 'data_rollover_networks', 'label' => 'Apply To', 'type' => 'select', 'options' => ['all' => 'All Networks', 'mtn' => 'MTN Only', 'airtel' => 'Airtel Only', 'glo' => 'Glo Only', '9mobile' => '9mobile Only']],
        ['name' => 'data_rollover_notify', 'label' => 'Notify Users on Rollover', 'type' => 'select', 'options' => ['on' => 'Yes', 'off' => 'No']],
        ['name' => 'data_expiry_reminder_days', 'label' => 'Expiry Reminder (days before)', 'type' => 'number'],
    ],
    'tips' => [
        'Rollover applies to eligible data plans configured in Data Plans.',
        'Users receive a reminder before their data expires if notifications are enabled.',
    ],
]);
