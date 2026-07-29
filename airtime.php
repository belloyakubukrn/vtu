<?php
session_start();
include 'db.php';
include 'includes/networks.php';
include 'includes/referral-helper.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

$result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
$user = mysqli_fetch_assoc($result);

$prefixes_json = json_encode(array_column(array_map(function($k, $v) {
    return ['network' => $k, 'prefixes' => $v['prefixes']];
}, array_keys($networks), $networks), 'prefixes', 'network'));

$logos_json = json_encode(array_column($networks, 'logo', 'label'));
$prefixes_map = [];
foreach ($networks as $key => $net) {
    $prefixes_map[$key] = $net['prefixes'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buy Airtime — MYVTU</title>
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
        <h1>Buy Airtime</h1>
        <p>Instant VTU airtime for all Nigerian networks</p>
    </div>

    <div class="service-layout">

        <div class="service-card">
            <h3><i class="bi bi-phone"></i> Airtime Purchase</h3>

            <form method="POST" id="airtimeForm">

                <div class="form-section">
                    <div class="form-section-label">
                        Select Network
                        <span>Tap to choose</span>
                    </div>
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
                    <div class="form-section-label">
                        Quick Amount
                        <span>Tap to select</span>
                    </div>
                    <div class="amount-chips">
                        <button type="button" class="amount-chip" data-amount="100">
                            <i class="bi bi-lightning-charge"></i>
                            <span class="amount-chip-value">₦100</span>
                        </button>
                        <button type="button" class="amount-chip" data-amount="200">
                            <i class="bi bi-lightning-charge"></i>
                            <span class="amount-chip-value">₦200</span>
                        </button>
                        <button type="button" class="amount-chip" data-amount="500">
                            <i class="bi bi-lightning-charge"></i>
                            <span class="amount-chip-value">₦500</span>
                        </button>
                        <button type="button" class="amount-chip" data-amount="1000">
                            <i class="bi bi-lightning-charge"></i>
                            <span class="amount-chip-value">₦1,000</span>
                        </button>
                        <button type="button" class="amount-chip" data-amount="2000">
                            <i class="bi bi-lightning-charge"></i>
                            <span class="amount-chip-value">₦2,000</span>
                        </button>
                        <button type="button" class="amount-chip" data-amount="5000">
                            <i class="bi bi-lightning-charge"></i>
                            <span class="amount-chip-value">₦5,000</span>
                        </button>
                    </div>

                    <div class="field-group">
                        <label for="amount">Amount (₦)</label>
                        <div class="field-wrap">
                            <i class="bi bi-currency-exchange"></i>
                            <input type="number" id="amount" name="amount" placeholder="Enter amount" min="50" step="1" required>
                        </div>
                        <p class="field-hint">Minimum: ₦50</p>
                    </div>
                </div>

                <div class="field-group">
                    <label for="phone">Phone Number</label>
                    <div class="field-wrap">
                        <i class="bi bi-telephone"></i>
                        <input type="tel" id="phone" name="phone" placeholder="08012345678" maxlength="11" required>
                    </div>
                    <p class="field-hint" id="networkHint"></p>
                </div>

                <div class="field-group">
                    <label for="pin">Transaction PIN</label>
                    <div class="field-wrap">
                        <i class="bi bi-shield-lock"></i>
                        <input type="password" id="pin" name="pin" maxlength="4" placeholder="Enter 4-digit PIN" required>
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="bi bi-lightning-charge"></i> Buy Airtime Now
                </button>
            </form>
        </div>

        <div class="service-sidebar">

            <div class="sidebar-wallet">
                <p><i class="bi bi-wallet2"></i> Wallet Balance</p>
                <h2>₦<?php echo number_format($user['balance'], 2); ?></h2>
                <a href="fund-wallet.php"><i class="bi bi-plus-circle"></i> Fund Wallet</a>
            </div>

            <div class="order-summary">
                <h4>Order Summary</h4>
                <div class="summary-row">
                    <span>Network</span>
                    <span class="summary-network">
                        <img id="summaryNetworkLogo" src="" alt="" style="display:none">
                        <span id="summaryNetwork">—</span>
                    </span>
                </div>
                <div class="summary-row">
                    <span>Amount</span>
                    <span id="summaryAmount">—</span>
                </div>
                <div class="summary-row">
                    <span>Phone</span>
                    <span id="summaryPhone">—</span>
                </div>
                <div class="summary-row total">
                    <span>Total</span>
                    <span id="summaryTotal">₦0</span>
                </div>
            </div>

            <div class="tips-card">
                <h4><i class="bi bi-lightbulb"></i> Quick Tips</h4>
                <ul>
                    <li><i class="bi bi-check2"></i> Select network or type phone to auto-detect</li>
                    <li><i class="bi bi-check2"></i> Use quick amount buttons for faster purchase</li>
                    <li><i class="bi bi-check2"></i> Confirm phone number before submitting</li>
                    <li><i class="bi bi-check2"></i> Ensure sufficient wallet balance</li>
                </ul>
            </div>

        </div>
    </div>

</main>

<?php include 'includes/purchase-modals.php'; ?>

<script>
window.VTU_PREFIXES = <?php echo json_encode($prefixes_map); ?>;
window.VTU_LOGOS = <?php echo json_encode(array_column($networks, 'logo', 'label')); ?>;
</script>
<script src="assets/js/layout.js"></script>
<script src="assets/js/purchase-flow.js"></script>
<script src="assets/js/airtime.js"></script>
</body>
</html>
