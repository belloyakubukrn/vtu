<?php
session_start();
include 'db.php';
include 'includes/user-helper.php';
include 'includes/user-api-helper.php';

vtu_ensure_user_activity_schema($conn);
vtu_ensure_user_api_schema($conn);

$message = "";

if(isset($_POST['login'])){

    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $email_esc = mysqli_real_escape_string($conn, $email);

    $query = mysqli_query($conn, "SELECT * FROM users WHERE email='$email_esc'");

    if(mysqli_num_rows($query) > 0){

        $user = mysqli_fetch_assoc($query);

        if(!vtu_user_login_allowed($user)){
            $message = "Your account has been suspended. Contact support.";
        } elseif(password_verify($password, $user['password'])){

            vtu_user_record_login($conn, (int) $user['id']);
            vtu_ensure_user_api_key($conn, (int) $user['id']);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];

            header("Location: dashboard.php");
            exit();

        } else {
            $message = "Invalid Password";
        }

    } else {
        $message = "Account Not Found";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — MYVTU</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-brand">
            <h1>MYVTU</h1>
            <p>Fast &amp; Reliable VTU Services</p>
        </div>

        <h2>Welcome Back</h2>
        <p class="auth-sub">Sign in to your account</p>

        <?php if(isset($_GET['suspended'])): ?>
            <div class="alert error">Your account has been suspended. Contact support.</div>
        <?php endif; ?>

        <?php if(isset($_GET['registered'])): ?>
            <div class="alert success">Registration successful. Please login.</div>
        <?php endif; ?>

        <?php if(!empty($message)): ?>
            <div class="alert error"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <label for="email">Email Address</label>
                <div class="input-wrap">
                    <i class="bi bi-envelope"></i>
                    <input type="email" id="email" name="email" placeholder="you@email.com" required>
                </div>
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <i class="bi bi-lock"></i>
                    <input type="password" id="password" name="password" placeholder="Enter password" required>
                </div>
            </div>

            <button type="submit" name="login" class="btn-primary">
                <i class="bi bi-box-arrow-in-right"></i> Login
            </button>
        </form>

        <div class="auth-footer">
            Don't have an account? <a href="register.php">Create one</a>
        </div>
    </div>
</div>

</body>
</html>
