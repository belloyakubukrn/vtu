<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar" id="sidebar">
    <button class="close-btn" id="closeBtn" aria-label="Close menu">
        <i class="bi bi-x-lg"></i>
    </button>

    <div class="sidebar-brand">
        <div class="sidebar-brand-inner">
            <h3>Welcome back!</h3>
            <p><?php echo htmlspecialchars($user['fullname'] ?? 'User'); ?></p>
        </div>
    </div>

    <div class="menu-scroll">
        <div class="menu-title">Main</div>
        <ul>
            <li>
                <a href="dashboard.php" class="<?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="bi bi-house"></i> Dashboard
                </a>
            </li>
        </ul>

        <div class="menu-title">VTU Services</div>
        <ul>
            <li>
                <a href="data.php" class="<?php echo $current_page === 'data.php' ? 'active' : ''; ?>">
                    <i class="bi bi-wifi"></i> Data Services
                </a>
            </li>
            <li>
                <a href="airtime.php" class="<?php echo $current_page === 'airtime.php' ? 'active' : ''; ?>">
                    <i class="bi bi-phone"></i> Airtime
                </a>
            </li>
            <li>
                <a href="airtime-cash.php" class="<?php echo $current_page === 'airtime-cash.php' ? 'active' : ''; ?>">
                    <i class="bi bi-cash-coin"></i> Airtime To Cash
                </a>
            </li>
            <li>
                <a href="tv.php" class="<?php echo $current_page === 'tv.php' ? 'active' : ''; ?>">
                    <i class="bi bi-tv"></i> Cable TV
                </a>
            </li>
            <li>
                <a href="electricity.php" class="<?php echo $current_page === 'electricity.php' ? 'active' : ''; ?>">
                    <i class="bi bi-lightning"></i> Electricity
                </a>
            </li>
        </ul>

        <div class="menu-title">Account</div>
        <ul>
            <li>
                <a href="wallet.php" class="<?php echo $current_page === 'wallet.php' ? 'active' : ''; ?>">
                    <i class="bi bi-credit-card"></i> My Wallet
                </a>
            </li>
            <li>
                <a href="fund-wallet.php" class="<?php echo $current_page === 'fund-wallet.php' ? 'active' : ''; ?>">
                    <i class="bi bi-plus-circle"></i> Fund Wallet
                </a>
            </li>
        </ul>

        <div class="menu-title">Self Services</div>
        <ul>
            <li>
                <a href="transactions.php" class="<?php echo $current_page === 'transactions.php' ? 'active' : ''; ?>">
                    <i class="bi bi-list-ul"></i> Transactions
                </a>
            </li>
            <li>
                <a href="referrals.php" class="<?php echo $current_page === 'referrals.php' ? 'active' : ''; ?>">
                    <i class="bi bi-people"></i> Referrals
                </a>
            </li>
            <li>
                <a href="profile.php" class="<?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
                    <i class="bi bi-person"></i> Profile
                </a>
            </li>
            <li>
                <a href="api-docs.php" class="<?php echo $current_page === 'api-docs.php' ? 'active' : ''; ?>">
                    <i class="bi bi-link-45deg"></i> API Docs
                </a>
            </li>
        </ul>

        <div class="menu-title">Admin</div>
        <ul>
            <li>
                <a href="admin/dashboard.php">
                    <i class="bi bi-gear"></i> Admin Dashboard
                </a>
            </li>
        </ul>

        <div class="menu-title">Actions</div>
        <ul>
            <li>
                <a href="logout.php">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</aside>
