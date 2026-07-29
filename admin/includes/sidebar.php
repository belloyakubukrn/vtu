<?php
$current = $current ?? basename($_SERVER['PHP_SELF']);

function admin_nav_active($current, $page) {
    return $current === $page ? 'active' : '';
}
?>
<aside class="admin-sidebar" id="adminSidebar">
    <button type="button" class="admin-close-btn" id="adminCloseBtn"><i class="bi bi-x-lg"></i></button>

    <div class="admin-sidebar-brand">
        <div class="brand-badge"><i class="bi bi-shield-lock"></i></div>
        <div>
            <strong>Admin Panel</strong>
            <span>MYVTU Management</span>
        </div>
    </div>

    <nav class="admin-nav">
        <div class="admin-nav-label">Overview</div>
        <a href="dashboard.php" class="<?php echo admin_nav_active($current, 'dashboard.php'); ?>">
            <i class="bi bi-grid-1x2"></i> Overview
        </a>
        <a href="broadcast.php" class="<?php echo admin_nav_active($current, 'broadcast.php'); ?>">
            <i class="bi bi-megaphone"></i> Broadcast
        </a>
        <a href="staff-roles.php" class="<?php echo admin_nav_active($current, 'staff-roles.php'); ?>">
            <i class="bi bi-person-badge"></i> Staff &amp; Roles
        </a>

        <div class="admin-nav-label">Management</div>

        <div class="admin-nav-group" data-nav-group="user">
            <button type="button" class="admin-nav-toggle" aria-expanded="false">
                <span class="admin-nav-toggle-left">
                    <i class="bi bi-person-gear"></i> User Management
                </span>
                <i class="bi bi-chevron-down admin-nav-chevron"></i>
            </button>
            <div class="admin-nav-submenu">
                <a href="users.php" class="<?php echo admin_nav_active($current, 'users.php'); ?>">
                    <i class="bi bi-people"></i> All Users
                </a>
                <a href="active-users.php" class="<?php echo admin_nav_active($current, 'active-users.php'); ?>">
                    <i class="bi bi-person-check"></i> Active Users
                </a>
                <a href="user-pin-management.php" class="<?php echo admin_nav_active($current, 'user-pin-management.php'); ?>">
                    <i class="bi bi-shield-lock"></i> User PIN Management
                </a>
                <a href="referrals-management.php" class="<?php echo admin_nav_active($current, 'referrals-management.php'); ?>">
                    <i class="bi bi-share"></i> Referrals Management
                </a>
            </div>
        </div>

        <div class="admin-nav-group" data-nav-group="transaction">
            <button type="button" class="admin-nav-toggle" aria-expanded="false">
                <span class="admin-nav-toggle-left">
                    <i class="bi bi-receipt"></i> Transaction Management
                </span>
                <i class="bi bi-chevron-down admin-nav-chevron"></i>
            </button>
            <div class="admin-nav-submenu">
                <a href="transactions.php" class="<?php echo admin_nav_active($current, 'transactions.php'); ?>">
                    <i class="bi bi-receipt-cutoff"></i> All Transactions
                </a>
                <a href="transactions-data.php" class="<?php echo admin_nav_active($current, 'transactions-data.php'); ?>">
                    <i class="bi bi-wifi"></i> Data Transactions
                </a>
                <a href="transactions-airtime.php" class="<?php echo admin_nav_active($current, 'transactions-airtime.php'); ?>">
                    <i class="bi bi-phone"></i> Airtime Transactions
                </a>
                <a href="transactions-cable.php" class="<?php echo admin_nav_active($current, 'transactions-cable.php'); ?>">
                    <i class="bi bi-tv"></i> Cable Transactions
                </a>
                <a href="transactions-electricity.php" class="<?php echo admin_nav_active($current, 'transactions-electricity.php'); ?>">
                    <i class="bi bi-lightning"></i> Electricity Transactions
                </a>
                <a href="fund-wallet-logs.php" class="<?php echo admin_nav_active($current, 'fund-wallet-logs.php'); ?>">
                    <i class="bi bi-cash-stack"></i> Fund Wallet Logs
                </a>
            </div>
        </div>

        <div class="admin-nav-group" data-nav-group="service">
            <button type="button" class="admin-nav-toggle" aria-expanded="false">
                <span class="admin-nav-toggle-left">
                    <i class="bi bi-sliders"></i> Service Management
                </span>
                <i class="bi bi-chevron-down admin-nav-chevron"></i>
            </button>
            <div class="admin-nav-submenu">
                <a href="data-networks.php" class="<?php echo admin_nav_active($current, 'data-networks.php'); ?>">
                    <i class="bi bi-broadcast"></i> Data Networks
                </a>
                <a href="data-categories.php" class="<?php echo admin_nav_active($current, 'data-categories.php'); ?>">
                    <i class="bi bi-tags"></i> Data Categories
                </a>
                <a href="data-plans.php" class="<?php echo admin_nav_active($current, 'data-plans.php'); ?>">
                    <i class="bi bi-wifi"></i> Data Plans
                </a>
                <a href="airtime-configs.php" class="<?php echo admin_nav_active($current, 'airtime-configs.php'); ?>">
                    <i class="bi bi-phone"></i> Airtime Configs
                </a>
                <a href="airtime-to-cash.php" class="<?php echo admin_nav_active($current, 'airtime-to-cash.php'); ?>">
                    <i class="bi bi-currency-exchange"></i> Airtime to Cash
                </a>
                <a href="cable-plans.php" class="<?php echo admin_nav_active($current, 'cable-plans.php'); ?>">
                    <i class="bi bi-tv"></i> Cable Plans
                </a>
                <a href="api-provider.php" class="<?php echo in_array($current, ['api-provider.php', 'api-settings.php'], true) ? 'active' : ''; ?>">
                    <i class="bi bi-plug"></i> API Provider
                </a>
                <a href="bulk-provider-switch.php" class="<?php echo admin_nav_active($current, 'bulk-provider-switch.php'); ?>">
                    <i class="bi bi-arrow-left-right"></i> Bulk Provider Switch
                </a>
            </div>
        </div>

        <div class="admin-nav-label">Wallet Monitoring</div>
        <a href="wallet-audit.php" class="<?php echo admin_nav_active($current, 'wallet-audit.php'); ?>">
            <i class="bi bi-journal-check"></i> Wallet Audit
        </a>
        <a href="wallet-integrity.php" class="<?php echo admin_nav_active($current, 'wallet-integrity.php'); ?>">
            <i class="bi bi-shield-check"></i> Integrity Checker
        </a>
        <a href="wallet-activity-log.php" class="<?php echo admin_nav_active($current, 'wallet-activity-log.php'); ?>">
            <i class="bi bi-clock-history"></i> Activity Log
        </a>

        <div class="admin-nav-label">Funding Management</div>
        <a href="funding-provider.php" class="<?php echo admin_nav_active($current, 'funding-provider.php'); ?>">
            <i class="bi bi-bank"></i> Funding Provider
        </a>
        <a href="virtual-accounts.php" class="<?php echo admin_nav_active($current, 'virtual-accounts.php'); ?>">
            <i class="bi bi-credit-card-2-front"></i> Virtual Accounts
        </a>
        <a href="wallet-funding.php" class="<?php echo in_array($current, ['wallet-funding.php', 'wallet-management.php'], true) ? 'active' : ''; ?>">
            <i class="bi bi-cash-coin"></i> Wallet Funding
        </a>

        <div class="admin-nav-label">System Settings</div>
        <a href="user-levels.php" class="<?php echo admin_nav_active($current, 'user-levels.php'); ?>">
            <i class="bi bi-layers"></i> User Levels
        </a>
        <a href="general-settings.php" class="<?php echo admin_nav_active($current, 'general-settings.php'); ?>">
            <i class="bi bi-gear-wide-connected"></i> General Settings
        </a>
        <a href="email-settings.php" class="<?php echo admin_nav_active($current, 'email-settings.php'); ?>">
            <i class="bi bi-envelope"></i> Email Settings
        </a>
        <a href="sms-settings.php" class="<?php echo admin_nav_active($current, 'sms-settings.php'); ?>">
            <i class="bi bi-chat-dots"></i> SMS Settings
        </a>
        <a href="push-notifications.php" class="<?php echo admin_nav_active($current, 'push-notifications.php'); ?>">
            <i class="bi bi-bell"></i> Push Notifications
        </a>
        <a href="push-templates.php" class="<?php echo admin_nav_active($current, 'push-templates.php'); ?>">
            <i class="bi bi-file-earmark-text"></i> Push Templates
        </a>
        <a href="push-broadcast.php" class="<?php echo admin_nav_active($current, 'push-broadcast.php'); ?>">
            <i class="bi bi-broadcast-pin"></i> Push Broadcast
        </a>
        <a href="payment-settings.php" class="<?php echo admin_nav_active($current, 'payment-settings.php'); ?>">
            <i class="bi bi-credit-card"></i> Payment Settings
        </a>
        <a href="data-rollover.php" class="<?php echo admin_nav_active($current, 'data-rollover.php'); ?>">
            <i class="bi bi-arrow-repeat"></i> Data Rollover
        </a>
        <a href="system-updates.php" class="<?php echo admin_nav_active($current, 'system-updates.php'); ?>">
            <i class="bi bi-cloud-download"></i> System Updates
        </a>

        <div class="admin-nav-group" data-nav-group="referral">
            <button type="button" class="admin-nav-toggle" aria-expanded="false">
                <span class="admin-nav-toggle-left">
                    <i class="bi bi-share"></i> Referral Settings
                </span>
                <i class="bi bi-chevron-down admin-nav-chevron"></i>
            </button>
            <div class="admin-nav-submenu">
                <a href="referral-settings.php" class="<?php echo admin_nav_active($current, 'referral-settings.php'); ?>">
                    <i class="bi bi-sliders"></i> Settings
                </a>
                <a href="referral-help-guide.php" class="<?php echo admin_nav_active($current, 'referral-help-guide.php'); ?>">
                    <i class="bi bi-question-circle"></i> Help &amp; Guide
                </a>
            </div>
        </div>

        <div class="admin-nav-label">Documentation</div>
        <a href="api-documentation.php" class="<?php echo admin_nav_active($current, 'api-documentation.php'); ?>">
            <i class="bi bi-journal-code"></i> API Documentation
        </a>

        <div class="admin-nav-label">System</div>
        <a href="install.php" class="<?php echo $current === 'install.php' ? 'active' : ''; ?>">
            <i class="bi bi-gear"></i> Setup
        </a>
        <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </nav>
</aside>
