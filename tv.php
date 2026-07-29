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

if (isset($_POST['buy_tv'])) {
    $provider = trim($_POST['provider']);
    $plan_raw = trim($_POST['plan']);
    $smartcard = trim($_POST['smartcard']);
    $pin = trim($_POST['pin']);

    $plan_parts = explode('|', $plan_raw);
    $plan_name = $plan_parts[1] ?? '';
    $amount = floatval($plan_parts[2] ?? 0);

    if (empty($provider) || empty($plan_raw) || empty($smartcard) || empty($pin)) {
        $message = "Please complete all fields.";
    } elseif (!vtu_verify_pin($pin, $user['transaction_pin'])) {
        $message = "Invalid Transaction PIN.";
    } elseif ($amount <= 0 || !isset($cable_providers[$provider])) {
        $message = "Invalid plan selected.";
    } elseif ($user['balance'] < $amount) {
        $message = "Insufficient wallet balance.";
    } else {
        $res = vtu_process_service_purchase(
            $conn, $user, $user_id, 'TV', $provider, $smartcard, $amount,
            "$provider - $plan_name", 'Cable TV API'
        );
        $message = $res['message'];
        $message_type = $res['ok'] ? 'success' : 'error';
    }
    if (empty($message_type)) $message_type = vtu_alert_class($message);
}

$tv_plans_js = [];
foreach ($cable_providers as $key => $p) {
    $tv_plans_js[$key] = $p['plans'];
}

$tips = [
    'Verify smartcard/IUC number before paying',
    'Subscription renews instantly on success',
    'Ensure sufficient wallet balance',
    'Keep your transaction reference for support',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cable TV — MYVTU</title>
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
        <h1>Cable TV Subscription</h1>
        <p>Pay for DStv, GOtv, StarTimes &amp; Showmax instantly</p>
    </div>

    <div class="service-layout">
        <div class="service-card">
            <h3><i class="bi bi-tv"></i> Subscribe Cable TV</h3>

            <?php if (!empty($message)): ?>
            <div class="service-alert <?php echo $message_type; ?>">
                <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>

            <form method="POST" id="tvForm">
                <div class="form-section">
                    <div class="form-section-label">Select Provider <span>Tap to choose</span></div>
                    <div class="provider-grid">
                        <?php foreach ($cable_providers as $key => $p): ?>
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

                <div class="form-section">
                    <div class="form-section-label">Choose Package <span>Tap a plan</span></div>
                    <div class="plans-grid" id="plansGrid">
                        <div class="plans-empty"><i class="bi bi-tv"></i> Select a provider first</div>
                    </div>
                    <input type="hidden" name="plan" id="planHidden" value="">
                </div>

                <div class="field-group">
                    <label for="smartcard">Smartcard / IUC Number</label>
                    <div class="field-wrap">
                        <i class="bi bi-credit-card-2-front"></i>
                        <input type="text" id="smartcard" name="smartcard" placeholder="Enter smartcard number" required>
                    </div>
                </div>

                <div class="field-group">
                    <label for="pin">Transaction PIN</label>
                    <div class="field-wrap">
                        <i class="bi bi-shield-lock"></i>
                        <input type="password" id="pin" name="pin" maxlength="4" placeholder="****" required>
                    </div>
                </div>

                <button type="submit" name="buy_tv" class="btn-submit">
                    <i class="bi bi-cart-check"></i> Subscribe Now
                </button>
            </form>
        </div>

        <?php vtu_service_sidebar($user, $tips); ?>
    </div>
</main>

<script>window.VTU_TV_PLANS = <?php echo json_encode($tv_plans_js); ?>;</script>
<script src="assets/js/layout.js"></script>
<script src="assets/js/tv.js"></script>
</body>
</html>
