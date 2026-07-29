<?php
require_once __DIR__ . '/includes/settings-page.php';
admin_render_settings_page([
    'title' => 'Referral Help & Guide',
    'icon' => 'bi-question-circle',
    'subtitle' => 'Help content shown to users on the referrals page',
    'save_key' => 'save_referral_help',
    'defaults' => [
        'referral_help_title' => 'How Referrals Work',
        'referral_help_intro' => 'Invite friends to MYVTU and earn commissions when they fund their wallet or buy airtime and data.',
        'referral_help_step1' => 'Copy your unique referral link or code from the Referrals page.',
        'referral_help_step2' => 'Share it with friends via WhatsApp, social media, or SMS.',
        'referral_help_step3' => 'When they register and fund their wallet, you earn a commission automatically.',
        'referral_help_step4' => 'Withdraw your referral earnings to your main wallet anytime.',
        'referral_help_faq1_q' => 'When do I get paid?',
        'referral_help_faq1_a' => 'Commissions are credited instantly after your referral completes a qualifying transaction.',
        'referral_help_faq2_q' => 'Is there a minimum withdrawal?',
        'referral_help_faq2_a' => 'Yes. Check Referral Settings for the current minimum withdrawal amount.',
        'referral_help_faq3_q' => 'Can I refer myself?',
        'referral_help_faq3_a' => 'No. Self-referrals are not allowed and may lead to account suspension.',
    ],
    'fields' => [
        ['name' => 'referral_help_title', 'label' => 'Page Title', 'type' => 'text'],
        ['name' => 'referral_help_intro', 'label' => 'Introduction', 'type' => 'textarea', 'rows' => 3],
        ['name' => 'referral_help_step1', 'label' => 'Step 1', 'type' => 'text'],
        ['name' => 'referral_help_step2', 'label' => 'Step 2', 'type' => 'text'],
        ['name' => 'referral_help_step3', 'label' => 'Step 3', 'type' => 'text'],
        ['name' => 'referral_help_step4', 'label' => 'Step 4', 'type' => 'text'],
        ['type' => 'row', 'fields' => [
            ['name' => 'referral_help_faq1_q', 'label' => 'FAQ 1 — Question', 'type' => 'text'],
            ['name' => 'referral_help_faq1_a', 'label' => 'FAQ 1 — Answer', 'type' => 'text'],
        ]],
        ['type' => 'row', 'fields' => [
            ['name' => 'referral_help_faq2_q', 'label' => 'FAQ 2 — Question', 'type' => 'text'],
            ['name' => 'referral_help_faq2_a', 'label' => 'FAQ 2 — Answer', 'type' => 'text'],
        ]],
        ['type' => 'row', 'fields' => [
            ['name' => 'referral_help_faq3_q', 'label' => 'FAQ 3 — Question', 'type' => 'text'],
            ['name' => 'referral_help_faq3_a', 'label' => 'FAQ 3 — Answer', 'type' => 'text'],
        ]],
    ],
    'tips' => [
        'This content can be displayed on the user Referrals page.',
        'Keep steps short and easy to follow for mobile users.',
    ],
]);
