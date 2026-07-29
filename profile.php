<?php
session_start();
include 'db.php';
include 'includes/user-helper.php';
include 'includes/user-api-helper.php';

vtu_ensure_referral_schema($conn);
vtu_ensure_user_api_schema($conn);

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$message_type = "";

$result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
$user = mysqli_fetch_assoc($result);
$user_api_key = vtu_ensure_user_api_key($conn, $user_id);

if (isset($_POST['regenerate_api_key'])) {
    $user_api_key = vtu_regenerate_user_api_key($conn, $user_id);
    $message = 'API key regenerated successfully. Update your integrations with the new key.';
    $message_type = 'success';
}

if (isset($_POST['update_profile'])) {
    $fullname = trim($_POST['fullname']);
    if (empty($fullname)) {
        $message = "Full name cannot be empty.";
        $message_type = 'error';
    } else {
        $esc = mysqli_real_escape_string($conn, $fullname);
        if (mysqli_query($conn, "UPDATE users SET fullname='$esc' WHERE id='$user_id'")) {
            $_SESSION['fullname'] = $fullname;
            $message = "Profile updated successfully.";
            $message_type = 'success';
            $user['fullname'] = $fullname;
        } else {
            $message = "Failed to update profile.";
            $message_type = 'error';
        }
    }
}

if (isset($_POST['update_pin'])) {
    $current_pin = trim($_POST['current_pin']);
    $new_pin = trim($_POST['new_pin']);
    $confirm_pin = trim($_POST['confirm_pin']);

    if ($new_pin !== $confirm_pin) {
        $message = "New PIN and Confirm PIN do not match.";
        $message_type = 'error';
    } elseif (strlen($new_pin) != 4 || !ctype_digit($new_pin)) {
        $message = "PIN must be exactly 4 digits.";
        $message_type = 'error';
    } elseif (!vtu_verify_pin($current_pin, $user['transaction_pin'])) {
        $message = "Current PIN is incorrect.";
        $message_type = 'error';
    } else {
        $hashed = password_hash($new_pin, PASSWORD_DEFAULT);
        if (mysqli_query($conn, "UPDATE users SET transaction_pin='$hashed' WHERE id='$user_id'")) {
            $message = "Transaction PIN updated successfully.";
            $message_type = 'success';
        } else {
            $message = "Failed to update PIN.";
            $message_type = 'error';
        }
    }
}

if (isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($new_password !== $confirm_password) {
        $message = "New password and confirmation do not match.";
        $message_type = 'error';
    } elseif (strlen($new_password) < 6) {
        $message = "Password must be at least 6 characters.";
        $message_type = 'error';
    } elseif (!password_verify($current_password, $user['password'])) {
        $message = "Current password is incorrect.";
        $message_type = 'error';
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        if (mysqli_query($conn, "UPDATE users SET password='$hashed' WHERE id='$user_id'")) {
            $message = "Password updated successfully.";
            $message_type = 'success';
        } else {
            $message = "Failed to update password.";
            $message_type = 'error';
        }
    }
}

$trx_stats = mysqli_query($conn,
    "SELECT COUNT(*) AS total,
        SUM(LOWER(status) IN ('success','successful')) AS successful,
        COALESCE(SUM(CASE WHEN LOWER(status) IN ('success','successful') THEN amount ELSE 0 END), 0) AS spent
     FROM transactions WHERE user_id='$user_id'"
);
$tstats = mysqli_fetch_assoc($trx_stats);

