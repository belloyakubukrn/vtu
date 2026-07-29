<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
admin_require_login();

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_pin'])) {
    $uid = (int) ($_POST['user_id'] ?? 0);
    $new_pin = trim($_POST['new_pin'] ?? '');

    if ($uid <= 0) {
        $message = 'Invalid user selected.';
        $message_type = 'error';
    } elseif (strlen($new_pin) !== 4 || !ctype_digit($new_pin)) {
        $message = 'PIN must be exactly 4 digits.';
        $message_type = 'error';
    } else {
        $hash = password_hash($new_pin, PASSWORD_DEFAULT);
        if (mysqli_query($conn, "UPDATE users SET transaction_pin='$hash' WHERE id='$uid'")) {
            $message = 'Transaction PIN reset successfully.';
            $message_type = 'success';
        } else {
            $message = 'Failed to reset PIN.';
            $message_type = 'error';
        }
    }
}

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$per_page = 15;
$offset = ($page - 1) * $per_page;

$where = '1=1';
if ($search !== '') {
    $s = mysqli_real_escape_string($conn, $search);
    $where = "(fullname LIKE '%$s%' OR email LIKE '%$s%' OR phone LIKE '%$s%')";
}

$count_q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE $where");
$total = $count_q ? (int) mysqli_fetch_assoc($count_q)['c'] : 0;
$pages = max(1, (int) ceil($total / $per_page));

$pin_set = 0;
$pin_missing = 0;
$ps = mysqli_query($conn, "SELECT COUNT(*) AS set_count FROM users WHERE transaction_pin IS NOT NULL AND transaction_pin != ''");
if ($ps) {
    $pin_set = (int) (mysqli_fetch_assoc($ps)['set_count'] ?? 0);
}
$all_users = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users");
$all_count = $all_users ? (int) mysqli_fetch_assoc($all_users)['c'] : 0;
$pin_missing = max(0, $all_count - $pin_set);

$users = [];
$q = mysqli_query($conn,
    "SELECT id, fullname, email, phone, transaction_pin, created_at FROM users
     WHERE $where ORDER BY id DESC LIMIT $per_page OFFSET $offset"
);
if ($q) {
    while ($r = mysqli_fetch_assoc($q)) {
        $users[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User PIN Management — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .admin-toolbar { display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap; }
        .admin-search { flex:1; min-width:200px; position:relative; }
        .admin-search input { width:100%; padding:12px 14px 12px 40px; border:1px solid var(--admin-border); border-radius:10px; font-size:14px; }
        .admin-search i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--admin-muted); }
        .pin-form { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
        .pin-form input[type="password"] { width:90px; padding:8px 10px; border:1px solid var(--admin-border); border-radius:8px; font-size:13px; }
        .pin-form button { padding:8px 12px; border:none; border-radius:8px; background:var(--admin-accent); color:#fff; font-size:12px; font-weight:600; cursor:pointer; }
        .admin-pagination { display:flex; gap:8px; margin-top:20px; flex-wrap:wrap; }
        .admin-pagination a, .admin-pagination span { padding:8px 14px; border-radius:8px; font-size:13px; text-decoration:none; border:1px solid var(--admin-border); color:var(--admin-text); }
        .admin-pagination .current { background:var(--admin-accent); color:#fff; border-color:var(--admin-accent); }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-shield-lock"></i> User PIN Management</h1>
        <p>View and reset user transaction PINs</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-stats" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px;">
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-people"></i></div>
            <div><p>Total Users</p><h3><?php echo number_format($all_count); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-check-circle"></i></div>
            <div><p>PIN Set</p><h3><?php echo number_format($pin_set); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon orange"><i class="bi bi-exclamation-circle"></i></div>
            <div><p>No PIN</p><h3><?php echo number_format($pin_missing); ?></h3></div>
        </div>
    </div>

    <form class="admin-toolbar" method="GET">
        <div class="admin-search">
            <i class="bi bi-search"></i>
            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search user...">
        </div>
        <button type="submit" class="admin-btn" style="width:auto;padding:12px 24px;"><i class="bi bi-search"></i> Search</button>
    </form>

    <div class="admin-card">
        <div class="admin-table-wrap">
            <?php if (empty($users)): ?>
                <div class="admin-empty"><i class="bi bi-shield-lock"></i>No users found</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Phone</th>
                        <th>PIN Status</th>
                        <th>Reset PIN</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u):
                        $has_pin = !empty($u['transaction_pin']);
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($u['fullname']); ?></strong><br>
                            <small style="color:var(--admin-muted)"><?php echo htmlspecialchars($u['email']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($u['phone'] ?? '—'); ?></td>
                        <td>
                            <span class="admin-badge <?php echo $has_pin ? 'success' : 'pending'; ?>">
                                <?php echo $has_pin ? 'Configured' : 'Not Set'; ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" class="pin-form" onsubmit="return confirm('Reset PIN for this user?');">
                                <input type="hidden" name="user_id" value="<?php echo (int) $u['id']; ?>">
                                <input type="password" name="new_pin" maxlength="4" pattern="[0-9]{4}" placeholder="****" required>
                                <button type="submit" name="reset_pin" value="1"><i class="bi bi-arrow-repeat"></i> Reset</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($pages > 1): ?>
    <div class="admin-pagination">
        <?php for ($i = 1; $i <= $pages; $i++):
            $qs = http_build_query(array_filter(['q' => $search, 'page' => $i]));
        ?>
            <?php if ($i === $page): ?>
                <span class="current"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="?<?php echo $qs; ?>"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
