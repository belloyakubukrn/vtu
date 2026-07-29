<?php

require_once __DIR__ . '/referral-helper.php';

$cable_providers = [
    'DSTV' => [
        'label' => 'DStv',
        'icon'  => 'bi-tv',
        'color' => '#0033A0',
        'plans' => [
            ['id' => 'dstv-padi', 'name' => 'DStv Padi', 'amount' => 2950, 'validity' => '30 Days'],
            ['id' => 'dstv-yanga', 'name' => 'DStv Yanga', 'amount' => 4200, 'validity' => '30 Days'],
            ['id' => 'dstv-confam', 'name' => 'DStv Confam', 'amount' => 7400, 'validity' => '30 Days'],
            ['id' => 'dstv-compact', 'name' => 'DStv Compact', 'amount' => 10500, 'validity' => '30 Days'],
            ['id' => 'dstv-compact-plus', 'name' => 'DStv Compact Plus', 'amount' => 16600, 'validity' => '30 Days'],
            ['id' => 'dstv-premium', 'name' => 'DStv Premium', 'amount' => 29500, 'validity' => '30 Days'],
        ],
    ],
    'GOTV' => [
        'label' => 'GOtv',
        'icon'  => 'bi-broadcast',
        'color' => '#00A651',
        'plans' => [
            ['id' => 'gotv-smallie', 'name' => 'GOtv Smallie', 'amount' => 1575, 'validity' => '30 Days'],
            ['id' => 'gotv-jinja', 'name' => 'GOtv Jinja', 'amount' => 3300, 'validity' => '30 Days'],
            ['id' => 'gotv-jolli', 'name' => 'GOtv Jolli', 'amount' => 4850, 'validity' => '30 Days'],
            ['id' => 'gotv-max', 'name' => 'GOtv Max', 'amount' => 7200, 'validity' => '30 Days'],
            ['id' => 'gotv-supaplus', 'name' => 'GOtv Supa Plus', 'amount' => 16800, 'validity' => '30 Days'],
        ],
    ],
    'STARTIMES' => [
        'label' => 'StarTimes',
        'icon'  => 'bi-badge-hd',
        'color' => '#E30613',
        'plans' => [
            ['id' => 'star-nova', 'name' => 'Nova', 'amount' => 1700, 'validity' => '30 Days'],
            ['id' => 'star-basic', 'name' => 'Basic', 'amount' => 2600, 'validity' => '30 Days'],
            ['id' => 'star-smart', 'name' => 'Smart', 'amount' => 3500, 'validity' => '30 Days'],
            ['id' => 'star-classic', 'name' => 'Classic', 'amount' => 3800, 'validity' => '30 Days'],
            ['id' => 'star-super', 'name' => 'Super', 'amount' => 6500, 'validity' => '30 Days'],
        ],
    ],
    'SHOWMAX' => [
        'label' => 'Showmax',
        'icon'  => 'bi-play-circle',
        'color' => '#E50914',
        'plans' => [
            ['id' => 'showmax-mobile', 'name' => 'Showmax Mobile', 'amount' => 1200, 'validity' => '30 Days'],
            ['id' => 'showmax-all', 'name' => 'Showmax All Devices', 'amount' => 2900, 'validity' => '30 Days'],
        ],
    ],
];

$electricity_providers = [
    'IKEDC' => ['label' => 'Ikeja Electric', 'icon' => 'bi-lightning-charge', 'color' => '#003291'],
    'EKEDC' => ['label' => 'Eko Electric', 'icon' => 'bi-lightning', 'color' => '#038C36'],
    'AEDC'  => ['label' => 'Abuja Electric', 'icon' => 'bi-plug', 'color' => '#f59e0b'],
    'PHED'  => ['label' => 'Port Harcourt', 'icon' => 'bi-lightning-fill', 'color' => '#8b5cf6'],
    'IBEDC' => ['label' => 'Ibadan Electric', 'icon' => 'bi-battery-charging', 'color' => '#ED1C24'],
    'KEDCO' => ['label' => 'Kano Electric', 'icon' => 'bi-ev-station', 'color' => '#006847'],
    'JED'   => ['label' => 'Jos Electric', 'icon' => 'bi-lightbulb', 'color' => '#0097E6'],
    'BEDC'  => ['label' => 'Benin Electric', 'icon' => 'bi-outlet', 'color' => '#64748b'],
];

function vtu_process_service_purchase($conn, &$user, $user_id, $type, $network, $phone, $amount, $description, $api_name) {
    $balance_before = $user['balance'];
    if ($amount <= 0 || $balance_before < $amount) {
        return ['ok' => false, 'message' => 'Insufficient wallet balance.'];
    }

    $balance_after = $balance_before - $amount;
    $trxid = strtoupper(substr($type, 0, 3)) . date('YmdHis') . rand(1000, 9999);

    mysqli_query($conn, "UPDATE users SET balance='$balance_after' WHERE id='$user_id'");
    mysqli_query($conn,
        "INSERT INTO transactions
        (user_id, transaction_id, type, network, phone, amount, balance_before, balance_after, status, description)
        VALUES
        ('$user_id','$trxid','$type','$network','$phone','$amount','$balance_before','$balance_after','Pending','".mysqli_real_escape_string($conn, $description)."')"
    );

    $api_query = mysqli_query($conn,
        "SELECT * FROM api_settings WHERE api_name='$api_name' AND status='Active' LIMIT 1"
    );

    if (!$api_query || mysqli_num_rows($api_query) == 0) {
        mysqli_query($conn, "UPDATE users SET balance=balance+$amount WHERE id='$user_id'");
        mysqli_query($conn, "UPDATE transactions SET status='Failed', balance_after='$balance_before' WHERE transaction_id='$trxid'");
        return ['ok' => false, 'message' => 'No API provider configured. Contact admin.'];
    }

    $result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'");
    $user = mysqli_fetch_assoc($result);
    vtu_referral_on_purchase($conn, $user_id, $amount, $trxid, $type);
    return ['ok' => true, 'message' => ucfirst($type) . ' request submitted successfully! Reference: ' . $trxid, 'trxid' => $trxid];
}

function vtu_service_sidebar($user, $tips) {
    ?>
    <div class="service-sidebar">
        <div class="sidebar-wallet">
            <p><i class="bi bi-wallet2"></i> Wallet Balance</p>
            <h2>&#8358;<?php echo number_format($user['balance'], 2); ?></h2>
            <a href="fund-wallet.php"><i class="bi bi-plus-circle"></i> Fund Wallet</a>
        </div>
        <div class="order-summary" id="orderSummary">
            <h4>Order Summary</h4>
            <div class="summary-body" id="summaryBody">
                <div class="summary-row"><span>Service</span><span id="summaryService">—</span></div>
                <div class="summary-row"><span>Details</span><span id="summaryDetails">—</span></div>
                <div class="summary-row"><span>Recipient</span><span id="summaryRecipient">—</span></div>
                <div class="summary-row total"><span>Total</span><span id="summaryTotal">&#8358;0</span></div>
            </div>
        </div>
        <div class="tips-card">
            <h4><i class="bi bi-lightbulb"></i> Quick Tips</h4>
            <ul>
                <?php foreach ($tips as $tip): ?>
                <li><i class="bi bi-check2"></i> <?php echo htmlspecialchars($tip); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php
}
