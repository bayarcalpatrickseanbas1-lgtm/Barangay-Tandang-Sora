<?php
session_start();
include('connect.php');
require_once 'mail.php';

$error = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Step 1: User submitted email
    if (isset($_POST['action']) && $_POST['action'] === 'check_email') {
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $sql = "SELECT * FROM user WHERE Email = '$email'";
        $result = mysqli_query($conn, $sql);

        if (mysqli_num_rows($result) > 0) {
            $otp = rand(100000, 999999);
            $_SESSION['reset_otp'] = $otp;
            $_SESSION['reset_email'] = $email;

            $subject = "BAMS Password Reset Code";
            $htmlBody = "<p>Your password reset code is <b>$otp</b>. Do not share this code with anyone.</p>";
            $altBody  = "Your password reset code is $otp. Do not share this code with anyone.";

            if (!sendMail($email, '', $subject, $htmlBody, $altBody)) {
                $error = "Failed to send the verification code. Please try again later.";
            } else {
                // Alert notification and redirect to reset_password.php
                echo "<script>alert('A verification code has been sent to your email.'); window.location='reset_password.php';</script>";
                exit();
            }
        } else {
            $error = "This email is not registered in our system.";
        }
    }
}
?>

<!DOCTYPE html>

<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BAMS | Forgot Password</title>
<link rel="stylesheet" href="login.css">
</head>
<body>

<div class="side-header">
    <section>
        <p class="name">Account Recovery</p>
        <p class="about">Enter your email to receive a verification code.</p>
    </section>
</div>

<div class="wrapper">
    <form action="forgot_password.php" method="POST">
        <h1>Recovery</h1>
        <?php if ($error): ?><div style="color:red;text-align:center;margin-bottom:10px;font-weight:bold;"><?= $error ?></div><?php endif; ?>
        <div class="input-box">
            <input type="email" name="email" placeholder="Enter your registered email" required>
        </div>
        <input type="hidden" name="action" value="check_email">
        <button type="submit" class="btn">Send Verification Code</button>
        <div class="register-link">
            <p>Remembered it? <a href="login.php">Back to Login</a></p>
        </div>
    </form>
</div>

</body>
</html>
