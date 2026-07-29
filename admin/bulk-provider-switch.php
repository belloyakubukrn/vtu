<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
admin_require_login();

$message = '';
$message_type = '';

function admin_api_service_group($name) {
    $n = strtolower($name);
    if (strpos($n, 'airtime') !== false) return 'Airtime';
    if (strpos($n, 'data') !== false) return 'Data';
    if (strpos($n, 'tv') !== false || strpos($n, 'cable') !== false) return 'Cable TV';
    if (strpos($n, 'electric') !== false) return 'Electricity';
    return 'Other';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activate_provider'])) {
    $pid = (int) ($_POST['provider_id'] ?? 0);
    $group = trim($_POST['service_group'] ?? '');

    if ($pid <= 0 || $group === '') {
        $message = 'Invalid provider selection.';
        $message_type = 'error';
    } else {
        $apis = [];
        $q = mysqli_query($conn, "SELECT id, api_name FROM api_settings");
        while ($q && ($r = mysqli_fetch_assoc($q))) {
            if (admin_api_service_group($r['api_name']) === $group) {
                $apis[] = $r;
            }
        }

        foreach ($apis as $a) {
            $id = (int) $a['id'];
            $status = ($id === $pid) ? 'Active' : 'Inactive';
            mysqli_query($conn, "UPDATE api_settings SET status='$status' WHERE id='$id'");
        }

        admin_set_setting($conn, 'active_provider_' . strtolower(str_replace(' ', '_', $group)), (string) $pid);
        $message = $group . ' provider switched successfully.';
        $message_type = 'success';
    }
}

$apis = [];
$q = mysqli_query($conn, "SELECT * FROM api_settings ORDER BY api_name");
if ($q) {
    while ($r = mysqli_fetch_assoc($q)) {
        $apis[] = $r;
    }
}

$grouped = [];
foreach ($apis as $a) {
    $g = admin_api_service_group($a['api_name'] ?? '');
    $grouped[$g][] = $a;
}

$service_order = ['Airtime', 'Data', 'Cable TV', 'Electricity', 'Other'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Provider Switch — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .provider-group { padding:20px 22px; border-bottom:1px solid var(--admin-border); }
        .provider-group:last-child { border-bottom:none; }
        .provider-group h4 { font-size:15px; margin-bottom:14px; display:flex; align-items:center; gap:8px; }
        .provider-option { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 14px; background:var(--admin-bg); border:1px solid var(--admin-border); border-radius:10px; margin-bottom:8px; flex-wrap:wrap; }
        .provider-option.active { border-color:var(--admin-accent); background:rgba(0,50,145,0.05); }
        .provider-option label { display:flex; align-items:center; gap:10px; flex:1; cursor:pointer; font-size:13px; }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-arrow-left-right"></i> Bulk Provider Switch</h1>
        <p>Set the active API provider for each service type</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-card">
        <?php if (empty($apis)): ?>
            <div class="admin-empty"><i class="bi bi-plug"></i>No API providers configured</div>
        <?php else: ?>
            <?php foreach ($service_order as $group):
                if (empty($grouped[$group])) continue;
                $items = $grouped[$group];
            ?>
            <div class="provider-group">
                <h4><i class="bi bi-hdd-network"></i> <?php echo htmlspecialchars($group); ?></h4>
                <?php foreach ($items as $a):
                    $is_active = strtolower($a['status'] ?? '') === 'active';
                ?>
                <form method="POST" class="provider-option <?php echo $is_active ? 'active' : ''; ?>">
                    <label>
                        <input type="radio" name="provider_id" value="<?php echo (int) $a['id']; ?>" <?php echo $is_active ? 'checked' : ''; ?>>
                        <span>
                            <strong><?php echo htmlspecialchars($a['api_name']); ?></strong><br>
                            <small style="color:var(--admin-muted)"><?php echo htmlspecialchars($a['api_url'] ?? ''); ?></small>
                        </span>
                    </label>
                    <input type="hidden" name="service_group" value="<?php echo htmlspecialchars($group); ?>">
                    <button type="submit" name="activate_provider" value="1" class="admin-btn-sm">
                        <?php echo $is_active ? 'Active' : 'Switch'; ?>
                    </button>
                </form>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
