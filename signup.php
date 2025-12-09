<?php include('connect.php'); 

date_default_timezone_set('Asia/Manila');

// "Yesterday" relative to server time, formatted as YYYY-MM-DD
$maxBirthdate = (new DateTime('yesterday'))->format('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $birthdayRaw = $_POST['birthday'] ?? '';

    // Parse the date safely
    $birthday = DateTime::createFromFormat('Y-m-d', $birthdayRaw);
    $parseErrors = DateTime::getLastErrors();

    if (!$birthday || $parseErrors['warning_count'] > 0 || $parseErrors['error_count'] > 0) {
        $error = 'invalid_birthday_format';
    } else {
        // Compute today (midnight)
        $today = new DateTime('today');

        // Past only
        if ($birthday >= $today) {
            $error = 'birthday_must_be_in_past';
        }
    }

    if (!empty($error)) {
        header('Location: signup.php?error=' . urlencode($error));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Signup</title>
  <link rel="stylesheet" href="signup.css">
  <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
</head>
<body>
  <header class="header">Barangay Tandang Sora</header>

  <div class="wrapper">
    <h1>Signup</h1>
    <h4>Create Your Account</h4>

    <?php
      if (isset($_GET['error'])) {
        $error = $_GET['error'];
        $messages = [
          'all_fields' => 'Please fill out all required fields.',
          'invalid_email' => 'Invalid email address.',
          'invalid_code_format' => 'Verification code must be 6 digits.',
          'passwords_mismatch' => 'Passwords do not match.',
          'code_invalid_or_expired' => 'Verification code has expired or is invalid.',
          'username_exists' => 'Username already exists.',
          'email_exists' => 'Email already exists.',
          'db_error' => 'Database error. Please try again.',
          'db_connect' => 'Database connection error.',
          'invalid_contact_number' => 'Please enter a valid contact number (digits only, 11 digits).',
          'invalid_contact_number_length' => 'Contact number must be 11 digits long.',
          'birthday_must_be_in_past' => 'Birthday cannot be today or in the future.'
        ];
        if (isset($messages[$error])) {
          echo '<div style="color:#ffdddd;background:#8b0000;padding:8px;border-radius:4px;margin-bottom:10px;">'.$messages[$error].'</div>';
        }
      }
    ?>

    <!-- The actual form -->
    <form id="signup-form" action="process_signup.php" method="POST" enctype="multipart/form-data">
      <div class="name-section">
        <div class="input-box">
          <label for="FirstName">First Name<span class="required">*</span></label>
          <input id="FirstName" name="FirstName" type="text" placeholder="Juan" required />
        </div>

        <div class="input-box">
          <label for="LastName">Last Name<span class="required">*</span></label>
          <input id="LastName" name="LastName" type="text" placeholder="Dela Cruz" required />
        </div>
      </div>

      <div class="contact-address-section">
        <div class="input-box" style="width:100%;">
          <label for="Address">Home Address<span class="required">*</span></label>
          <input id="Address" name="Address" type="text" placeholder="House No., Street, Barangay, City" required />
        </div>
      </div>

      <!-- BIRTHDAY + CONTACT -->
      <div class="contact-address-section">

        <div class="input-box">
          <label for="Birthday">Birthday<span class="required">*</span></label>
          <input 
            id="Birthday" 
            name="Birthday" 
            type="date" 
            max="<?php echo htmlspecialchars($maxBirthdate, ENT_QUOTES, 'UTF-8'); ?>" 
            required 
          />
          <span id="birthday-warning" class="warning-text" style="display:none;">Birthday cannot be today or in the future.</span>
        </div>

        <div class="input-box">
          <label for="ContactNumber">Contact Number<span class="required">*</span></label>
          <input
            id="ContactNumber"
            name="ContactNumber"
            type="text"
            inputmode="numeric"
            maxlength="11"
            pattern="^[0-9]{11}$"
            placeholder="09171234567"
            required
          />
          <span id="contact-warning" class="warning-text" style="display:none;">Contact number must be exactly 11 digits.</span>
        </div>

      </div>

      <div class="contact-address-section">
        <div class="input-box">
          <label for="Email">Email Address<span class="required">*</span></label>
          <input id="Email" name="Email" type="email" placeholder="you@example.com" required />
          <span id="email-warning" class="warning-text" style="display:none;">Please enter a valid email format.</span>
        </div>

        <div class="input-box">
          <label for="EmailCode">Verification Code<span class="required">*</span></label>
          <input
            id="EmailCode"
            name="EmailCode"
            type="text"
            inputmode="numeric"
            maxlength="6"
            pattern="^[0-9]{6}$"
            placeholder="6-digit code"
            required
          />
        </div>
      </div>

      <div class="contact-address-section">
        <div class="input-box">
          <button type="button" class="btn" id="send-code" style="height:40px; font-size: 15px;">Send Verification Code</button>
        </div>
      </div>

      <div class="contact-address-section">
        <div class="input-box">
          <label for="Username">Username<span class="required">*</span></label>
          <input id="Username" name="Username" type="text" required />
        </div>

        <div class="input-box">
          <label for="valid_id">Valid ID Attachment<span class="required">*</span></label>
          <input id="valid_id" name="valid_id" type="file" accept=".jpg,.jpeg,.png,.pdf" required />
        </div>
      </div>

      <div class="password-section">
        <div class="input-box">
          <label for="Password">Password<span class="required">*</span></label>
          <div class="password-wrapper">
            <input id="Password" name="Password" type="password" placeholder="Enter password" required />
            <button type="button" class="toggle-password"><i class='bx bx-hide'></i></button>
          </div>
        </div>

        <div class="input-box">
          <label for="ConfirmPassword">Confirm Password<span class="required">*</span></label>
          <div class="password-wrapper">
            <input id="ConfirmPassword" name="ConfirmPassword" type="password" placeholder="Re-enter password" required />
            <button type="button" class="toggle-password"><i class='bx bx-hide'></i></button>
          </div>
        </div>
      </div>

      <button type="submit" class="btn">Sign Up</button>
      <div class="login-link">
        <p>Already have an account? <a href="login.php"><u>Login</u></a></p>
      </div>
    </form>
  </div>

<script>
/* ------------------------------ */
/*   BIRTHDAY VALIDATION          */
/* ------------------------------ */
document.getElementById('Birthday').addEventListener('change', function () {
    const selected = new Date(this.value);
    const today = new Date();
    today.setHours(0,0,0,0);

    const warning = document.getElementById('birthday-warning');

    if (selected >= today) {
        warning.style.display = "block";
    } else {
        warning.style.display = "none";
    }
});

/* ------------------------------ */
/*   CONTACT NUMBER 11 DIGITS     */
/* ------------------------------ */
document.getElementById('ContactNumber').addEventListener('input', function () {

    this.value = this.value.replace(/\D+/g, ""); // digits only
    const warning = document.getElementById('contact-warning');

    if (this.value.length !== 11) {
        warning.style.display = "block";
    } else {
        warning.style.display = "none";
    }
});

/* ------------------------------ */
/*   EMAIL FORMAT VALIDATION      */
/* ------------------------------ */
document.getElementById('Email').addEventListener('input', function () {
    const email = this.value.trim();
    const warning = document.getElementById('email-warning');

    const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);

    if (!isValid) {
        warning.style.display = "block";
    } else {
        warning.style.display = "none";
    }
});

/* ------------------------------ */
/*   SEND CODE BUTTON             */
/* ------------------------------ */
document.addEventListener('DOMContentLoaded', function () {
  const sendBtn = document.getElementById('send-code');
  const emailInput = document.getElementById('Email');

  function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
  }

  sendBtn.addEventListener('click', async function () {
    const email = emailInput.value.trim();
    if (!isValidEmail(email)) {
      document.getElementById('email-warning').style.display = "block";
      emailInput.focus();
      return;
    }

    sendBtn.disabled = true;
    const prev = sendBtn.textContent;
    sendBtn.textContent = "Sending...";

    try {
      const res = await fetch('./send_verification.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email })
      });

      const result = await res.json().catch(() => ({}));
      alert(result.message || "Verification code sent!");
    } catch (err) {
      alert("Error sending code: " + err.message);
    }

    sendBtn.disabled = false;
    sendBtn.textContent = prev;
  });
});

