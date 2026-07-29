<?php
session_start();
include 'db.php';
include 'includes/user-helper.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$fullname = $_SESSION['fullname'];
$user_id = $_SESSION['user_id'];

$result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'");
$user = mysqli_fetch_assoc($result);

if (!$user || !vtu_user_login_allowed($user)) {
    session_destroy();
    header("Location: login.php?suspended=1");
    exit();
}

vtu_user_touch_activity($conn, $user_id);

$hour = (int) date('H');
if ($hour < 12) {
    $greeting = 'Good Morning';
} elseif ($hour < 17) {
    $greeting = 'Good Afternoon';
} else {
    $greeting = 'Good Evening';
}

$support_whatsapp = '2348000000000';
$support_whatsapp_link = 'https://wa.me/' . $support_whatsapp . '?text=' . urlencode('Hello MYVTU Support, I need assistance.');
$support_channel_link = 'https://wa.me/' . $support_whatsapp;

include_once __DIR__ . '/includes/virtual-account-helper.php';
vtu_ensure_virtual_account_schema($conn);

$message = "";
$message_type = "";

if (isset($_GET['generated'])) {
    $result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
    $user = mysqli_fetch_assoc($result);
    if (!empty($user['account_number'])) {
        $message = 'Virtual account created successfully!';
        $message_type = 'success';
    }
}

