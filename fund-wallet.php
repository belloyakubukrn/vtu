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

$user_id = $_SESSION['user_id'];
$message = "";
$message_type = "";

$result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
$user = mysqli_fetch_assoc($result);

if (isset($_POST['generate_account'])) {
    $gen = vtu_generate_virtual_account($conn, $user_id);
    if ($gen['ok']) {
        header('Location: fund-wallet.php?generated=1');
        exit();
    }
    $message = $gen['message'] ?? 'Unable to create virtual account. Please try again.';
    $message_type = 'error';
}

if (isset($_GET['generated'])) {
    $message = "Virtual account created successfully! You can now fund your wallet.";
    $message_type = 'success';
    $result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
    $user = mysqli_fetch_assoc($result);
}

$fund_history = [];
$fund_q = mysqli_query($conn,
    "SELECT * FROM transactions WHERE user_id='$user_id'
     AND (LOWER(type) LIKE '%fund%' OR LOWER(type) LIKE '%wallet%' OR LOWER(type) LIKE '%deposit%' OR LOWER(description) LIKE '%fund%')
     ORDER BY id DESC LIMIT 8"
);
while ($row = mysqli_fetch_assoc($fund_q)) {
    $fund_history[] = $row;
}

$has_va = !empty($user['account_number']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fund Wallet — MYVTU</title>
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
        <div class="page-header-text" style="flex:1">
            <h1>Fund Wallet</h1>
            <p>Add money to your wallet via bank transfer</p>
        </div>
        <a href="wallet.php" class="btn-outline" style="display:inline-flex;align-items:center;gap:8px;padding:10px 18px;border-radius:10px;text-decoration:none;font-size:13px;font-weight:600;color:var(--vtu-primary);border:1px solid var(--vtu-border)">
            <i class="bi bi-wallet2"></i> My Wallet
        </a>
    </div>

    <?php if (!empty($message)): ?>
    <div class="service-alert <?php echo $message_type; ?>">
        <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <div class="fund-layout">
        <div>
            <div class="fund-balance-hero">
                <p><i class="bi bi-wallet2"></i> Current Balance</p>
                <h2>&#8358;<?php echo number_format($user['balance'], 2); ?></h2>
            </div>

            <div class="fund-methods">
                <div class="fund-method-card active">
                    <i class="bi bi-bank"></i>
                    <h4>Bank Transfer</h4>
                    <p>Transfer to your virtual account</p>
                </div>
                <div class="fund-method-card">
                    <i class="bi bi-phone"></i>
                    <h4>USSD</h4>
                    <p>Use your bank USSD code</p>
                </div>
            </div>

            <div class="va-card-large">
                <h3><i class="bi bi-credit-card-2-front"></i> Your Virtual Account</h3>

                <?php if (!$has_va): ?>
                <div class="empty-state" style="padding:32px 16px">
                    <i class="bi bi-bank"></i>
                    <h4>No virtual account yet</h4>
                    <p>Generate a dedicated account number to receive wallet funding.</p>
                    <form method="POST" style="margin-top:16px">
                        <button type="submit" name="generate_account" class="btn-submit" style="width:100%;justify-content:center">
                            <i class="bi bi-plus-circle"></i> Generate Virtual Account
                        </button>
                    </form>
                </div>
                <?php else: ?>
                <div class="va-display">
                    <p class="bank"><?php echo htmlspecialchars($user['bank_name']); ?></p>
                    <p class="number" id="accountNumber"><?php echo htmlspecialchars($user['account_number']); ?></p>
                    <p class="name"><?php echo htmlspecialchars($user['account_name']); ?></p>
                </div>
                <button type="button" class="btn-submit" id="copyAccountBtn" style="width:100%;justify-content:center;margin-bottom:20px">
                    <i class="bi bi-copy"></i> Copy Number
                </button>

                <ul class="fund-steps" style="list-style:none;padding:0;margin:0">
                    <li style="display:flex;gap:14px;padding:14px 0;border-bottom:1px solid var(--vtu-border);font-size:13px">
                        <span style="width:28px;height:28px;border-radius:50%;background:var(--vtu-gradient);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0">1</span>
                        <div><strong style="display:block;color:var(--vtu-text)">Open your bank app</strong> Any Nigerian bank works</div>
                    </li>
                    <li style="display:flex;gap:14px;padding:14px 0;border-bottom:1px solid var(--vtu-border);font-size:13px">
                        <span style="width:28px;height:28px;border-radius:50%;background:var(--vtu-gradient);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0">2</span>
                        <div><strong style="display:block;color:var(--vtu-text)">Transfer any amount</strong> To the account number above</div>
                    </li>
                    <li style="display:flex;gap:14px;padding:14px 0;font-size:13px">
                        <span style="width:28px;height:28px;border-radius:50%;background:var(--vtu-gradient);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0">3</span>
                        <div><strong style="display:block;color:var(--vtu-text)">Wallet credited automatically</strong> Usually within 1–5 minutes</div>
                    </li>
                </ul>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <div class="service-card" style="margin-bottom:20px">
                <h3><i class="bi bi-info-circle"></i> Important Notes</h3>
                <ul class="tips-card" style="border:none;box-shadow:none;padding:0">
                    <li style="display:flex;gap:10px;padding:10px 0;font-size:13px;color:var(--vtu-text-muted);border-bottom:1px solid var(--vtu-border)">
                        <i class="bi bi-check2" style="color:var(--vtu-primary)"></i> Only transfer from a bank account in your name
                    </li>
                    <li style="display:flex;gap:10px;padding:10px 0;font-size:13px;color:var(--vtu-text-muted);border-bottom:1px solid var(--vtu-border)">
                        <i class="bi bi-check2" style="color:var(--vtu-primary)"></i> Minimum funding: &#8358;100
                    </li>
                    <li style="display:flex;gap:10px;padding:10px 0;font-size:13px;color:var(--vtu-text-muted);border-bottom:1px solid var(--vtu-border)">
                        <i class="bi bi-check2" style="color:var(--vtu-primary)"></i> No extra charges on deposits
                    </li>
                    <li style="display:flex;gap:10px;padding:10px 0;font-size:13px;color:var(--vtu-text-muted)">
                        <i class="bi bi-check2" style="color:var(--vtu-primary)"></i> Contact support if not credited after 30 mins
                    </li>
                </ul>
            </div>

            <div class="service-card">
                <h3><i class="bi bi-clock-history"></i> Recent Funding</h3>
                <?php if (empty($fund_history)): ?>
                <div class="empty-state" style="padding:24px">
                    <i class="bi bi-inbox"></i>
                    <p>No funding history yet</p>
                </div>
                <?php else: ?>
                <?php foreach ($fund_history as $fh): ?>
                <div class="fund-history-item">
                    <div>
                        <strong><?php echo htmlspecialchars($fh['type']); ?></strong><br>
                        <small style="color:var(--vtu-text-muted)"><?php echo date('M d, Y h:i A', strtotime($fh['created_at'])); ?></small>
                    </div>
                    <span class="amount">+&#8358;<?php echo number_format($fh['amount'], 2); ?></span>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
                <a href="transactions.php" style="display:block;text-align:center;margin-top:16px;font-size:13px;color:var(--vtu-primary);font-weight:600;text-decoration:none">
                    View All Transactions <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</main>

<script src="assets/js/layout.js"></script>
<script src="assets/js/fund-wallet.js"></script>
</body>
</html>
