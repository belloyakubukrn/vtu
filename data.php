<?php
session_start();
include 'db.php';
include 'includes/networks.php';
include 'includes/referral-helper.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

$result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'");
$user = mysqli_fetch_assoc($result);

$plans_result = mysqli_query($conn, "SELECT * FROM data_plans WHERE status='Active'");
$plans_data = [];
while($row = mysqli_fetch_assoc($plans_result)){
    $plans_data[] = $row;
}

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
    <title>Buy Data — MYVTU</title>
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
        <h1>Buy Data</h1>
        <p>Cheap data bundles for MTN, Airtel, Glo &amp; 9mobile</p>
    </div>

    <div class="service-layout">

        <div class="service-card">
            <h3><i class="bi bi-wifi"></i> Data Purchase</h3>

            <form method="POST" id="dataForm">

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
                        Data Category
                        <span>Pick a bundle type</span>
                    </div>
                    <div class="category-tabs" id="categoryTabs">
                        <div class="category-tabs-empty">
                            <i class="bi bi-layers"></i>
                            <p>Select a network first</p>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-label">
                        Choose Plan
                        <span>Tap a plan card</span>
                    </div>
                    <div class="plans-grid" id="plansGrid">
                        <div class="plans-empty">
                            <i class="bi bi-wifi"></i>
                            Select network &amp; category to view plans
                        </div>
                    </div>
                    <input type="hidden" name="plan" id="planHidden" value="">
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
                    <i class="bi bi-cart-check"></i> Buy Data Now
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
                    <span>Category</span>
                    <span id="summaryCategory">—</span>
                </div>
                <div class="summary-row">
                    <span>Plan</span>
                    <span id="summaryPlan">—</span>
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
                    <li><i class="bi bi-check2"></i> Pick your network using the logo cards</li>
                    <li><i class="bi bi-check2"></i> Choose category: SME, Gifting, etc.</li>
                    <li><i class="bi bi-check2"></i> Tap a plan card to select it</li>
                    <li><i class="bi bi-check2"></i> Phone number auto-detects your network</li>
                </ul>
            </div>

        </div>
    </div>

</main>

<?php include 'includes/purchase-modals.php'; ?>

<script>
window.VTU_PLANS = <?php echo json_encode($plans_data); ?>;
window.VTU_PREFIXES = <?php echo json_encode($prefixes_map); ?>;
window.VTU_LOGOS = <?php echo json_encode(array_column($networks, 'logo', 'label')); ?>;
</script>
<script src="assets/js/layout.js"></script>
<script src="assets/js/purchase-flow.js"></script>
<script src="assets/js/data.js"></script>
</body>
</html>
