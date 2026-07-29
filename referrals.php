<?php
session_start();
include 'db.php';
include 'includes/user-helper.php';
include 'includes/referral-helper.php';

vtu_ensure_referral_schema($conn);

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$message_type = "";

$result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
$user = mysqli_fetch_assoc($result);

$ref_code = vtu_get_referral_code($user);
$ref_link = vtu_referral_link($user);
$ref_settings = vtu_referral_settings_summary($conn);
$min_withdraw = $ref_settings['min_withdrawal'] > 0 ? $ref_settings['min_withdrawal'] : 500;

$ref_balance = floatval(vtu_user_field($user, 'referral_balance', 0));
$ref_earnings = floatval(vtu_user_field($user, 'referral_earnings', 0));
$ref_withdrawn = floatval(vtu_user_field($user, 'referral_withdrawn', 0));

if (isset($_POST['withdraw_referral'])) {
    if (!vtu_user_column_exists($conn, 'referral_balance')) {
        $message = "Referral wallet is not enabled on your account yet. Contact support.";
        $message_type = 'error';
    } elseif ($ref_balance < $min_withdraw) {
        $message = "Minimum withdrawal amount is ₦" . number_format($min_withdraw, 2);
        $message_type = 'error';
    } else {
        $new_wallet = $user['balance'] + $ref_balance;
        $new_withdrawn = $ref_withdrawn + $ref_balance;

        if (vtu_user_column_exists($conn, 'referral_withdrawn')) {
            mysqli_query($conn,
                "UPDATE users SET balance='$new_wallet', referral_balance=0, referral_withdrawn='$new_withdrawn' WHERE id='$user_id'"
            );
        } else {
            mysqli_query($conn,
                "UPDATE users SET balance='$new_wallet', referral_balance=0 WHERE id='$user_id'"
            );
        }

        $message = "₦" . number_format($ref_balance, 2) . " transferred to your main wallet successfully!";
        $message_type = 'success';

        $result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
        $user = mysqli_fetch_assoc($result);
        $ref_balance = 0;
        $ref_withdrawn = floatval(vtu_user_field($user, 'referral_withdrawn', $new_withdrawn));
    }
}

$total_referrals = 0;
$referred_users = [];

if (vtu_user_column_exists($conn, 'referred_by')) {
    $ref_count_q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE referred_by='$user_id'");
    $total_referrals = mysqli_fetch_assoc($ref_count_q)['c'] ?? 0;

    $ref_list_q = mysqli_query($conn,
        "SELECT id, fullname, email, phone, created_at FROM users WHERE referred_by='$user_id' ORDER BY id DESC LIMIT 20"
    );
    while ($row = mysqli_fetch_assoc($ref_list_q)) {
        $referred_users[] = $row;
    }
}

$earnings_history = vtu_referral_earnings_history($conn, $user_id, 30);
$milestone = vtu_referral_milestone_progress($conn, $user_id);

$whatsapp_share = 'https://wa.me/?text=' . urlencode("Join MYVTU and get cheap airtime & data! Register here: " . $ref_link);
$total_earnings_display = $ref_earnings > 0 ? $ref_earnings : $ref_balance + $ref_withdrawn;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referrals — MYVTU</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/user-pages.css">
</head>
<body class="referrals-page">

