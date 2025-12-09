
<?php
// process_signup.php — verifies the 6-digit email code (UTC-safe) and creates the account.
// Prepared statements; field name normalization; duplicate checks; optional Valid ID; redirects to login.php on success.
require_once __DIR__ . '/connect.php';

function redirect_with($param) {
  header("Location: signup.php?$param");
  exit;
}

// Only POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  header("Location: signup.php");
  exit;
}

// Helper: read POST with fallback for different name cases
function post_val(array $keys, bool $trim = true) {
  foreach ($keys as $k) {
    if (isset($_POST[$k])) {
      $v = $_POST[$k];
      return $trim ? trim((string)$v) : $v;
    }
  }
  return '';
}

// Read fields (support both lower_snake and PascalCase naming)
$firstname        = post_val(['first_name','FirstName']);
$surname          = post_val(['last_name','LastName']);
$address          = post_val(['home_address','Address']);
$birthday         = post_val(['birthday','Birthday']);
$contact          = post_val(['contact_number','ContactNumber']);
$email            = post_val(['email','Email']);
$username         = post_val(['username','Username']);
$password         = post_val(['password','Password']);
$confirm_password = post_val(['confirm_password','ConfirmPassword']);
$email_code       = post_val(['email_code','EmailCode']); // 6-digit code

// Basic required checks
if (
  $firstname === '' ||
  $surname === '' ||
  $address === '' ||
  $birthday === '' ||
  $contact === '' ||
  $email === '' ||
  $username === '' ||
  $password === '' ||
  $confirm_password === '' ||
  $email_code === ''
) {
  redirect_with('error=all_fields');
}

// Validate email & code
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  redirect_with('error=invalid_email');
}
if (!preg_match('/^\d{6}$/', $email_code)) {
  redirect_with('error=invalid_code_format');
}

// 👉 NEW: Contact number numeric-only + length (PH mobile = 11 digits)
if ($contact === '' || !preg_match('/^[0-9]+$/', $contact)) {
  redirect_with('error=invalid_contact_number');
}
if (strlen($contact) !== 11) {
  redirect_with('error=invalid_contact_number_length');
}

// Password match
if ($password !== $confirm_password) {
  redirect_with('error=passwords_mismatch');
}

// DB connection check
if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_errno) {
  redirect_with('error=db_connect');
}

// ---------- Verify the email code (UTC-safe) ----------
$sel = $conn->prepare(
  "SELECT ID
   FROM email_verification
   WHERE Email = ? AND Code = ? AND UsedAt IS NULL AND ExpiresAt > UTC_TIMESTAMP()
   ORDER BY CreatedAt DESC
   LIMIT 1"
);
if (!$sel) redirect_with('error=server_prepare');
$sel->bind_param('ss', $email, $email_code);
$sel->execute();
$sel->bind_result($rowId);
$found = $sel->fetch();
$sel->close();
if (!$found) {
  // Either expired or wrong code
  redirect_with('error=code_invalid_or_expired');
}

// Mark the code as used
$upd = $conn->prepare("UPDATE email_verification SET UsedAt = UTC_TIMESTAMP() WHERE ID = ?");
if (!$upd) redirect_with('error=server_prepare_update');
$upd->bind_param('i', $rowId);
$upd->execute();
$upd->close();

// ---------- Duplicates: username & email ----------
$chkUser = $conn->prepare("SELECT 1 FROM user WHERE Username = ? LIMIT 1");
if (!$chkUser) redirect_with('error=server_prepare_user');
$chkUser->bind_param('s', $username);
$chkUser->execute();
$chkUser->store_result();
if ($chkUser->num_rows > 0) {
  $chkUser->close();
  redirect_with('error=username_exists');
}
$chkUser->close();

$chkEmail = $conn->prepare("SELECT 1 FROM user WHERE Email = ? LIMIT 1");
if (!$chkEmail) redirect_with('error=server_prepare_email');
$chkEmail->bind_param('s', $email);
$chkEmail->execute();
$chkEmail->store_result();
if ($chkEmail->num_rows > 0) {
  $chkEmail->close();
  redirect_with('error=email_exists');
}
$chkEmail->close();

// ---------- Optional: handle Valid ID upload ----------
$validIDPath = null;
if (isset($_FILES['valid_id']) && is_array($_FILES['valid_id']) && $_FILES['valid_id']['error'] === UPLOAD_ERR_OK) {
  $tmp = $_FILES['valid_id']['tmp_name'];
  $name = $_FILES['valid_id']['name'];
  $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
  $allowed = ['jpg','jpeg','png','pdf'];
  if (in_array($ext, $allowed, true)) {
    $destDir = __DIR__ . '/uploads/id';
    if (!is_dir($destDir)) @mkdir($destDir, 0777, true);
    $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', pathinfo($name, PATHINFO_FILENAME));
    $final = $safeName . '_' . time() . '.' . $ext;
    $dest = $destDir . '/' . $final;
    if (@move_uploaded_file($tmp, $dest)) {
      // Save relative path to DB
      $validIDPath = 'uploads/id/' . $final;
    }
  }
}

// ---------- Insert user ----------
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$ins = $conn->prepare(
  "INSERT INTO user
   (FirstName, LastName, Email, Username, Password, Status, Address, Birthday, ContactNumber, ValidIDPath)
   VALUES (?, ?, ?, ?, ?, 'Active', ?, ?, ?, ?)"
);
if (!$ins) {
  error_log("Prepare insert failed: " . $conn->error);
  redirect_with('error=db_error');
}

$ins->bind_param(
  'sssssssss',
  $firstname,
  $surname,
  $email,
  $username,
  $hashed_password,
  $address,
  $birthday,
  $contact,
  $validIDPath
);

if ($ins->execute()) {
  if (session_status() === PHP_SESSION_NONE) session_start();
  $_SESSION["username"] = $username;
  $_SESSION["usertype"] = "user";
  $ins->close();
  header("Location: login.php?signup=success");
  exit;
} else {
  error_log("Insert failed: " . $ins->error);
  $ins->close();
  redirect_with('error=db_error');
}
?>