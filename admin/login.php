<?php
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } elseif (admin_try_login($conn, $email, $password)) {
        header('Location: dashboard.php');
        exit();
    } else {
        $error = 'Invalid credentials. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — MYVTU</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<div class="admin-login-page">
    <div class="admin-login-left">
        <h1>MYVTU Admin</h1>
        <p>Manage users, transactions, wallets, data plans, and API integrations from one powerful control panel.</p>
        <ul class="admin-login-features">
            <li><i class="bi bi-graph-up-arrow"></i> Real-time analytics &amp; revenue tracking</li>
            <li><i class="bi bi-people"></i> Full user &amp; wallet management</li>
            <li><i class="bi bi-shield-check"></i> Secure admin-only access</li>
            <li><i class="bi bi-phone"></i> Works on mobile &amp; desktop</li>
        </ul>
    </div>

    <div class="admin-login-right">
        <div class="admin-login-card">
            <div class="logo">MYVTU</div>
            <h2>Admin Sign In</h2>
            <p>Enter your credentials to access the dashboard</p>

            <?php if ($error): ?>
                <div class="admin-alert error"><i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (isset($_GET['logout'])): ?>
                <div class="admin-alert success"><i class="bi bi-check-circle"></i> You have been logged out.</div>
            <?php endif; ?>

            <form method="POST">
                <div class="admin-field">
                    <label for="email">Email or Username</label>
                    <div class="admin-field-wrap">
                        <i class="bi bi-envelope"></i>
                        <input type="text" id="email" name="email" placeholder="admin@myvtu.com" required autofocus>
                    </div>
                </div>
                <div class="admin-field">
                    <label for="password">Password</label>
                    <div class="admin-field-wrap">
                        <i class="bi bi-lock"></i>
                        <input type="password" id="password" name="password" placeholder="Enter password" required>
                    </div>
                </div>
                <button type="submit" class="admin-btn">
                    <i class="bi bi-box-arrow-in-right"></i> Sign In
                </button>
            </form>

            <a href="../index.php" class="admin-back-link"><i class="bi bi-arrow-left"></i> Back to website</a>
        </div>
    </div>
</div>

</body>
</html>
