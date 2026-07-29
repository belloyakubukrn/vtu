<?php
require_once __DIR__ . '/includes/auth.php';

$message = '';
$error = '';
$installed = admin_table_exists($conn);
$needs_login = $installed && empty($_SESSION['admin_id']);
if ($needs_login) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
    $sql = "CREATE TABLE IF NOT EXISTS admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fullname VARCHAR(120) NOT NULL,
        username VARCHAR(60) NOT NULL UNIQUE,
        email VARCHAR(120) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(50) NOT NULL DEFAULT 'super_admin',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (mysqli_query($conn, $sql)) {
        $fullname = 'Super Admin';
        $username = 'admin';
        $email = 'admin@myvtu.com';
        $hash = password_hash('admin123', PASSWORD_DEFAULT);

        $check = mysqli_query($conn, "SELECT id FROM admins WHERE email='$email' LIMIT 1");
        if ($check && mysqli_num_rows($check) === 0) {
            mysqli_query($conn,
                "INSERT INTO admins (fullname, username, email, password, role)
                 VALUES ('$fullname', '$username', '$email', '$hash', 'super_admin')"
            );
        }
        $message = 'Admin table created. Default login: admin@myvtu.com / admin123 — change this password after first login.';
        $installed = true;
    } else {
        $error = 'Setup failed: ' . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Setup — MYVTU</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php if ($installed): ?>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
<?php endif; ?>

<main class="admin-main"<?php echo $installed ? '' : ' style="margin-left:0;margin-top:0;min-height:100vh;display:flex;align-items:center;justify-content:center;"'; ?>>
    <div<?php echo $installed ? '' : ' style="width:100%;max-width:560px;padding:32px;"'; ?>>
    <?php if ($installed): ?>
    <div class="admin-page-head">
        <h1>Admin Setup</h1>
        <p>Initialize the admin account table for secure login</p>
    </div>
    <?php else: ?>
    <div class="admin-login-card" style="margin:0 auto;">
        <div class="logo">MYVTU</div>
        <h2>First-Time Admin Setup</h2>
        <p>Create the admin table and default super admin account</p>
    </div>
    <?php endif; ?>

    <?php if ($message): ?>
        <div class="admin-alert success" style="margin-bottom:20px;"><i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="admin-alert error" style="margin-bottom:20px;"><i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="admin-card" style="max-width:560px;<?php echo $installed ? '' : 'border:none;box-shadow:none;padding:0;'; ?>">
        <div class="admin-card-head">
            <h3><i class="bi bi-gear"></i> Database Setup</h3>
        </div>
        <div class="admin-card-body">
            <?php if ($installed): ?>
                <p style="margin-bottom:16px;color:var(--admin-muted);font-size:14px;">
                    <i class="bi bi-check-circle-fill" style="color:var(--admin-green);"></i>
                    Admin table is ready. You can sign in at <a href="login.php" class="admin-link">login page</a>.
                </p>
            <?php else: ?>
                <p style="margin-bottom:20px;color:var(--admin-muted);font-size:14px;">
                    Run setup once to create the <strong>admins</strong> table and a default super admin account.
                </p>
                <form method="POST">
                    <button type="submit" name="install" value="1" class="admin-btn" style="max-width:280px;">
                        <i class="bi bi-database-add"></i> Run Setup
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <?php if (!$installed): ?>
        <a href="login.php" class="admin-back-link" style="margin-top:16px;"><i class="bi bi-arrow-left"></i> Already set up? Sign in</a>
    <?php endif; ?>
    </div>
</main>

<?php if ($installed): ?><script src="../assets/js/admin.js"></script><?php endif; ?>
</body>
</html>
