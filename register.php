<?php
include 'db.php';
include 'includes/user-helper.php';
include 'includes/referral-helper.php';
include 'includes/user-api-helper.php';

vtu_ensure_referral_schema($conn);
vtu_ensure_user_api_schema($conn);

$message = "";
$ref_param = trim($_GET['ref'] ?? '');
if ($ref_param !== '') {
    $ref_param = vtu_normalize_phone($ref_param);
}

$referrer_preview = null;
if ($ref_param !== '') {
    $referrer_preview = vtu_find_referrer_by_code($conn, $ref_param);
}

if(isset($_POST['register'])){

    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $phone = vtu_normalize_phone(trim($_POST['phone']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $pin = trim($_POST['pin']);
    $confirm_pin = trim($_POST['confirm_pin']);
    $ref_input = trim($_POST['ref'] ?? '');
    if ($ref_input !== '') {
        $ref_input = vtu_normalize_phone($ref_input);
    }

    if($phone === '' || strlen($phone) < 10){
        $message = "Enter a valid phone number";
    } elseif($password !== $confirm_password){
        $message = "Passwords do not match";
    } elseif($pin !== $confirm_pin){
        $message = "PIN does not match";
    } else {

        $email_esc = mysqli_real_escape_string($conn, $email);
        $phone_esc = mysqli_real_escape_string($conn, $phone);

        $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email_esc' OR phone='$phone_esc'");

        if(mysqli_num_rows($check) > 0){
            $message = "Email or phone number already exists";
        } else {

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $hashed_pin = password_hash($pin, PASSWORD_DEFAULT);
            $referrer_id = 0;
            $ref_code = $phone_esc;

            $ref_lookup = $ref_input ?: $ref_param;
            if ($ref_lookup !== '' && $ref_lookup !== $phone) {
                $referrer = vtu_find_referrer_by_code($conn, $ref_lookup);
                if ($referrer) {
                    $referrer_id = (int) $referrer['id'];
                }
            } elseif ($ref_lookup !== '' && $ref_lookup === $phone) {
                $message = "You cannot refer yourself";
            }

            if ($message === '') {
                $fullname_esc = mysqli_real_escape_string($conn, $fullname);

                $ref_col = $referrer_id ? ", referred_by" : "";
                $ref_val = $referrer_id ? ", '$referrer_id'" : "";
                $api_key = vtu_generate_user_api_key();
                $api_key_esc = mysqli_real_escape_string($conn, $api_key);

                $insert = mysqli_query($conn,
                    "INSERT INTO users (fullname, email, phone, password, transaction_pin, referral_code, api_key$ref_col)
                     VALUES ('$fullname_esc', '$email_esc', '$phone_esc', '$hashed_password', '$hashed_pin', '$phone_esc', '$api_key_esc'$ref_val)"
                );

                if($insert){
                    $new_user_id = (int) mysqli_insert_id($conn);
                    if ($referrer_id > 0) {
                        vtu_referral_on_signup($conn, $new_user_id, $referrer_id);
                        vtu_referral_check_milestone($conn, $referrer_id, $new_user_id);
                    }
                    header("Location: login.php?registered=1");
                    exit();
                } else {
                    $message = "Registration Failed";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — MYVTU</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-card auth-card-wide">
        <div class="auth-brand">
            <h1>MYVTU</h1>
            <p>Join thousands of happy users</p>
        </div>

        <h2>Create Account</h2>
        <p class="auth-sub">Fill in your details to get started</p>

        <?php if(!empty($message)): ?>
            <div class="alert error"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-grid">
                <div class="input-group">
                    <label>Full Name</label>
                    <div class="input-wrap">
                        <i class="bi bi-person"></i>
                        <input type="text" name="fullname" required>
                    </div>
                </div>

                <div class="input-group">
                    <label>Email Address</label>
                    <div class="input-wrap">
                        <i class="bi bi-envelope"></i>
                        <input type="email" name="email" required>
                    </div>
                </div>

                <div class="input-group">
                    <label>Phone Number</label>
                    <div class="input-wrap">
                        <i class="bi bi-phone"></i>
                        <input type="tel" name="phone" maxlength="11" pattern="[0-9]{11}" placeholder="08012345678" required>
                    </div>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <div class="input-wrap">
                        <i class="bi bi-lock"></i>
                        <input type="password" name="password" required>
                    </div>
                </div>

                <div class="input-group">
                    <label>Confirm Password</label>
                    <div class="input-wrap">
                        <i class="bi bi-lock-fill"></i>
                        <input type="password" name="confirm_password" required>
                    </div>
                </div>

                <div class="input-group">
                    <label>Transaction PIN (4 digits)</label>
                    <div class="input-wrap">
                        <i class="bi bi-shield-lock"></i>
                        <input type="password" name="pin" maxlength="4" pattern="[0-9]{4}" required>
                    </div>
                </div>

                <div class="input-group">
                    <label>Confirm PIN</label>
                    <div class="input-wrap">
                        <i class="bi bi-shield-check"></i>
                        <input type="password" name="confirm_pin" maxlength="4" pattern="[0-9]{4}" required>
                    </div>
                </div>

                <div class="input-group referral-input-group">
                    <label>Referral Phone Number <span class="label-optional">(optional)</span></label>
                    <div class="input-wrap">
                        <i class="bi bi-person-check"></i>
                        <input type="tel" name="ref" maxlength="11" pattern="[0-9]{11}" placeholder="08012345678"
                            value="<?php echo htmlspecialchars($ref_param); ?>">
                    </div>
                    <?php if ($referrer_preview): ?>
                    <p class="referral-hint success">
                        <i class="bi bi-check-circle"></i>
                        Referred by <strong><?php echo htmlspecialchars($referrer_preview['fullname']); ?></strong>
                    </p>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" name="register" class="btn-primary">
                <i class="bi bi-person-plus"></i> Create Account
            </button>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="login.php">Login</a>
        </div>
    </div>
</div>

</body>
</html>