<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<main class="main-content">

    <div class="page-header">
        <div class="page-header-text">
            <h1>Referral Program</h1>
            <p>Invite friends and earn rewards on every signup &amp; transaction</p>
        </div>
        <a href="wallet.php" class="page-header-action">
            <i class="bi bi-wallet2"></i> My Wallet
        </a>
    </div>

    <?php if (!empty($message)): ?>
    <div class="service-alert <?php echo $message_type; ?>">
        <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <div class="referral-top-row">

        <div class="referral-hero">
            <h2><i class="bi bi-people"></i> Share &amp; Earn</h2>
            <p>Copy your referral number or link. Earn when friends register with your number and when they fund their wallet.</p>

            <div class="referral-code-box">
                <label>Your Referral Number</label>
                <div class="referral-code-display">
                    <span id="refCode"><?php echo htmlspecialchars($ref_code); ?></span>
                    <button type="button" class="btn-copy-ref btn-copy-code" id="copyRefCode" aria-label="Copy referral code">
                        <i class="bi bi-copy"></i>
                    </button>
                </div>
            </div>

            <div class="referral-code-box referral-link-box">
                <label>Your Referral Link</label>
                <div class="referral-input-row">
                    <input type="text" id="refLink" value="<?php echo htmlspecialchars($ref_link); ?>" readonly>
                    <button type="button" class="btn-copy-ref" id="copyRefLink">
                        <i class="bi bi-copy"></i> Copy
                    </button>
                </div>
            </div>

            <div class="share-buttons">
                <a href="<?php echo htmlspecialchars($whatsapp_share); ?>" target="_blank" rel="noopener" class="share-btn whatsapp">
                    <i class="bi bi-whatsapp"></i> WhatsApp
                </a>
                <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode('Join MYVTU for cheap VTU services! ' . $ref_link); ?>" target="_blank" rel="noopener" class="share-btn twitter">
                    <i class="bi bi-twitter-x"></i> Share
                </a>
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($ref_link); ?>" target="_blank" rel="noopener" class="share-btn facebook">
                    <i class="bi bi-facebook"></i> Facebook
                </a>
            </div>
        </div>

        <div class="withdraw-panel">
            <h3><i class="bi bi-cash-coin"></i> Withdraw Earnings</h3>
            <p>Transfer referral earnings to your main wallet instantly.</p>

            <div class="withdraw-balance-box">
                <span>Available to Withdraw</span>
                <h2>&#8358;<?php echo number_format($ref_balance, 2); ?></h2>
                <small>Minimum: &#8358;<?php echo number_format($min_withdraw, 2); ?></small>
            </div>

            <form method="POST">
                <button type="submit" name="withdraw_referral" class="btn-withdraw"
                    <?php echo ($ref_balance < $min_withdraw) ? 'disabled' : ''; ?>>
                    <i class="bi bi-arrow-right-circle"></i> Withdraw to Wallet
                </button>
            </form>
        </div>

    </div>

    <div class="referral-stats">
        <div class="referral-stat">
            <div class="referral-stat-icon blue"><i class="bi bi-people"></i></div>
            <div>
                <p>Total Referrals</p>
                <h3><?php echo number_format($total_referrals); ?></h3>
            </div>
        </div>
        <div class="referral-stat">
            <div class="referral-stat-icon green"><i class="bi bi-graph-up"></i></div>
            <div>
                <p>Total Earnings</p>
                <h3>&#8358;<?php echo number_format($total_earnings_display, 0); ?></h3>
            </div>
        </div>
        <div class="referral-stat">
            <div class="referral-stat-icon orange"><i class="bi bi-wallet2"></i></div>
            <div>
                <p>Available</p>
                <h3>&#8358;<?php echo number_format($ref_balance, 0); ?></h3>
            </div>
        </div>
        <div class="referral-stat">
            <div class="referral-stat-icon purple"><i class="bi bi-bank"></i></div>
            <div>
                <p>Withdrawn</p>
                <h3>&#8358;<?php echo number_format($ref_withdrawn, 0); ?></h3>
            </div>
        </div>
    </div>

    <?php if ($milestone['enabled']): ?>
    <div class="referral-milestone-card <?php echo $milestone['claimed'] ? 'is-complete' : ''; ?>">
        <div class="referral-milestone-head">
            <div>
                <h3><i class="bi bi-trophy"></i> Milestone Bonus</h3>
                <?php if ($milestone['claimed']): ?>
                <p>You unlocked &#8358;<?php echo number_format($milestone['bonus'], 0); ?> for referring <?php echo (int) $milestone['target']; ?> people!</p>
                <?php else: ?>
                <p>Refer <?php echo (int) $milestone['target']; ?> people and earn a &#8358;<?php echo number_format($milestone['bonus'], 0); ?> bonus</p>
                <?php endif; ?>
            </div>
            <div class="referral-milestone-badge">
                <?php if ($milestone['claimed']): ?>
                <i class="bi bi-check-circle-fill"></i> Unlocked
                <?php else: ?>
                <?php echo (int) $milestone['count']; ?> / <?php echo (int) $milestone['target']; ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="referral-milestone-bar">
            <div class="referral-milestone-fill" style="width: <?php echo (int) $milestone['percent']; ?>%"></div>
        </div>
        <?php if (!$milestone['claimed'] && $milestone['remaining'] > 0): ?>
        <small class="referral-milestone-note">
            <i class="bi bi-lightning-charge"></i>
            Only <?php echo (int) $milestone['remaining']; ?> more referral<?php echo $milestone['remaining'] === 1 ? '' : 's'; ?> to go!
        </small>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="rewards-grid">
        <?php if ($ref_settings['signup_bonus'] > 0): ?>
        <div class="reward-card">
            <i class="bi bi-person-plus"></i>
            <h4>Registration — <strong>&#8358;<?php echo number_format($ref_settings['signup_bonus'], 0); ?></strong></h4>
            <p>Earn when someone signs up using your phone number</p>
        </div>
        <?php endif; ?>
        <?php if ($ref_settings['first_deposit_percent'] > 0): ?>
        <div class="reward-card">
            <i class="bi bi-wallet2"></i>
            <h4>First Deposit — <strong><?php echo rtrim(rtrim(number_format($ref_settings['first_deposit_percent'], 2), '0'), '.'); ?>%</strong></h4>
            <p>One-time commission on your referral's first wallet funding</p>
        </div>
        <?php endif; ?>
        <?php if ($ref_settings['funding_percent'] > 0): ?>
        <div class="reward-card">
            <i class="bi bi-arrow-repeat"></i>
            <h4>Future Deposits — <strong><?php echo rtrim(rtrim(number_format($ref_settings['funding_percent'], 2), '0'), '.'); ?>%</strong></h4>
            <p>Ongoing commission on every deposit after the first</p>
        </div>
        <?php endif; ?>
        <?php if ($ref_settings['first_purchase_percent'] > 0): ?>
        <div class="reward-card">
            <i class="bi bi-phone"></i>
            <h4>First VTU Purchase — <strong><?php echo rtrim(rtrim(number_format($ref_settings['first_purchase_percent'], 2), '0'), '.'); ?>%</strong></h4>
            <p>One-time commission on their first airtime or data buy<?php if ($ref_settings['first_purchase_cap'] > 0): ?> (max &#8358;<?php echo number_format($ref_settings['first_purchase_cap'], 0); ?>)<?php endif; ?></p>
        </div>
        <?php endif; ?>
        <?php if ($ref_settings['purchase_percent'] > 0): ?>
        <div class="reward-card">
            <i class="bi bi-arrow-repeat"></i>
            <h4>Future Purchases — <strong><?php echo rtrim(rtrim(number_format($ref_settings['purchase_percent'], 2), '0'), '.'); ?>%</strong></h4>
            <p>Ongoing commission on every purchase after the first</p>
        </div>
        <?php endif; ?>
        <?php if (!empty($milestone['enabled']) && !$milestone['claimed']): ?>
        <div class="reward-card">
            <i class="bi bi-trophy"></i>
            <h4>Milestone — <strong>&#8358;<?php echo number_format($milestone['bonus'], 0); ?></strong></h4>
            <p>Extra bonus when you reach <?php echo (int) $milestone['target']; ?> referrals</p>
        </div>
        <?php endif; ?>
        <div class="reward-card">
            <i class="bi bi-lightning"></i>
            <h4>Instant Withdraw</h4>
            <p>Move earnings to your main wallet anytime (min &#8358;<?php echo number_format($min_withdraw, 0); ?>)</p>
        </div>
        <div class="reward-card">
            <i class="bi bi-share"></i>
            <h4>Unlimited Referrals</h4>
            <p>No cap on how many people you can refer</p>
        </div>
    </div>

    <div class="how-it-works">
        <h3><i class="bi bi-info-circle"></i> How It Works</h3>
        <div class="how-steps">
            <div class="how-step">
                <div class="how-step-num">1</div>
                <h4>Copy Link</h4>
                <p>Copy your unique referral link or code</p>
            </div>
            <div class="how-step">
                <div class="how-step-num">2</div>
                <h4>Share</h4>
                <p>Send to friends via WhatsApp, social media or SMS</p>
            </div>
            <div class="how-step">
                <div class="how-step-num">3</div>
                <h4>They Join</h4>
                <p>Friends register and start using MYVTU</p>
            </div>
            <div class="how-step">
                <div class="how-step-num">4</div>
                <h4>You Earn</h4>
                <p>Get paid on signup, first deposit &amp; future fundings</p>
            </div>
        </div>
    </div>

    <div class="data-card">
        <div class="data-card-header">
            <div>
                <h3><i class="bi bi-people"></i> Your Referrals</h3>
                <p>People who registered using your phone number</p>
            </div>
            <span class="badge success"><?php echo $total_referrals; ?> total</span>
        </div>

        <?php if (empty($referred_users)): ?>
        <div class="empty-state">
            <i class="bi bi-people"></i>
            <h4>No referrals yet</h4>
            <p>Share your link to start building your referral network.</p>
        </div>
        <?php else: ?>
        <div class="ref-table-wrap">
        <table class="trx-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Phone</th>
                    <th>Joined</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($referred_users as $ref): ?>
                <?php $ref_status = vtu_referral_referred_user_status($conn, $ref['id']); ?>
                <tr>
                    <td>
                        <div class="referred-user">
                            <div class="referred-avatar"><?php echo vtu_user_initials($ref['fullname']); ?></div>
                            <div class="referred-user-info">
                                <strong><?php echo htmlspecialchars($ref['fullname']); ?></strong>
                                <small><?php echo htmlspecialchars($ref['email']); ?></small>
                            </div>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($ref['phone']); ?></td>
                    <td class="ref-date"><?php echo date('M d, Y', strtotime($ref['created_at'])); ?></td>
                    <td>
                        <?php if ($ref_status['first_purchase']): ?>
                        <span class="badge success">Active Buyer</span>
                        <?php elseif ($ref_status['first_deposit']): ?>
                        <span class="badge success">Funded</span>
                        <?php else: ?>
                        <span class="badge pending">Registered</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <div class="ref-mobile-list">
            <?php foreach ($referred_users as $ref): ?>
            <?php $ref_status = vtu_referral_referred_user_status($conn, $ref['id']); ?>
            <div class="ref-mobile-card">
                <div class="ref-mobile-top">
                    <div class="referred-user">
                        <div class="referred-avatar"><?php echo vtu_user_initials($ref['fullname']); ?></div>
                        <div class="referred-user-info">
                            <strong><?php echo htmlspecialchars($ref['fullname']); ?></strong>
                            <small><?php echo htmlspecialchars($ref['email']); ?></small>
                        </div>
                    </div>
                    <?php if ($ref_status['first_purchase']): ?>
                    <span class="badge success">Active Buyer</span>
                    <?php elseif ($ref_status['first_deposit']): ?>
                    <span class="badge success">Funded</span>
                    <?php else: ?>
                    <span class="badge pending">Registered</span>
                    <?php endif; ?>
                </div>
                <div class="ref-mobile-meta">
                    <div>
                        <span>Phone</span>
                        <strong><?php echo htmlspecialchars($ref['phone']); ?></strong>
                    </div>
                    <div>
                        <span>Joined</span>
                        <strong><?php echo date('M d, Y', strtotime($ref['created_at'])); ?></strong>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="data-card">
        <div class="data-card-header">
            <div>
                <h3><i class="bi bi-cash-stack"></i> Earnings History</h3>
                <p>Track all your referral commissions</p>
            </div>
        </div>
        <?php if (empty($earnings_history)): ?>
        <div class="empty-state">
            <i class="bi bi-piggy-bank"></i>
            <h4>No earnings recorded yet</h4>
            <p>Earnings will appear here when your referrals fund their wallet or make purchases.</p>
        </div>
        <?php else: ?>
        <div class="ref-table-wrap">
        <table class="trx-table">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>From</th>
                    <th>Amount</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($earnings_history as $earn): ?>
                <?php
                    $type_labels = [
                        'signup' => 'Registration Bonus',
                        'first_deposit' => 'First Deposit',
                        'funding' => 'Wallet Deposit',
                        'first_purchase' => 'First VTU Purchase',
                        'purchase' => 'Purchase',
                        'milestone' => 'Milestone Bonus',
                    ];
                    $type_key = strtolower($earn['commission_type'] ?? '');
                    $type_label = $type_labels[$type_key] ?? ucfirst($type_key);
                ?>
                <tr>
                    <td><span class="badge success"><?php echo htmlspecialchars($type_label); ?></span></td>
                    <td><?php echo htmlspecialchars($earn['referred_name'] ?? 'User #' . (int) $earn['referred_user_id']); ?></td>
                    <td><strong>&#8358;<?php echo number_format((float) $earn['amount'], 2); ?></strong></td>
                    <td class="ref-date"><?php echo date('M d, Y H:i', strtotime($earn['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

</main>

<script src="assets/js/layout.js"></script>
<script src="assets/js/referrals.js"></script>
</body>
</html>
