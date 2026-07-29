<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
admin_require_login();

admin_ensure_broadcasts_table($conn);

$message = '';
$message_type = '';
$admin_id = (int) ($_SESSION['admin_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_broadcast'])) {
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['message'] ?? '');
    $audience = trim($_POST['audience'] ?? 'all');

    if ($title === '' || $body === '') {
        $message = 'Title and message are required.';
        $message_type = 'error';
    } else {
        $title_esc = mysqli_real_escape_string($conn, $title);
        $body_esc = mysqli_real_escape_string($conn, $body);
        $aud_esc = mysqli_real_escape_string($conn, $audience);
        $ok = mysqli_query($conn,
            "INSERT INTO broadcasts (title, message, audience, status, created_by)
             VALUES ('$title_esc', '$body_esc', '$aud_esc', 'active', '$admin_id')"
        );
        if ($ok) {
            $message = 'Broadcast published successfully.';
            $message_type = 'success';
        } else {
            $message = 'Failed to publish broadcast.';
            $message_type = 'error';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    $bid = (int) ($_POST['broadcast_id'] ?? 0);
    $new_status = $_POST['new_status'] === 'active' ? 'active' : 'inactive';
    mysqli_query($conn, "UPDATE broadcasts SET status='$new_status' WHERE id='$bid'");
    $message = 'Broadcast status updated.';
    $message_type = 'success';
}

$broadcasts = [];
$bq = mysqli_query($conn, "SELECT * FROM broadcasts ORDER BY id DESC LIMIT 30");
if ($bq) {
    while ($row = mysqli_fetch_assoc($bq)) {
        $broadcasts[] = $row;
    }
}

$active_count = 0;
foreach ($broadcasts as $b) {
    if (strtolower($b['status']) === 'active') $active_count++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Broadcast — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-megaphone"></i> Broadcast</h1>
        <p>Send announcements and notices to your users</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-stats" style="grid-template-columns:repeat(2,1fr);margin-bottom:24px;">
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-megaphone"></i></div>
            <div><p>Total Broadcasts</p><h3><?php echo count($broadcasts); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-check-circle"></i></div>
            <div><p>Active Now</p><h3><?php echo $active_count; ?></h3></div>
        </div>
    </div>

    <div class="admin-grid-2">
        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-plus-circle"></i> New Broadcast</h3>
            </div>
            <div class="admin-card-body">
                <form method="POST" class="admin-form">
                    <div class="admin-form-group">
                        <label>Title</label>
                        <input type="text" name="title" placeholder="e.g. System Maintenance Notice" required>
                    </div>
                    <div class="admin-form-group">
                        <label>Message</label>
                        <textarea name="message" rows="5" placeholder="Write your announcement here..." required></textarea>
                    </div>
                    <div class="admin-form-group">
                        <label>Audience</label>
                        <select name="audience">
                            <option value="all">All Users</option>
                            <option value="users">Registered Users</option>
                            <option value="dashboard">Dashboard Banner</option>
                        </select>
                    </div>
                    <button type="submit" name="create_broadcast" value="1" class="admin-btn" style="width:auto;padding:12px 24px;">
                        <i class="bi bi-send"></i> Publish Broadcast
                    </button>
                </form>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-lightbulb"></i> Tips</h3>
            </div>
            <div class="admin-card-body">
                <ul class="admin-tip-list">
                    <li><i class="bi bi-check2"></i> Keep titles short and clear</li>
                    <li><i class="bi bi-check2"></i> Use broadcasts for maintenance, promos, or alerts</li>
                    <li><i class="bi bi-check2"></i> Deactivate old notices to avoid clutter</li>
                    <li><i class="bi bi-check2"></i> Dashboard audience shows on user homepage</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card-head">
            <h3><i class="bi bi-clock-history"></i> Recent Broadcasts</h3>
        </div>
        <div class="admin-table-wrap">
            <?php if (empty($broadcasts)): ?>
                <div class="admin-empty"><i class="bi bi-megaphone"></i>No broadcasts yet</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Audience</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($broadcasts as $b):
                        $is_active = strtolower($b['status']) === 'active';
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($b['title']); ?></strong><br>
                            <small style="color:var(--admin-muted)"><?php echo htmlspecialchars(strlen($b['message']) > 80 ? substr($b['message'], 0, 80) . '...' : $b['message']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars(ucfirst($b['audience'])); ?></td>
                        <td>
                            <span class="admin-badge <?php echo $is_active ? 'success' : 'pending'; ?>">
                                <?php echo htmlspecialchars(ucfirst($b['status'])); ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y H:i', strtotime($b['created_at'])); ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="broadcast_id" value="<?php echo (int) $b['id']; ?>">
                                <input type="hidden" name="new_status" value="<?php echo $is_active ? 'inactive' : 'active'; ?>">
                                <button type="submit" name="toggle_status" value="1" class="admin-btn-sm">
                                    <?php echo $is_active ? 'Deactivate' : 'Activate'; ?>
                                </button>
                            </form>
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
