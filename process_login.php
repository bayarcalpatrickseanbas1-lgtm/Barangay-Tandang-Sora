<?php
session_start();
require_once 'connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /BARANGAY/login.php');
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    header('Location: /BARANGAY/login.php?error=empty_fields');
    exit();
}

// Use prepared statement to avoid SQL injection
$stmt = mysqli_prepare($conn, "SELECT id, Username, Password, FirstName, LastName, usertype, Email FROM `user` WHERE Username = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    header('Location: /BARANGAY/login.php?error=invalid_credentials');
    exit();
}

$user = mysqli_fetch_assoc($result);

// Verify password
if (!password_verify($password, $user['Password']) && md5($password) !== $user['Password']) {
    header('Location: /BARANGAY/login.php?error=invalid_credentials');
    exit();
}

// Set session values
$_SESSION['user_id']    = $user['id'];
$_SESSION['username']   = $user['Username'];
$_SESSION['first_name'] = $user['FirstName'];
$_SESSION['last_name']  = $user['LastName'];
$_SESSION['fullname']   = trim($user['FirstName'] . ' ' . $user['LastName']);
$_SESSION['usertype']   = $user['usertype'];
$_SESSION['user_email'] = $user['Email'];

// Determine redirect (login form should forward ?redirect=user or ?redirect=admin)
$redirect = $_GET['redirect'] ?? null;

if ($redirect === 'admin' && $user['usertype'] === 'admin') {
    header('Location: /BARANGAY/admin_dashboard.php');
    exit();
}

if ($redirect === 'user') {
    header('Location: /BARANGAY/main-homepage.php');
    exit();
}

// Default based on usertype
if ($user['usertype'] === 'admin') {
    header('Location: /BARANGAY/admin_dashboard.php');
} else {
    header('Location: /BARANGAY/main-homepage.php');
}
exit();