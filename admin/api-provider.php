<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
admin_require_login();

$apis = [];
$q = mysqli_query($conn, "SELECT * FROM api_settings ORDER BY api_name");
if ($q) {
    while ($r = mysqli_fetch_assoc($q)) $apis[] = $r;
}

$active = 0;
foreach ($apis as $a) {
    if (strtolower($a['status'] ?? '') === 'active') $active++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Provider — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .api-key { font-family:monospace; font-size:12px; color:var(--admin-muted); }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-plug"></i> API Provider</h1>
        <p><?php echo $active; ?> of <?php echo count($apis); ?> providers active</p>
    </div>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-plug"></i></div>
            <div><p>Active</p><h3><?php echo $active; ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-hdd-network"></i></div>
            <div><p>Total</p><h3><?php echo count($apis); ?></h3></div>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card-head">
            <h3><i class="bi bi-list-ul"></i> API Providers</h3>
            <a href="bulk-provider-switch.php" class="admin-link">Bulk Switch →</a>
        </div>
        <div class="admin-table-wrap">
            <?php if (empty($apis)): ?>
                <div class="admin-empty"><i class="bi bi-plug"></i>No API providers in database. Add rows to api_settings table.</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>API URL</th>
                        <th>API Key</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($apis as $a):
                        $is_active = strtolower($a['status'] ?? '') === 'active';
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($a['api_name'] ?? '—'); ?></strong></td>
                        <td><small><?php echo htmlspecialchars($a['api_url'] ?? '—'); ?></small></td>
                        <td><span class="api-key"><?php echo $a['api_key'] ? '••••••••' . substr($a['api_key'], -4) : '—'; ?></span></td>
                        <td>
                            <span class="admin-badge <?php echo $is_active ? 'success' : 'pending'; ?>">
                                <?php echo htmlspecialchars($a['status'] ?? 'Inactive'); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
