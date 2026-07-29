<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/settings-helper.php';
admin_require_login();

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_version'])) {
    admin_set_setting($conn, 'app_version', trim($_POST['app_version'] ?? '1.0.0'));
    admin_set_setting($conn, 'update_notes', trim($_POST['update_notes'] ?? ''));
    $message = 'System version info updated.';
    $message_type = 'success';
}

$app_version = admin_get_setting($conn, 'app_version', '1.0.0');
$update_notes = admin_get_setting($conn, 'update_notes', '');

$db_ok = (bool) $conn;
$tables = ['users', 'transactions', 'data_plans', 'api_settings', 'funding_providers', 'service_settings'];
$table_status = [];
foreach ($tables as $t) {
    $q = mysqli_query($conn, "SHOW TABLES LIKE '$t'");
    $table_status[$t] = $q && mysqli_num_rows($q) > 0;
}

$php_version = PHP_VERSION;
$mysql_version = '—';
$mv = mysqli_query($conn, "SELECT VERSION() AS v");
if ($mv) $mysql_version = mysqli_fetch_assoc($mv)['v'];

$checks = [
    ['label' => 'Database Connection', 'ok' => $db_ok],
    ['label' => 'PHP ' . $php_version, 'ok' => version_compare(PHP_VERSION, '7.4.0', '>=')],
    ['label' => 'MySQL / MariaDB', 'ok' => $db_ok],
    ['label' => 'Admin Table', 'ok' => admin_table_exists($conn)],
    ['label' => 'Service Settings', 'ok' => $table_status['service_settings']],
    ['label' => 'Funding Providers', 'ok' => $table_status['funding_providers']],
];

$all_ok = true;
foreach ($checks as $c) {
    if (!$c['ok']) $all_ok = false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Updates — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .update-check { display:flex; align-items:center; justify-content:space-between; padding:12px 0; border-bottom:1px solid var(--admin-border); font-size:14px; }
        .update-check:last-child { border-bottom:none; }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-cloud-download"></i> System Updates</h1>
        <p>Platform version, health checks, and release notes</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-box"></i></div>
            <div><p>App Version</p><h3><?php echo htmlspecialchars($app_version); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon <?php echo $all_ok ? 'green' : 'orange'; ?>"><i class="bi bi-<?php echo $all_ok ? 'check-circle' : 'exclamation-triangle'; ?>"></i></div>
            <div><p>System Status</p><h3><?php echo $all_ok ? 'Healthy' : 'Check Required'; ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon purple"><i class="bi bi-code-slash"></i></div>
            <div><p>PHP</p><h3 style="font-size:16px;"><?php echo htmlspecialchars($php_version); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-database"></i></div>
            <div><p>Database</p><h3 style="font-size:14px;"><?php echo htmlspecialchars($mysql_version); ?></h3></div>
        </div>
    </div>

    <div class="admin-grid-2">
        <div class="admin-card">
            <div class="admin-card-head"><h3><i class="bi bi-heart-pulse"></i> System Health</h3></div>
            <div class="admin-card-body">
                <?php foreach ($checks as $c): ?>
                <div class="update-check">
                    <span><?php echo htmlspecialchars($c['label']); ?></span>
                    <span class="admin-badge <?php echo $c['ok'] ? 'success' : 'failed'; ?>"><?php echo $c['ok'] ? 'OK' : 'Issue'; ?></span>
                </div>
                <?php endforeach; ?>

                <h4 style="margin:20px 0 12px;font-size:14px;">Database Tables</h4>
                <?php foreach ($table_status as $table => $exists): ?>
                <div class="update-check">
                    <span><code><?php echo htmlspecialchars($table); ?></code></span>
                    <span class="admin-badge <?php echo $exists ? 'success' : 'pending'; ?>"><?php echo $exists ? 'Exists' : 'Missing'; ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head"><h3><i class="bi bi-journal-text"></i> Version &amp; Release Notes</h3></div>
            <div class="admin-card-body">
                <form method="POST">
                    <div class="admin-form-group">
                        <label>App Version</label>
                        <input type="text" name="app_version" value="<?php echo htmlspecialchars($app_version); ?>" placeholder="1.0.0">
                    </div>
                    <div class="admin-form-group">
                        <label>Update / Release Notes</label>
                        <textarea name="update_notes" rows="8" placeholder="What's new in this version..."><?php echo htmlspecialchars($update_notes); ?></textarea>
                    </div>
                    <button type="submit" name="save_version" value="1" class="admin-btn" style="width:auto;padding:12px 24px;">
                        <i class="bi bi-check-circle"></i> Save
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="admin-card" style="margin-top:20px;">
        <div class="admin-card-head"><h3><i class="bi bi-tools"></i> Maintenance Actions</h3></div>
        <div class="admin-card-body" style="display:flex;gap:12px;flex-wrap:wrap;">
            <a href="install.php" class="admin-btn-outline"><i class="bi bi-database-add"></i> Admin Setup</a>
            <a href="wallet-integrity.php" class="admin-btn-outline"><i class="bi bi-shield-check"></i> Run Integrity Check</a>
            <a href="general-settings.php" class="admin-btn-outline"><i class="bi bi-gear"></i> General Settings</a>
        </div>
    </div>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
