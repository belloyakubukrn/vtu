<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/settings-helper.php';
admin_require_login();

admin_ensure_push_broadcasts_table($conn);
admin_ensure_push_templates_table($conn);

$message = '';
$message_type = '';
$admin_id = (int) ($_SESSION['admin_id'] ?? 0);
$templates = admin_fetch_push_templates($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_push'])) {
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['message'] ?? '');
    $audience = trim($_POST['audience'] ?? 'all');
    $template_id = (int) ($_POST['template_id'] ?? 0);

    if ($title === '' || $body === '') {
        $message = 'Title and message are required.';
        $message_type = 'error';
    } else {
        $title_esc = admin_settings_esc($conn, $title);
        $body_esc = admin_settings_esc($conn, $body);
        $aud_esc = admin_settings_esc($conn, $audience);
        $tid = $template_id > 0 ? $template_id : 'NULL';

        $ok = mysqli_query($conn,
            "INSERT INTO push_broadcasts (title, message, audience, template_id, status, created_by)
             VALUES ('$title_esc', '$body_esc', '$aud_esc', $tid, 'sent', '$admin_id')"
        );

        if ($ok) {
            $push_on = admin_get_setting($conn, 'push_enabled', 'off');
            if ($push_on === 'on') {
                $message = 'Push broadcast queued for delivery.';
            } else {
                $message = 'Push broadcast saved. Enable push notifications in Push Notifications settings to deliver.';
            }
            $message_type = 'success';
        } else {
            $message = 'Failed to send push broadcast.';
            $message_type = 'error';
        }
    }
}

$broadcasts = [];
$bq = mysqli_query($conn,
    "SELECT pb.*, pt.template_name FROM push_broadcasts pb
     LEFT JOIN push_templates pt ON pt.id = pb.template_id
     ORDER BY pb.id DESC LIMIT 30"
);
if ($bq) {
    while ($row = mysqli_fetch_assoc($bq)) {
        $broadcasts[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Push Broadcast — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-broadcast-pin"></i> Push Broadcast</h1>
        <p>Send push notifications to app users</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-grid-2">
        <div class="admin-card">
            <div class="admin-card-head"><h3><i class="bi bi-send"></i> New Push Broadcast</h3></div>
            <div class="admin-card-body">
                <form method="POST">
                    <div class="admin-form-group">
                        <label>Use Template (optional)</label>
                        <select name="template_id" id="pushTemplateSelect">
                            <option value="0">Custom message</option>
                            <?php foreach ($templates as $t): ?>
                                <?php if (($t['status'] ?? '') === 'Active'): ?>
                                <option value="<?php echo (int) $t['id']; ?>"
                                    data-title="<?php echo htmlspecialchars($t['title']); ?>"
                                    data-body="<?php echo htmlspecialchars($t['body']); ?>">
                                    <?php echo htmlspecialchars($t['template_name']); ?>
                                </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label>Title *</label>
                        <input type="text" name="title" id="pushTitle" required>
                    </div>
                    <div class="admin-form-group">
                        <label>Message *</label>
                        <textarea name="message" id="pushMessage" rows="4" required></textarea>
                    </div>
                    <div class="admin-form-group">
                        <label>Audience</label>
                        <select name="audience">
                            <option value="all">All Users</option>
                            <option value="active">Active Users</option>
                            <option value="funded">Users with Balance</option>
                            <option value="agents">Agents &amp; Resellers</option>
                        </select>
                    </div>
                    <button type="submit" name="send_push" value="1" class="admin-btn" style="width:auto;padding:12px 24px;">
                        <i class="bi bi-send"></i> Send Push
                    </button>
                </form>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-clock-history"></i> Recent Push Broadcasts</h3>
                <a href="push-templates.php" class="admin-link">Templates →</a>
            </div>
            <div class="admin-table-wrap">
                <?php if (empty($broadcasts)): ?>
                    <div class="admin-empty"><i class="bi bi-broadcast-pin"></i>No push broadcasts yet</div>
                <?php else: ?>
                <table class="admin-table">
                    <thead><tr><th>Title</th><th>Audience</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($broadcasts as $b): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($b['title']); ?></strong></td>
                            <td><?php echo htmlspecialchars(ucfirst($b['audience'])); ?></td>
                            <td><span class="admin-badge success"><?php echo htmlspecialchars($b['status']); ?></span></td>
                            <td><small><?php echo date('M j, H:i', strtotime($b['created_at'] ?? 'now')); ?></small></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script src="../assets/js/admin.js"></script>
<script>
document.getElementById('pushTemplateSelect').addEventListener('change', function() {
    var opt = this.options[this.selectedIndex];
    if (this.value !== '0' && opt) {
        document.getElementById('pushTitle').value = opt.dataset.title || '';
        document.getElementById('pushMessage').value = opt.dataset.body || '';
    }
});
</script>
</body>
</html>
