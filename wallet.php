<?php
session_start();
include 'db.php';
include 'includes/transactions-helper.php';
include_once __DIR__ . '/includes/virtual-account-helper.php';
vtu_ensure_virtual_account_schema($conn);

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";
$user_id = $_SESSION['user_id'];

$result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
$user = mysqli_fetch_assoc($result);

if (isset($_POST['generate_account'])) {
    $gen = vtu_generate_virtual_account($conn, $user_id);
    if ($gen['ok']) {
        header('Location: wallet.php?generated=1#fund');
        exit();
    }
    $message = $gen['message'] ?? 'Unable to create virtual account. Please try again.';
    $message_type = 'error';
}

if (isset($_GET['generated'])) {
    $message = "Virtual account created successfully!";
    $message_type = 'success';
    $result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
    $user = mysqli_fetch_assoc($result);
}

$wallet_stats = mysqli_query($conn,
    "SELECT
        COALESCE(SUM(CASE WHEN LOWER(status) IN ('success','successful') THEN amount ELSE 0 END), 0) AS total_spent,
        COUNT(*) AS total_trx,
        COALESCE(SUM(CASE WHEN LOWER(status) IN ('success','successful') AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW()) THEN amount ELSE 0 END), 0) AS month_spent
     FROM transactions WHERE user_id='$user_id'"
);
$wstats = mysqli_fetch_assoc($wallet_stats);

$dist_q = mysqli_query($conn,
    "SELECT type,
        COALESCE(SUM(amount), 0) AS total,
        COUNT(*) AS cnt
     FROM transactions
     WHERE user_id='$user_id' AND LOWER(status) IN ('success','successful')
       AND LOWER(type) NOT IN ('fund','wallet','deposit','credit')
     GROUP BY type
     ORDER BY total DESC"
);
$distribution = [];
$dist_total = 0;
while ($row = mysqli_fetch_assoc($dist_q)) {
    $distribution[] = $row;
    $dist_total += $row['total'];
}

$dist_colors = [
    'Airtime' => '#003291',
    'Data' => '#0097E6',
    'TV' => '#8b5cf6',
    'Electricity' => '#f59e0b',
    'Transfer' => '#038C36',
];

$all_trx_q = mysqli_query($conn,
    "SELECT * FROM transactions WHERE user_id='$user_id' ORDER BY id DESC LIMIT 50"
);
$payments = [];
$activity = [];
$purchases = [];

while ($row = mysqli_fetch_assoc($all_trx_q)) {
    if (vtu_is_payment($row)) {
        $payments[] = $row;
    } else {
        $purchases[] = $row;
    }
    $activity[] = $row;
}

$total_funded = 0;
foreach ($payments as $p) {
    if (in_array(strtolower($p['status']), ['success', 'successful'])) {
        $total_funded += $p['amount'];
    }
}

$payments_display = array_slice($payments, 0, 10);
$activity_display = array_slice($activity, 0, 10);
$purchases_display = array_slice($purchases, 0, 10);