if (isset($_POST['generate_account'])) {
    $gen = vtu_generate_virtual_account($conn, $user_id);
    if ($gen['ok']) {
        header('Location: dashboard.php?generated=1');
        exit();
    }
    $message = $gen['message'] ?? 'Unable to create virtual account. Please try again later.';
    $message_type = 'error';
    $result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
    $user = mysqli_fetch_assoc($result);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — MYVTU</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>

    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">

        <div class="page-header">
            <h1><?php echo $greeting; ?>, <?php echo htmlspecialchars(explode(' ', trim($user['fullname']))[0]); ?>!</h1>
            <p>Manage your wallet, buy airtime, data, and pay bills instantly.</p>
            <span class="date-badge"><i class="bi bi-calendar3"></i> <?php echo date('l, F j, Y'); ?></span>
        </div>

        <?php if(!empty($message)): ?>
        <div class="alert-banner <?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
        <?php endif; ?>

        <div class="help-support-card">
            <div class="help-support-icon">
                <i class="bi bi-headset"></i>
            </div>
            <div class="help-support-content">
                <h3>Need Help?</h3>
                <p>We're here to assist you! Reach out to our support team via WhatsApp for quick assistance.</p>
                <div class="help-support-actions">
                    <a href="<?php echo htmlspecialchars($support_whatsapp_link); ?>" target="_blank" rel="noopener" class="btn-help-whatsapp">
                        <i class="bi bi-whatsapp"></i> Chat on WhatsApp
                    </a>
                    <a href="<?php echo htmlspecialchars($support_channel_link); ?>" target="_blank" rel="noopener" class="btn-help-channel">
                        <i class="bi bi-broadcast"></i> Join Support Channel
                    </a>
                </div>
            </div>
        </div>

        <div class="cards-row">

            <div class="wallet-card">
                <p class="wallet-label"><i class="bi bi-credit-card"></i> Available Balance</p>
                <h1><span class="currency">&#8358;</span><?php echo number_format($user['balance'], 2); ?></h1>
                <div class="wallet-actions">
                    <a href="fund-wallet.php" class="btn-wallet">
                        <i class="bi bi-plus-circle"></i> Fund Wallet
                    </a>
                    <a href="transfer.php" class="btn-wallet outline">
                        <i class="bi bi-send"></i> Transfer
                    </a>
                </div>
            </div>

            <div class="virtual-card" id="virtualAccountCard">
                <?php if(empty($user['account_number'])): ?>
                <div class="virtual-card-header">
                    <h3><i class="bi bi-bank"></i> Virtual Account</h3>
                    <span class="status-badge inactive">Not Set Up</span>
                </div>
                <div class="empty-state">
                    <i class="bi bi-credit-card"></i>
                    <p>Generate a virtual account to fund your wallet via bank transfer.</p>
                    <form method="POST" id="generateAccountForm">
                        <button type="submit" name="generate_account" class="btn-generate">
                            <i class="bi bi-plus-circle"></i> Generate Virtual Account
                        </button>
                    </form>
                </div>
                <?php else: ?>
                <div class="virtual-card-header">
                    <h3><i class="bi bi-bank"></i> Virtual Account</h3>
                    <span class="status-badge">Active</span>
                </div>
                <p class="bank-name">Bank: <?php echo htmlspecialchars($user['bank_name']); ?></p>
                <div class="account-number-wrap">
                    <h2 id="accountNumber"><?php echo htmlspecialchars($user['account_number']); ?></h2>
                    <button class="btn-copy" id="copyAccountBtn" title="Copy account number">
                        <i class="bi bi-copy"></i>
                    </button>
                </div>
                <p class="account-name"><?php echo htmlspecialchars($user['account_name']); ?></p>
                <?php endif; ?>
            </div>

        </div>

        <div class="section-header">
            <h3>Quick Services</h3>
            <a href="transactions.php">View all <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="services">
            <a href="airtime.php" class="service-link">
                <div class="service-card">
                    <div class="icon airtime"><i class="bi bi-phone"></i></div>
                    <h3>Airtime</h3>
                    <p>All networks</p>
                </div>
            </a>
            <a href="data.php" class="service-link">
                <div class="service-card">
                    <div class="icon data"><i class="bi bi-wifi"></i></div>
                    <h3>Data</h3>
                    <p>Cheap data plans</p>
                </div>
            </a>
            <a href="electricity.php" class="service-link">
                <div class="service-card">
                    <div class="icon electric"><i class="bi bi-lightning"></i></div>
                    <h3>Electricity</h3>
                    <p>Pay bills</p>
                </div>
            </a>
            <a href="tv.php" class="service-link">
                <div class="service-card">
                    <div class="icon tv"><i class="bi bi-tv"></i></div>
                    <h3>Cable TV</h3>
                    <p>DSTV, GOtv &amp; more</p>
                </div>
            </a>
            <a href="transfer.php" class="service-link">
                <div class="service-card">
                    <div class="icon transfer"><i class="bi bi-send"></i></div>
                    <h3>Transfer</h3>
                    <p>Send money</p>
                </div>
            </a>
            <a href="transactions.php" class="service-link">
                <div class="service-card">
                    <div class="icon history"><i class="bi bi-list-ul"></i></div>
                    <h3>History</h3>
                    <p>View records</p>
                </div>
            </a>
        </div>

        <div class="transactions">
            <div class="section-header">
                <h3>Recent Transactions</h3>
                <a href="transactions.php">See all <i class="bi bi-arrow-right"></i></a>
            </div>

            <?php
            include_once 'includes/transactions-helper.php';
            $query = mysqli_query($conn,
                "SELECT * FROM transactions
                 WHERE user_id='$user_id' AND " . vtu_trx_sql_exclude_payments() . "
                 ORDER BY id DESC LIMIT 10"
            );
            $has_transactions = mysqli_num_rows($query) > 0;
            ?>

            <?php if($has_transactions): ?>
            <table>
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Recipient</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($trx = mysqli_fetch_assoc($query)): ?>
                    <?php
                        $badge_class = vtu_status_badge($trx['status']);
                        $is_credit = vtu_is_payment($trx);
                    ?>
                    <tr>
                        <td>
                            <div class="trx-service">
                                <div class="trx-service-icon <?php echo vtu_trx_icon_class($trx['type'], $trx['description']); ?>">
                                    <i class="bi <?php echo vtu_trx_icon_bi($trx['type'], $trx['description']); ?>"></i>
                                </div>
                                <div class="trx-service-text">
                                    <strong><?php echo htmlspecialchars(vtu_trx_service_title($trx)); ?></strong>
                                    <?php if (vtu_trx_service_subtitle($trx)): ?>
                                    <small><?php echo htmlspecialchars(vtu_trx_service_subtitle($trx)); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars(vtu_trx_recipient($trx)); ?></td>
                        <td style="font-weight:700;<?php echo $is_credit ? 'color:var(--vtu-secondary)' : ''; ?>">
                            <?php echo $is_credit ? '+' : ''; ?>&#8358;<?php echo number_format($trx['amount'], 2); ?>
                        </td>
                        <td><span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($trx['status']); ?></span></td>
                        <td style="font-size:12px;color:var(--vtu-text-muted)"><?php echo vtu_trx_date_fmt($trx['created_at']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-table">
                <i class="bi bi-inbox"></i>
                <p>No transactions yet. Start by buying airtime or data!</p>
            </div>
            <?php endif; ?>
        </div>

    </main>

    <script src="assets/js/layout.js"></script>
    <script src="assets/js/dashboard.js"></script>
</body>
</html>
