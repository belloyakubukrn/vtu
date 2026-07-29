<?php
require_once __DIR__ . '/includes/settings-page.php';
admin_render_settings_page([
    'title' => 'Referral Settings',
    'icon' => 'bi-share',
    'subtitle' => 'Commission rates, withdrawal rules, and referral program options',
    'save_key' => 'save_referral',
    'defaults' => [
        'referral_enabled' => 'on',
        'referral_signup_bonus' => '500',
        'referral_first_deposit_percent' => '5',
        'referral_funding_percent' => '2',
        'referral_first_purchase_percent' => '5',
        'referral_first_purchase_cap' => '1000',
        'referral_purchase_percent' => '2',
        'referral_min_withdrawal' => '500',
        'referral_milestone_enabled' => 'on',
        'referral_milestone_count' => '5',
        'referral_milestone_bonus' => '2000',
        'referral_max_levels' => '1',
        'referral_code_prefix' => 'VTU',
        'referral_auto_approve' => 'on',
    ],
    'fields' => [
        ['name' => 'referral_enabled', 'label' => 'Referral Program', 'type' => 'select', 'options' => ['on' => 'Enabled', 'off' => 'Disabled']],
        ['type' => 'row', 'fields' => [
            ['name' => 'referral_signup_bonus', 'label' => 'Signup Bonus (₦)', 'type' => 'number', 'hint' => 'Paid when someone registers with your phone number'],
            ['name' => 'referral_min_withdrawal', 'label' => 'Min Withdrawal (₦)', 'type' => 'number'],
        ]],
        ['type' => 'row', 'fields' => [
            ['name' => 'referral_first_deposit_percent', 'label' => 'First Deposit Commission (%)', 'type' => 'number', 'hint' => 'One-time when referral makes first wallet funding'],
            ['name' => 'referral_funding_percent', 'label' => 'Repeat Deposit Commission (%)', 'type' => 'number', 'hint' => 'On every deposit after the first'],
        ]],
        ['type' => 'row', 'fields' => [
            ['name' => 'referral_first_purchase_percent', 'label' => 'First Purchase Commission (%)', 'type' => 'number', 'hint' => 'One-time on referral\'s first airtime or data buy'],
            ['name' => 'referral_first_purchase_cap', 'label' => 'First Purchase Max (₦)', 'type' => 'number', 'hint' => 'Maximum commission cap on first purchase'],
        ]],
        ['type' => 'row', 'fields' => [
            ['name' => 'referral_purchase_percent', 'label' => 'Repeat Purchase Commission (%)', 'type' => 'number', 'hint' => 'On every purchase after the first'],
        ]],
        ['name' => 'referral_milestone_enabled', 'label' => 'Milestone Bonus', 'type' => 'select', 'options' => ['on' => 'Enabled', 'off' => 'Disabled']],
        ['type' => 'row', 'fields' => [
            ['name' => 'referral_milestone_count', 'label' => 'Referrals Needed', 'type' => 'number', 'hint' => 'Number of signups to unlock bonus'],
            ['name' => 'referral_milestone_bonus', 'label' => 'Milestone Reward (₦)', 'type' => 'number', 'hint' => 'One-time cash bonus when target is reached'],
        ]],
        ['type' => 'row', 'fields' => [
            ['name' => 'referral_max_levels', 'label' => 'Referral Levels', 'type' => 'select', 'options' => ['1' => 'Level 1 only', '2' => '2 Levels', '3' => '3 Levels']],
            ['name' => 'referral_code_prefix', 'label' => 'Code Prefix', 'type' => 'text', 'placeholder' => 'VTU'],
        ]],
        ['name' => 'referral_auto_approve', 'label' => 'Auto-Approve Referrals', 'type' => 'select', 'options' => ['on' => 'Yes', 'off' => 'Manual review']],
    ],
    'tips' => [
        'Each user\'s referral code is their phone number (e.g. 08012345678).',
        'Signup bonus is credited instantly when a new user registers with a referrer\'s phone number.',
        'First deposit commission is paid once per referred user on their very first wallet funding.',
        'Repeat deposit commission applies to all wallet fundings after the first.',
        'First purchase commission is paid once when a referral buys airtime or data for the first time.',
        'Repeat purchase commission applies to all purchases after the first.',
        'Milestone bonus pays once when a user reaches the referral count target.',
    ],
]);
