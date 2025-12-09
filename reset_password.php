<?php
session_start();
include('connect.php');

require_once 'mail.php';
$error = "";

// Handle form submission for OTP and new password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_password') {
    $user_otp = $_POST['otp'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    if (!isset($_SESSION['reset_otp']) || !isset($_SESSION['reset_email'])) {
        $error = "Session expired. Please start again.";
    } elseif ($user_otp != $_SESSION['reset_otp']) {
        $error = "Invalid verification code.";
    } elseif ($new_pass !== $confirm_pass) {
        $error = "Passwords do not match.";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $new_pass)) {
        $error = "Password must contain at least 8 characters, including uppercase, lowercase, and a number.";
    } else {
        $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);
        $email = $_SESSION['reset_email'];
        $update_sql = "UPDATE user SET Password='$hashed_password' WHERE Email='$email'";

        if (mysqli_query($conn, $update_sql)) {
            unset($_SESSION['reset_otp']);
            unset($_SESSION['reset_email']);
            echo "<script>alert('Password updated successfully! Please login.'); window.location='login.php';</script>";
            exit();
        } else {
            $error = "Database error. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BAMS | Reset Password</title>
<link rel="stylesheet" href="login.css">
<style>
.warning-text {
    font-size: 14px;
    margin-top: 4px;
    display: none;
}
.warning-text.invalid { color: red; }
.warning-text.valid { color: green; }
</style>
</head>
<body>

<div class="side-header">
    <section>
        <p class="name">Secure Reset</p>
        <p class="about">Enter the verification code and a new password to reset your account.</p>
    </section>
</div>

<div class="wrapper">
    <form action="" method="POST" id="reset-form">
        <h1>Reset Password</h1>
        <?php if ($error): ?><div style="color:red;text-align:center;margin-bottom:10px;font-weight:bold;"><?= $error ?></div><?php endif; ?>
        <div class="input-box">
            <input type="number" name="otp" placeholder="Enter 6-digit code" required>
        </div>
        <div class="input-box">
            <input type="password" name="new_password" id="new_password" placeholder="New Password" required>
            <span id="password-warning" class="warning-text invalid">Password must contain at least 8 characters, including uppercase, lowercase, and a number.</span>
        </div>
        <div class="input-box">
            <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm New Password" required>
            <span id="confirm-warning" class="warning-text invalid">Passwords do not match.</span>
        </div>
        <input type="hidden" name="action" value="update_password">
        <button type="submit" class="btn" id="submit-btn">Update Password</button>
    </form>
</div>

<script>
const passwordInput = document.getElementById('new_password');
const confirmInput = document.getElementById('confirm_password');
const passwordWarning = document.getElementById('password-warning');
const confirmWarning = document.getElementById('confirm-warning');
const submitBtn = document.getElementById('submit-btn');

function validatePassword() {
    const val = passwordInput.value;
    return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/.test(val);
}

function validateConfirm() {
    return confirmInput.value === passwordInput.value && confirmInput.value !== "";
}

function updateWarnings() {
    // Password live validation
    if (!validatePassword()) {
        passwordWarning.style.display = 'block';
        passwordWarning.classList.add('invalid');
        passwordWarning.classList.remove('valid');
        passwordWarning.textContent = "Password must contain at least 8 characters, including uppercase, lowercase, and a number.";
    } else {
        passwordWarning.style.display = 'block';
        passwordWarning.classList.remove('invalid');
        passwordWarning.classList.add('valid');
        passwordWarning.textContent = "Password looks good!";
    }

    // Confirm password live validation
    if (!validateConfirm()) {
        confirmWarning.style.display = 'block';
        confirmWarning.classList.add('invalid');
        confirmWarning.classList.remove('valid');
        confirmWarning.textContent = "Passwords do not match.";
    } else {
        confirmWarning.style.display = 'block';
        confirmWarning.classList.remove('invalid');
        confirmWarning.classList.add('valid');
        confirmWarning.textContent = "Passwords match!";
    }

    // Enable submit only if both valid
    submitBtn.disabled = !(validatePassword() && validateConfirm());
}

// Event listeners for live typing
passwordInput.addEventListener('input', updateWarnings);
confirmInput.addEventListener('input', updateWarnings);

// Initialize on page load
updateWarnings();
</script>

</body>
</html>
