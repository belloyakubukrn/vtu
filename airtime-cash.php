<?php
session_start();
include 'db.php';
include 'includes/networks.php';
include 'includes/providers.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$message_type = "";
$atc_rate = 0.75;

$result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
$user = mysqli_fetch_assoc($result);

if (isset($_POST['convert_airtime'])) {
    $network = trim($_POST['network']);
    $amount = floatval($_POST['amount']);
    $phone = trim($_POST['phone']);
    $pin = trim($_POST['pin']);

    if (empty($network) || empty($amount) || empty($phone) || empty($pin)) {
        $message = "Please complete all fields.";
    } elseif (strlen($phone) != 11) {
        $message = "Invalid phone number.";
    } elseif (!vtu_verify_pin($pin, $user['transaction_pin'])) {
        $message = "Invalid Transaction PIN.";
    } elseif ($amount < 500) {
        $message = "Minimum airtime amount is ₦500.";
    } elseif (!isset($networks[$network])) {
        $message = "Invalid network.";
    } else {
        $payout = round($amount * $atc_rate, 2);
        $trxid = 'ATC' . date('YmdHis') . rand(1000, 9999);
        $desc = "Airtime to Cash - {$network} ₦{$amount} → ₦{$payout}";

        mysqli_query($conn,
            "INSERT INTO transactions
            (user_id, transaction_id, type, network, phone, amount, balance_before, balance_after, status, description)
            VALUES
            ('$user_id','$trxid','Airtime To Cash','$network','$phone','$amount','{$user['balance']}','{$user['balance']}','Pending','$desc')"
        );

        $message = "Request submitted! You will receive ₦" . number_format($payout, 2) . " in your wallet once verified. Ref: $trxid";
        $message_type = 'success';
    }
    if (empty($message_type)) $message_type = vtu_alert_class($message);
}

$prefixes_map = [];
foreach ($networks as $key => $net) {
    $prefixes_map[$key] = $net['prefixes'];
}

$tips = [
    'Minimum conversion is ₦500 airtime',
    'Rate: 75% — you receive ₦750 for every ₦1,000 airtime',
    'Ensure the phone number has sufficient airtime balance',
    'Processing usually takes 5–30 minutes',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Airtime to Cash — MYVTU</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/services.css">
</head>
<body>
<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h1>Airtime to Cash</h1>
        <p>Convert your excess airtime to wallet money instantly</p>
    </div>

    <div class="service-layout">
        <div class="service-card">
            <h3><i class="bi bi-cash-coin"></i> Convert Airtime</h3>

            <?php if (!empty($message)): ?>
            <div class="service-alert <?php echo $message_type; ?>">
                <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>

            <div class="cash-rate-box">
                <p>Current conversion rate</p>
                <strong><?php echo ($atc_rate * 100); ?>%</strong>
            </div>

            <form method="POST" id="atcForm">
                <div class="form-section">
                    <div class="form-section-label">Select Network <span>Tap to choose</span></div>
                    <div class="network-grid">
                        <?php foreach ($networks as $key => $net): ?>
                        <label class="network-option">
                            <input type="radio" name="network" value="<?php echo htmlspecialchars($key); ?>" required>
                            <div class="network-box">
                                <img src="<?php echo htmlspecialchars($net['logo']); ?>" alt="<?php echo htmlspecialchars($net['label']); ?>">
                                <span><?php echo htmlspecialchars($net['label']); ?></span>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-label">Airtime Amount</div>
                    <div class="amount-chips">
                        <button type="button" class="amount-chip" data-amount="500">₦500</button>
                        <button type="button" class="amount-chip" data-amount="1000">₦1,000</button>
                        <button type="button" class="amount-chip" data-amount="2000">₦2,000</button>
                        <button type="button" class="amount-chip" data-amount="5000">₦5,000</button>
                    </div>
                    <div class="field-group">
                        <label for="amount">Amount to Convert (₦)</label>
                        <div class="field-wrap">
                            <i class="bi bi-phone"></i>
                            <input type="number" id="amount" name="amount" min="500" placeholder="Enter airtime amount" required>
                        </div>
                        <p class="field-hint">You receive: <strong id="receiveAmount">₦0.00</strong></p>
                    </div>
                </div>

                <div class="field-group">
                    <label for="phone">Phone Number (with airtime)</label>
                    <div class="field-wrap">
                        <i class="bi bi-telephone"></i>
                        <input type="tel" id="phone" name="phone" maxlength="11" placeholder="08012345678" required>
                    </div>
                </div>

                <div class="field-group">
                    <label for="pin">Transaction PIN</label>
                    <div class="field-wrap">
                        <i class="bi bi-shield-lock"></i>
                        <input type="password" id="pin" name="pin" maxlength="4" placeholder="****" required>
                    </div>
                </div>

                <button type="submit" name="convert_airtime" class="btn-submit">
                    <i class="bi bi-arrow-left-right"></i> Convert to Cash
                </button>
            </form>
        </div>

        <?php vtu_service_sidebar($user, $tips); ?>
    </div>
</main>

<script>window.VTU_ATC_RATE = <?php echo $atc_rate; ?>;</script>
<script src="assets/js/layout.js"></script>
<script src="assets/js/airtime-cash.js"></script>
</body>
</html>