$ref_code = vtu_get_referral_code($user);
$initials = vtu_user_initials($user['fullname']);
$joined = !empty($user['created_at']) ? date('M d, Y', strtotime($user['created_at'])) : '—';
$has_va = !empty($user['account_number']);
$pin_set = !empty($user['transaction_pin']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — MYVTU</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/user-pages.css">
</head>
<body class="profile-page">

<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<main class="main-content">

    <div class="page-header">
        <div class="page-header-text">
            <h1>My Profile</h1>
            <p>Manage your account, security settings and personal information</p>
        </div>
        <a href="referrals.php" class="page-header-action">
            <i class="bi bi-people"></i> Referrals
        </a>
    </div>

    <?php if (!empty($message)): ?>
    <div class="service-alert <?php echo $message_type; ?>">
        <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <div class="profile-layout">

        <div class="profile-sidebar-card">
            <div class="profile-avatar"><?php echo htmlspecialchars($initials); ?></div>
            <div class="profile-head">
                <h2><?php echo htmlspecialchars($user['fullname']); ?></h2>
                <p class="profile-role">MYVTU Member</p>
            </div>

            <div class="profile-mini-stats">
                <div class="profile-mini-stat">
                    <h4><?php echo number_format($tstats['total']); ?></h4>
                    <span>Transactions</span>
                </div>
                <div class="profile-mini-stat">
                    <h4>&#8358;<?php echo number_format($user['balance'], 0); ?></h4>
                    <span>Balance</span>
                </div>
            </div>

            <ul class="profile-details-list">
                <li><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></li>
                <li><i class="bi bi-phone"></i> <?php echo htmlspecialchars($user['phone']); ?></li>
                <li><i class="bi bi-calendar3"></i> Joined <?php echo $joined; ?></li>
                <li><i class="bi bi-link-45deg"></i> Code <strong><?php echo htmlspecialchars($ref_code); ?></strong></li>
                <li><i class="bi bi-shield-check"></i> Status <strong><span class="status-pill active">Active</span></strong></li>
            </ul>
        </div>

        <div class="profile-main">

            <div class="profile-tabs-wrap">
                <div class="profile-tabs" id="profileTabs">
                    <button type="button" class="profile-tab active" data-tab="tab-profile">
                        <i class="bi bi-person"></i><span class="tab-text">Profile Info</span>
                    </button>
                    <button type="button" class="profile-tab" data-tab="tab-security">
                        <i class="bi bi-shield-lock"></i><span class="tab-text">Security</span>
                    </button>
                    <button type="button" class="profile-tab" data-tab="tab-password">
                        <i class="bi bi-key"></i><span class="tab-text">Password</span>
                    </button>
                    <button type="button" class="profile-tab" data-tab="tab-api">
                        <i class="bi bi-code-slash"></i><span class="tab-text">API</span>
                    </button>
                    <button type="button" class="profile-tab" data-tab="tab-pin">
                        <i class="bi bi-lock"></i><span class="tab-text">PIN</span>
                    </button>
                </div>
            </div>

            <!-- Profile Info -->
            <div class="profile-tab-panel active" id="tab-profile">
                <div class="info-card">
                    <h3><i class="bi bi-person-gear"></i> Profile Information</h3>
                    <p>Update your display name. Email and phone cannot be changed here.</p>
                    <form method="POST">
                        <div class="form-grid-2">
                            <div class="field-group">
                                <label>Full Name</label>
                                <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                            </div>
                            <div class="field-group">
                                <label>Email Address</label>
                                <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                            </div>
                            <div class="field-group">
                                <label>Phone Number</label>
                                <input type="text" value="<?php echo htmlspecialchars($user['phone']); ?>" readonly>
                            </div>
                            <div class="field-group">
                                <label>Referral Code</label>
                                <input type="text" value="<?php echo htmlspecialchars($ref_code); ?>" readonly>
                            </div>
                        </div>
                        <button type="submit" name="update_profile" class="btn-submit">
                            <i class="bi bi-check-circle"></i> Save Changes
                        </button>
                    </form>
                </div>

                <div class="info-card">
                    <h3><i class="bi bi-info-circle"></i> Account Overview</h3>
                    <div class="account-info-grid">
                        <div class="account-info-item">
                            <h4>Account Status</h4>
                            <p><span class="status-pill active">Active</span></p>
                        </div>
                        <div class="account-info-item">
                            <h4>Virtual Account</h4>
                            <p><span class="status-pill <?php echo $has_va ? 'active' : 'inactive'; ?>"><?php echo $has_va ? 'Linked' : 'Not Set'; ?></span></p>
                        </div>
                        <div class="account-info-item">
                            <h4>Transaction PIN</h4>
                            <p><span class="status-pill <?php echo $pin_set ? 'active' : 'inactive'; ?>"><?php echo $pin_set ? 'Configured' : 'Not Set'; ?></span></p>
                        </div>
                        <div class="account-info-item">
                            <h4>Successful Trx</h4>
                            <p><?php echo number_format($tstats['successful']); ?></p>
                        </div>
                        <div class="account-info-item">
                            <h4>Total Spent</h4>
                            <p>&#8358;<?php echo number_format($tstats['spent'], 0); ?></p>
                        </div>
                        <div class="account-info-item">
                            <h4>Member Since</h4>
                            <p><?php echo $joined; ?></p>
                        </div>
                    </div>
                </div>

                <?php if ($has_va): ?>
                <div class="info-card">
                    <h3><i class="bi bi-bank"></i> Virtual Account</h3>
                    <div class="account-info-grid">
                        <div class="account-info-item">
                            <h4>Bank</h4>
                            <p><?php echo htmlspecialchars($user['bank_name']); ?></p>
                        </div>
                        <div class="account-info-item">
                            <h4>Account Number</h4>
                            <p><?php echo htmlspecialchars($user['account_number']); ?></p>
                        </div>
                        <div class="account-info-item">
                            <h4>Account Name</h4>
                            <p><?php echo htmlspecialchars($user['account_name']); ?></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Security -->
            <div class="profile-tab-panel" id="tab-security">
                <div class="info-card">
                    <h3><i class="bi bi-shield-check"></i> Security Overview</h3>
                    <p>Keep your account secure with a strong password and transaction PIN.</p>
                    <div class="account-info-grid">
                        <div class="account-info-item">
                            <h4>Login Password</h4>
                            <p><span class="status-pill active">Protected</span></p>
                        </div>
                        <div class="account-info-item">
                            <h4>Transaction PIN</h4>
                            <p><span class="status-pill <?php echo $pin_set ? 'active' : 'inactive'; ?>"><?php echo $pin_set ? 'Set' : 'Not Set'; ?></span></p>
                        </div>
                        <div class="account-info-item">
                            <h4>Last Session</h4>
                            <p>Active Now</p>
                        </div>
                    </div>
                    <div class="profile-action-row">
                        <a href="#password" class="btn-submit profile-action-btn" data-switch-tab="tab-password">
                            <i class="bi bi-key"></i> Change Password
                        </a>
                        <a href="#pin" class="btn-submit profile-action-btn green" data-switch-tab="tab-pin">
                            <i class="bi bi-lock"></i> Change PIN
                        </a>
                    </div>
                </div>
            </div>

            <!-- Password -->
            <div class="profile-tab-panel" id="tab-password">
                <div class="info-card">
                    <h3><i class="bi bi-key"></i> Change Password</h3>
                    <p>Use a strong password with at least 6 characters.</p>
                    <form method="POST">
                        <div class="field-group">
                            <label>Current Password</label>
                            <input type="password" name="current_password" placeholder="Enter current password" required>
                        </div>
                        <div class="form-grid-2">
                            <div class="field-group">
                                <label>New Password</label>
                                <input type="password" name="new_password" placeholder="Enter new password" minlength="6" required>
                            </div>
                            <div class="field-group">
                                <label>Confirm Password</label>
                                <input type="password" name="confirm_password" placeholder="Confirm new password" minlength="6" required>
                            </div>
                        </div>
                        <button type="submit" name="update_password" class="btn-submit">
                            <i class="bi bi-shield-lock"></i> Update Password
                        </button>
                    </form>
                </div>
            </div>

            <!-- API -->
            <div class="profile-tab-panel" id="tab-api">
                <div class="info-card">
                    <h3><i class="bi bi-key"></i> Your API Key</h3>
                    <p>Use this key to connect external apps and buy data from your wallet balance.</p>
                    <div class="api-key-box">
                        <code id="userApiKey"><?php echo htmlspecialchars($user_api_key); ?></code>
                        <button type="button" class="btn-copy-api" id="copyApiKeyBtn">
                            <i class="bi bi-copy"></i> Copy
                        </button>
                    </div>
                    <p class="field-hint" style="margin-top:12px">
                        <i class="bi bi-shield-exclamation"></i> Keep your API key secure. Do not share it publicly.
                    </p>
                    <div class="profile-action-row" style="margin-top:18px">
                        <a href="api-docs.php" class="btn-submit profile-action-btn">
                            <i class="bi bi-book"></i> View API Docs
                        </a>
                        <form method="POST" style="margin:0" onsubmit="return confirm('Regenerate API key? Old integrations will stop working.');">
                            <button type="submit" name="regenerate_api_key" class="btn-submit profile-action-btn green">
                                <i class="bi bi-arrow-repeat"></i> Regenerate Key
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- PIN -->
            <div class="profile-tab-panel" id="tab-pin">
                <div class="info-card">
                    <h3><i class="bi bi-lock"></i> Change Transaction PIN</h3>
                    <p>Your 4-digit PIN is required for all VTU purchases.</p>
                    <form method="POST">
                        <div class="field-group">
                            <label>Current PIN</label>
                            <input type="password" name="current_pin" maxlength="4" pattern="[0-9]{4}" placeholder="****" required>
                        </div>
                        <div class="form-grid-2">
                            <div class="field-group">
                                <label>New PIN</label>
                                <input type="password" name="new_pin" maxlength="4" pattern="[0-9]{4}" placeholder="****" required>
                            </div>
                            <div class="field-group">
                                <label>Confirm PIN</label>
                                <input type="password" name="confirm_pin" maxlength="4" pattern="[0-9]{4}" placeholder="****" required>
                            </div>
                        </div>
                        <button type="submit" name="update_pin" class="btn-submit">
                            <i class="bi bi-check-circle"></i> Update PIN
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>

</main>

<script src="assets/js/layout.js"></script>
<script src="assets/js/profile.js"></script>
</body>
</html>
