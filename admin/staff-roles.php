<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
admin_require_login();

admin_ensure_admin_roles($conn);

$message = '';
$message_type = '';
$roles = ['super_admin', 'admin', 'support', 'viewer'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = trim($_POST['role'] ?? 'admin');

    if ($fullname === '' || $username === '' || $email === '' || $password === '') {
        $message = 'All fields are required to add staff.';
        $message_type = 'error';
    } elseif (!in_array($role, $roles, true)) {
        $message = 'Invalid role selected.';
        $message_type = 'error';
    } elseif (!admin_table_exists($conn)) {
        $message = 'Admin table not found. Run Setup first.';
        $message_type = 'error';
    } else {
        $fn = mysqli_real_escape_string($conn, $fullname);
        $un = mysqli_real_escape_string($conn, $username);
        $em = mysqli_real_escape_string($conn, $email);
        $rl = mysqli_real_escape_string($conn, $role);
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $check = mysqli_query($conn, "SELECT id FROM admins WHERE email='$em' OR username='$un' LIMIT 1");
        if ($check && mysqli_num_rows($check) > 0) {
            $message = 'Email or username already exists.';
            $message_type = 'error';
        } else {
            $ok = mysqli_query($conn,
                "INSERT INTO admins (fullname, username, email, password, role)
                 VALUES ('$fn', '$un', '$em', '$hash', '$rl')"
            );
            if ($ok) {
                $message = 'Staff member added successfully.';
                $message_type = 'success';
            } else {
                $message = 'Failed to add staff member.';
                $message_type = 'error';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $sid = (int) ($_POST['staff_id'] ?? 0);
    $role = trim($_POST['role'] ?? 'admin');

    if ($sid <= 0 || !in_array($role, $roles, true)) {
        $message = 'Invalid role update.';
        $message_type = 'error';
    } else {
        $rl = mysqli_real_escape_string($conn, $role);
        mysqli_query($conn, "UPDATE admins SET role='$rl' WHERE id='$sid'");
        $message = 'Staff role updated.';
        $message_type = 'success';
    }
}

$staff = [];
if (admin_table_exists($conn)) {
    $sq = mysqli_query($conn, "SELECT id, fullname, username, email, role, created_at FROM admins ORDER BY id ASC");
    if ($sq) {
        while ($row = mysqli_fetch_assoc($sq)) {
            $staff[] = $row;
        }
    }
}

$role_counts = array_fill_keys($roles, 0);
foreach ($staff as $s) {
    $r = strtolower($s['role'] ?? 'admin');
    if (isset($role_counts[$r])) $role_counts[$r]++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff &amp; Roles — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-person-badge"></i> Staff &amp; Roles</h1>
        <p>Manage admin staff accounts and permissions</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-people"></i></div>
            <div><p>Total Staff</p><h3><?php echo count($staff); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon purple"><i class="bi bi-shield"></i></div>
            <div><p>Super Admins</p><h3><?php echo $role_counts['super_admin']; ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-person-check"></i></div>
            <div><p>Admins</p><h3><?php echo $role_counts['admin']; ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon orange"><i class="bi bi-headset"></i></div>
            <div><p>Support</p><h3><?php echo $role_counts['support']; ?></h3></div>
        </div>
    </div>

    <div class="admin-grid-2">
        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-person-plus"></i> Add Staff Member</h3>
            </div>
            <div class="admin-card-body">
                <form method="POST" class="admin-form">
                    <div class="admin-form-row">
                        <div class="admin-form-group">
                            <label>Full Name</label>
                            <input type="text" name="fullname" required>
                        </div>
                        <div class="admin-form-group">
                            <label>Username</label>
                            <input type="text" name="username" required>
                        </div>
                    </div>
                    <div class="admin-form-row">
                        <div class="admin-form-group">
                            <label>Email</label>
                            <input type="email" name="email" required>
                        </div>
                        <div class="admin-form-group">
                            <label>Role</label>
                            <select name="role">
                                <?php foreach ($roles as $r): ?>
                                    <option value="<?php echo $r; ?>"><?php echo admin_role_label($r); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="admin-form-group">
                        <label>Password</label>
                        <input type="password" name="password" minlength="6" required>
                    </div>
                    <button type="submit" name="add_staff" value="1" class="admin-btn" style="width:auto;padding:12px 24px;">
                        <i class="bi bi-person-plus"></i> Add Staff
                    </button>
                </form>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head">
                <h3><i class="bi bi-info-circle"></i> Role Permissions</h3>
            </div>
            <div class="admin-card-body">
                <ul class="admin-tip-list">
                    <li><strong>Super Admin</strong> — full access to all settings</li>
                    <li><strong>Admin</strong> — manage users, transactions &amp; services</li>
                    <li><strong>Support</strong> — view users and help with issues</li>
                    <li><strong>Viewer</strong> — read-only dashboard access</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card-head">
            <h3><i class="bi bi-list-ul"></i> Staff List</h3>
        </div>
        <div class="admin-table-wrap">
            <?php if (empty($staff)): ?>
                <div class="admin-empty"><i class="bi bi-person-badge"></i>No staff found. Run Setup or add staff above.</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Joined</th>
                        <th>Change Role</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($staff as $s): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($s['fullname']); ?></strong></td>
                        <td><?php echo htmlspecialchars($s['username']); ?></td>
                        <td><?php echo htmlspecialchars($s['email']); ?></td>
                        <td>
                            <span class="admin-badge <?php echo admin_role_badge_class($s['role'] ?? 'admin'); ?>">
                                <?php echo admin_role_label($s['role'] ?? 'admin'); ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($s['created_at'] ?? 'now')); ?></td>
                        <td>
                            <form method="POST" class="admin-inline-form">
                                <input type="hidden" name="staff_id" value="<?php echo (int) $s['id']; ?>">
                                <select name="role">
                                    <?php foreach ($roles as $r): ?>
                                        <option value="<?php echo $r; ?>" <?php echo ($s['role'] ?? '') === $r ? 'selected' : ''; ?>>
                                            <?php echo admin_role_label($r); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="update_role" value="1" class="admin-btn-sm">Save</button>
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