/* ------------------------------ */
/*   PASSWORD SHOW/HIDE           */
/* ------------------------------ */
document.querySelectorAll('.toggle-password').forEach(btn => {
  const input = btn.previousElementSibling;
  const icon = btn.querySelector('i');

  btn.addEventListener('click', () => {
    const show = input.type === "password";
    input.type = show ? "text" : "password";

    icon.classList.toggle('bx-hide', !show);
    icon.classList.toggle('bx-show', show);
  });
});

// ===============================
//   PASSWORD VALIDATION RULES
// ===============================
const passInput = document.getElementById("Password");
const confirmInput = document.getElementById("ConfirmPassword");

// Create warning elements
const passWarn = document.createElement("span");
passWarn.className = "warning-text";
passWarn.id = "password-warning";
passWarn.style.display = "none";
passInput.parentNode.parentNode.appendChild(passWarn);

const confirmWarn = document.createElement("span");
confirmWarn.className = "warning-text";
confirmWarn.id = "confirm-warning";
confirmWarn.style.display = "none";
confirmInput.parentNode.parentNode.appendChild(confirmWarn);

function validatePassword() {
    const pw = passInput.value;

    const hasLower = /[a-z]/.test(pw);
    const hasUpper = /[A-Z]/.test(pw);
    const hasNumber = /[0-9]/.test(pw);
    const longEnough = pw.length >= 8;

    let errors = [];

    if (!hasLower) errors.push("• Must contain lowercase letter");
    if (!hasUpper) errors.push("• Must contain uppercase letter");
    if (!hasNumber) errors.push("• Must contain a number");
    if (!longEnough) errors.push("• Must be at least 8 characters");

    if (errors.length > 0) {
        passWarn.style.display = "block";
        passWarn.style.color = "#ff4d4d";
        passWarn.innerHTML = errors.join("<br>");
    } else {
        passWarn.style.display = "block";
        passWarn.style.color = "#4dff4d";
        passWarn.textContent = "✔ Password is strong";
    }

    validateConfirmPassword();
}

// ===============================
//   CONFIRM PASSWORD CHECK
// ===============================
function validateConfirmPassword() {
    if (confirmInput.value.length === 0) {
        confirmWarn.style.display = "none";
        return;
    }

    if (confirmInput.value !== passInput.value) {
        confirmWarn.style.display = "block";
        confirmWarn.style.color = "#ff4d4d";
        confirmWarn.textContent = "❌ Passwords do not match";
    } else {
        confirmWarn.style.display = "block";
        confirmWarn.style.color = "#4dff4d";
        confirmWarn.textContent = "✔ Passwords match";
    }
}

passInput.addEventListener("input", validatePassword);
confirmInput.addEventListener("input", validateConfirmPassword);
</script>

</body>
</html>
