<?php include('connect.php'); ?>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>BAMS | Login Page</title>
<link rel="stylesheet" type="text/css" href="login.css">
   <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
</head>

<body>
    <div class="side-header">
        <section>
            <p class="name">Barangay Tandang Sora</p>
            <p class="about">Connecting the community with better service. This System makes it easier for residents to set appointments for clearances, certificates, and other barangay services. With this system, we aim to make every transaction faster, more organized, and more accessible for the Tandang Sora community.</p>
        </section>
    </div>

    <div class="wrapper">
        <form id="login-form" action="process_login.php" method="POST">
            <h1>Welcome!</h1>
            <h4>Login</h4>

            <?php
            if(isset($_GET['error'])) {
                $error = $_GET['error'];
                if($error == 'empty_fields') {
                    echo '<div class="error" style="color: red; text-align: center; margin-bottom: 10px;">Please fill all fields</div>';
                } elseif($error == 'invalid_credentials') {
                    echo '<div class="error" style="color: red; text-align: center; margin-bottom: 10px;">Invalid username or password</div>';
                } elseif($error == 'not_found') {
                    echo '<div class="error" style="color: red; text-align: center; margin-bottom: 10px;">User not found. Please contact support.</div>';
                }
            }
            if(isset($_GET['msg'])) {
                $msg = $_GET['msg'];
                if($msg == 'login_required') {
                    echo '<div class="error" style="color: red; text-align: center; margin-bottom: 10px;">Please log in to access this feature.</div>';
                }
            }
            ?>
            <div class="input-box">
                <input id="login-username" name="username" type="text" placeholder="Username" autocomplete="username" required>
            </div>

            <div class="input-box">
                <!-- Make the input container positioned so we can place the eye at the right-middle -->
                <div class="field">
                    <input id="login-pass" name="password" type="password"
                        placeholder="Password" autocomplete="current-password" required style="width: 330px;">
                    <!-- Accessible toggle button; uses Boxicons you already load -->
                    <button type="button" class="toggle-password" aria-label="Show password" title="Show password">
                        <i class='bx bx-hide'></i>
                    </button>
                </div>
            </div>

            <div class="remember-forgot">
                <label><input type="checkbox"> Remember me </label>
                <a href="forgot_password.php"> Forgot password? </a>
            </div>

            <button type="submit" class="btn">Login</button>

            <div class="register-link">
                <p> Don't have an account? <a href="signup.php">Sign up</a></p>
            </div>
        </form>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const passInput = document.getElementById('login-pass');
    const toggleBtn = document.querySelector('.toggle-password');
    const icon = toggleBtn.querySelector('i');

    function updateIconAndLabel() {
        const isText = passInput.type === 'text';
        icon.classList.toggle('bx-hide', !isText);
        icon.classList.toggle('bx-show', isText);
        const label = isText ? 'Hide password' : 'Show password';
        toggleBtn.setAttribute('aria-label', label);
        toggleBtn.setAttribute('title', label);
    }

    toggleBtn.addEventListener('click', function () {
        passInput.type = (passInput.type === 'password') ? 'text' : 'password';
        updateIconAndLabel();
        // Keep focus in the field for smooth UX
        passInput.focus({ preventScroll: true });
    });

    // Keyboard support: Enter/Space
    toggleBtn.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            toggleBtn.click();
        }
    });

    updateIconAndLabel();
});
</script>
</body>
</html>
