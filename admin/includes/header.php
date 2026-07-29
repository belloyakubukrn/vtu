<?php
require_once __DIR__ . '/auth.php';
admin_require_login();
$admin = admin_user($conn);
$current = basename($_SERVER['PHP_SELF']);
$initials = admin_initials($admin['fullname'] ?? $admin['username'] ?? 'Admin');
?>
<header class="admin-header">
    <div class="admin-header-left">
        <button type="button" class="admin-menu-btn" id="adminMenuBtn" aria-label="Menu">
            <i class="bi bi-list"></i>
        </button>
        <div>
            <span class="admin-brand">MYVTU Admin</span>
            <span class="admin-brand-sub">Control Panel</span>
        </div>
    </div>
    <div class="admin-header-right">
        <a href="../dashboard.php" class="admin-icon-btn" title="User Site">
            <i class="bi bi-box-arrow-up-right"></i>
        </a>
        <div class="admin-profile-wrap">
            <button type="button" class="admin-avatar" id="adminProfileBtn"><?php echo htmlspecialchars($initials); ?></button>
            <div class="admin-dropdown" id="adminDropdown">
                <div class="admin-dropdown-head">
                    <strong><?php echo htmlspecialchars($admin['fullname'] ?? $admin['username'] ?? 'Admin'); ?></strong>
                    <small><?php echo htmlspecialchars($admin['email'] ?? ''); ?></small>
                </div>
                <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </div>
</header>
<div class="admin-overlay" id="adminOverlay"></div>
