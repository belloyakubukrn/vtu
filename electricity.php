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

$result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
$user = mysqli_fetch_assoc($result);

if (isset($_POST['buy_electricity'])) {
    $provider = trim($_POST['provider']);
    $meter_type = trim($_POST['meter_type']);
    $meter = trim($_POST['meter']);
    $amount = floatval($_POST['amount']);
    $phone = trim($_POST['phone']);
    $pin = trim($_POST['pin']);

    if (empty($provider) || empty($meter) || empty($amount) || empty($phone) || empty($pin)) {
        $message = "Please complete all fields.";
    } elseif (!vtu_verify_pin($pin, $user['transaction_pin'])) {
        $message = "Invalid Transaction PIN.";
    } elseif ($amount < 500) {
        $message = "Minimum amount is ₦500.";
    } elseif (!isset($electricity_providers[$provider])) {
        $message = "Invalid electricity provider.";
    } elseif ($user['balance'] < $amount) {
        $message = "Insufficient wallet balance.";
    } else {
        $desc = "$provider $meter_type - Meter: $meter";
        $res = vtu_process_service_purchase(
            $conn, $user, $user_id, 'Electricity', $provider, $meter, $amount,
            $desc, 'Electricity API'
        );
        $message = $res['message'];
        $message_type = $res['ok'] ? 'success' : 'error';
    }
    if (empty($message_type)) $message_type = vtu_alert_class($message);
}

$tips = [
    'Verify meter number before payment',
    'Prepaid meters receive token via SMS',
    'Minimum purchase is ₦500',
    'Save your token after successful payment',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Electricity — MYVTU</title>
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
        <h1>Pay Electricity Bill</h1>
        <p>Buy prepaid &amp; postpaid tokens for all major DISCOs</p>
    </div>

    <div class="service-layout">
        <div class="service-card">
            <h3><i class="bi bi-lightning-charge"></i> Electricity Payment</h3>

            <?php if (!empty($message)): ?>
            <div class="service-alert <?php echo $message_type; ?>">
                <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>

            <form method="POST" id="elecForm">
                <div class="form-section">
                    <div class="form-section-label">Meter Type</div>
                    <div class="meter-type-tabs">
                        <button type="button" class="meter-type-tab active" data-type="Prepaid">Prepaid</button>
                        <button type="button" class="meter-type-tab" data-type="Postpaid">Postpaid</button>
                    </div>
                    <input type="hidden" name="meter_type" id="meterType" value="Prepaid">
                </div>

                <div class="form-section">
                    <div class="form-section-label">Select DISCO <span>Tap to choose</span></div>
                    <div class="provider-grid cols-2">
                        <?php foreach ($electricity_providers as $key => $p): ?>
                        <label class="provider-option">
                            <input type="radio" name="provider" value="<?php echo htmlspecialchars($key); ?>" required>
                            <div class="provider-box">
                                <i class="bi <?php echo $p['icon']; ?>" style="color:<?php echo $p['color']; ?>"></i>
                                <span><?php echo htmlspecialchars($p['label']); ?></span>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="field-group">
                    <label for="meter">Meter Number</label>
                    <div class="field-wrap">
                        <i class="bi bi-upc-scan"></i>
                        <input type="text" id="meter" name="meter" placeholder="Enter meter number" required>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-label">Amount</div>
                    <div class="amount-chips">
                        <button type="button" class="amount-chip" data-amount="1000">₦1,000</button>
                        <button type="button" class="amount-chip" data-amount="2000">₦2,000</button>
                        <button type="button" class="amount-chip" data-amount="5000">₦5,000</button>
                        <button type="button" class="amount-chip" data-amount="10000">₦10,000</button>
                    </div>
                    <div class="field-group">
                        <label for="amount">Custom Amount (₦)</label>
                        <div class="field-wrap">
                            <i class="bi bi-currency-exchange"></i>
                            <input type="number" id="amount" name="amount" min="500" placeholder="Enter amount" required>
                        </div>
                    </div>
                </div>

                <div class="field-group">
                    <label for="phone">Phone Number (for token SMS)</label>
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

                <button type="submit" name="buy_electricity" class="btn-submit">
                    <i class="bi bi-lightning"></i> Pay Electricity
                </button>
            </form>
        </div>

        <?php vtu_service_sidebar($user, $tips); ?>
    </div>
</main>

<script src="assets/js/layout.js"></script>
<script src="assets/js/electricity.js"></script>
</body>
</html>
