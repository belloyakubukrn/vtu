<?php
if(!isset($_SESSION)) session_start();

if (!empty($_SESSION['user_id']) && isset($conn)) {
    require_once __DIR__ . '/user-helper.php';
    vtu_user_touch_activity($conn, (int) $_SESSION['user_id']);
}

$fullname = $user['fullname'] ?? 'User';
$email = $user['email'] ?? '';
$initials = strtoupper(substr(trim($fullname), 0, 1));
if (strpos(trim($fullname), ' ') !== false) {
    $parts = explode(' ', trim($fullname));
    $initials = strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
}
?>

<header class="top-header">
    <div class="header-left">
        <button id="menuBtn" class="menu-btn" aria-label="Open menu">
            <i class="bi bi-list"></i>
        </button>
        <div>
            <h2 class="site-name">MYVTU</h2>
            <span class="site-tagline">Fast &amp; Reliable VTU Services</span>
        </div>
    </div>

    <div class="header-right">
        <button class="header-icon-btn" id="darkModeBtn" aria-label="Toggle dark mode">
            <i class="bi bi-moon" id="darkModeIcon"></i>
        </button>

        <a href="fund-wallet.php" class="header-icon-btn fund-btn" title="Fund Wallet">
            <i class="bi bi-wallet2"></i>
            <span>Fund Wallet</span>
        </a>

        <div class="profile-wrapper">
            <button id="profileBtn" class="profile-btn" aria-label="Profile menu">
                <?php echo htmlspecialchars($initials); ?>
            </button>

            <div class="profile-dropdown" id="profileDropdown">
                <div class="profile-info">
                    <h4><?php echo htmlspecialchars($fullname); ?></h4>
                    <p><?php echo htmlspecialchars($email); ?></p>
                </div>
                <a href="profile.php"><i class="bi bi-person"></i> My Profile</a>
                <a href="change-password.php"><i class="bi bi-lock"></i> Change Password</a>
                <a href="wallet.php"><i class="bi bi-credit-card"></i> My Wallet</a>
                <hr>
                <a href="logout.php" class="logout-link"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </div>
</header>

<div class="sidebar-overlay" id="sidebarOverlay"></div>