function wallet_render_table($rows) {
    if (empty($rows)) return false;
    foreach ($rows as $trx) {
        $badge = vtu_status_badge($trx['status']);
        $is_credit = vtu_is_payment($trx);
        $amount_class = $is_credit ? 'amount-credit' : 'amount-debit';
        $amount_prefix = $is_credit ? '+' : '−';
        $date_fmt = date('M d, Y h:i A', strtotime($trx['created_at']));
        ?>
        <tr>
            <td>
                <div class="trx-service">
                    <div class="trx-service-icon <?php echo $is_credit ? 'fund' : vtu_trx_icon_class($trx['type'], $trx['description']); ?>">
                        <i class="bi <?php echo $is_credit ? 'bi-arrow-down-circle' : vtu_trx_icon_bi($trx['type'], $trx['description']); ?>"></i>
                    </div>
                    <div class="trx-service-text">
                        <strong><?php echo htmlspecialchars($trx['type'] ?: ($is_credit ? 'Wallet Funding' : 'Transaction')); ?></strong>
                        <small><?php echo htmlspecialchars($trx['description'] ?: $trx['phone'] ?: $trx['transaction_id']); ?></small>
                    </div>
                </div>
            </td>
            <td class="trx-amount <?php echo $amount_class; ?>"><?php echo $amount_prefix; ?>&#8358;<?php echo number_format($trx['amount'], 2); ?></td>
            <td><span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($trx['status']); ?></span></td>
            <td style="font-size:12px;color:var(--vtu-text-muted);white-space:nowrap"><?php echo $date_fmt; ?></td>
        </tr>
        <?php
    }
    return true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wallet — MYVTU</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/account.css">
</head>
<body>

<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<main class="main-content">

    <div class="page-header">
        <div class="page-header-text">
            <h1>My Wallet</h1>
            <p>Balance overview, spending breakdown &amp; transaction history</p>
        </div>
        <div class="page-actions">
            <a href="transactions.php" class="btn-outline">
                <i class="bi bi-list-ul"></i> Full History
            </a>
        </div>
    </div>

    <?php if (!empty($message)): ?>
    <div class="service-alert <?php echo $message_type; ?>">
        <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <!-- Balance Hero -->
    <div class="wallet-hero">
        <p class="wallet-hero-label"><i class="bi bi-wallet2"></i> Available Balance</p>
        <div class="wallet-hero-balance">&#8358;<?php echo number_format($user['balance'], 2); ?></div>
        <div class="wallet-hero-actions">
            <a href="#fund" class="wallet-btn-white"><i class="bi bi-plus-circle"></i> Fund Wallet</a>
            <a href="airtime.php" class="wallet-btn-outline"><i class="bi bi-phone"></i> Airtime</a>
            <a href="data.php" class="wallet-btn-outline"><i class="bi bi-wifi"></i> Data</a>
        </div>
    </div>

    <!-- Summary + Quick Links -->
    <div class="wallet-summary-row">

        <div class="wallet-panel">
            <h3><i class="bi bi-pie-chart"></i> Wallet Summary &amp; Distribution</h3>

            <div class="summary-overview">
                <div class="summary-pill credit">
                    <p>Total Funded</p>
                    <h4>&#8358;<?php echo number_format($total_funded, 0); ?></h4>
                </div>
                <div class="summary-pill debit">
                    <p>Total Spent</p>
                    <h4>&#8358;<?php echo number_format($wstats['total_spent'], 0); ?></h4>
                </div>
                <div class="summary-pill">
                    <p>This Month</p>
                    <h4>&#8358;<?php echo number_format($wstats['month_spent'], 0); ?></h4>
                </div>
            </div>

            <?php if (empty($distribution)): ?>
            <div class="distribution-empty">
                <i class="bi bi-bar-chart"></i>
                No spending data yet. Buy airtime or data to see your distribution.
            </div>
            <?php else: ?>
            <div class="distribution-list">
                <?php foreach ($distribution as $item):
                    $pct = $dist_total > 0 ? round(($item['total'] / $dist_total) * 100) : 0;
                    $color = $dist_colors[$item['type']] ?? '#64748b';
                ?>
                <div class="distribution-item">
                    <div class="distribution-meta">
                        <strong>
                            <span class="distribution-dot" style="background:<?php echo $color; ?>"></span>
                            <?php echo htmlspecialchars($item['type']); ?>
                            <small style="font-weight:400;color:var(--vtu-text-muted)">(<?php echo $item['cnt']; ?>)</small>
                        </strong>
                        <span>&#8358;<?php echo number_format($item['total'], 0); ?> · <?php echo $pct; ?>%</span>
                    </div>
                    <div class="distribution-bar">
                        <div class="distribution-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $color; ?>"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="wallet-panel quick-links-panel">
            <h3><i class="bi bi-lightning-charge"></i> Quick Links</h3>
            <div class="quick-links-grid">
                <a href="#fund" class="quick-link-item highlight">
                    <i class="bi bi-plus-circle"></i> Fund Wallet
                </a>
                <a href="airtime.php" class="quick-link-item">
                    <i class="bi bi-phone"></i> Buy Airtime
                </a>
                <a href="data.php" class="quick-link-item">
                    <i class="bi bi-wifi"></i> Buy Data
                </a>
                <a href="tv.php" class="quick-link-item">
                    <i class="bi bi-tv"></i> Cable TV
                </a>
                <a href="electricity.php" class="quick-link-item">
                    <i class="bi bi-lightning"></i> Electricity
                </a>
                <a href="transactions.php" class="quick-link-item">
                    <i class="bi bi-list-ul"></i> All Transactions
                </a>
            </div>
        </div>

    </div>

    <!-- Virtual Account Fund Strip -->
    <div class="wallet-fund-strip" id="fund">
        <div class="fund-info">
            <h4><i class="bi bi-bank"></i> Fund via Bank Transfer</h4>
            <?php if (!empty($user['account_number'])): ?>
            <p><?php echo htmlspecialchars($user['bank_name']); ?> · <?php echo htmlspecialchars($user['account_name']); ?></p>
            <?php else: ?>
            <p>Generate your virtual account to receive wallet funding</p>
            <?php endif; ?>
        </div>
        <div class="fund-account-inline">
            <?php if (!empty($user['account_number'])): ?>
            <code id="accountNumber"><?php echo htmlspecialchars($user['account_number']); ?></code>
            <button type="button" class="btn-copy-sm" id="copyAccountBtn" title="Copy"><i class="bi bi-copy"></i></button>
            <?php else: ?>
            <form method="POST" style="margin:0">
                <button type="submit" name="generate_account" class="btn-generate" style="width:auto;padding:10px 20px">
                    <i class="bi bi-plus-circle"></i> Generate Account
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tabbed History Sections -->
    <div class="data-card wallet-tabs-card">
        <div class="data-card-header">
            <h3>Transaction Records</h3>
        </div>

        <div style="padding:0 24px 16px">
            <div class="wallet-tabs">
                <button type="button" class="wallet-tab active" data-tab="tab-payments">
                    <i class="bi bi-arrow-down-circle"></i> Payment History
                    <span class="tab-count"><?php echo count($payments); ?></span>
                </button>
                <button type="button" class="wallet-tab" data-tab="tab-activity">
                    <i class="bi bi-activity"></i> Wallet Activity
                    <span class="tab-count"><?php echo count($activity); ?></span>
                </button>
                <button type="button" class="wallet-tab" data-tab="tab-recent">
                    <i class="bi bi-receipt"></i> Recent Transactions
                    <span class="tab-count"><?php echo count($purchases); ?></span>
                </button>
            </div>
        </div>

        <!-- Payment History -->
        <div class="wallet-tab-panel active" id="tab-payments">
            <?php if (empty($payments_display)): ?>
            <div class="empty-state">
                <i class="bi bi-arrow-down-circle"></i>
                <h4>No payments yet</h4>
                <p>Fund your wallet via bank transfer to see payment history here.</p>
                <a href="#fund" class="btn-primary-sm" style="display:inline-flex;margin-top:12px">
                    <i class="bi bi-plus-circle"></i> Fund Wallet
                </a>
            </div>
            <?php else: ?>
            <div class="table-wrap">
                <table class="trx-table">
                    <thead>
                        <tr>
                            <th>Payment</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody><?php wallet_render_table($payments_display); ?></tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Wallet Activity -->
        <div class="wallet-tab-panel" id="tab-activity">
            <?php if (empty($activity_display)): ?>
            <div class="empty-state">
                <i class="bi bi-activity"></i>
                <h4>No wallet activity</h4>
                <p>All credits and debits on your wallet will appear here.</p>
            </div>
            <?php else: ?>
            <div class="table-wrap">
                <table class="trx-table">
                    <thead>
                        <tr>
                            <th>Activity</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody><?php wallet_render_table($activity_display); ?></tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Recent Transactions (Purchases) -->
        <div class="wallet-tab-panel" id="tab-recent">
            <?php if (empty($purchases_display)): ?>
            <div class="empty-state">
                <i class="bi bi-receipt"></i>
                <h4>No purchases yet</h4>
                <p>Your airtime, data and bill payments will show here.</p>
                <a href="airtime.php" class="btn-primary-sm" style="display:inline-flex;margin-top:12px">
                    <i class="bi bi-phone"></i> Buy Airtime
                </a>
            </div>
            <?php else: ?>
            <div class="table-wrap">
                <table class="trx-table">
                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody><?php wallet_render_table($purchases_display); ?></tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <div class="pagination" style="border-top:1px solid var(--vtu-border)">
            <div class="pagination-info">Showing latest records per section</div>
            <a href="transactions.php" class="btn-outline" style="padding:8px 16px;font-size:13px">
                View Full History <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>

</main>

<script src="assets/js/layout.js"></script>
<script src="assets/js/wallet.js"></script>
</body>
</html>
