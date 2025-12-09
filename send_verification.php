<?php declare(strict_types=1);
// send_verification.php

header('Content-Type: application/json; charset=utf-8');

function json_out(bool $ok, string $msg, int $status = 200, array $extra = []): void {
  http_response_code($status);
  echo json_encode(array_merge(['ok' => $ok, 'message' => $msg], $extra));
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  json_out(false, 'Method Not Allowed', 405);
}

// Accept JSON or form-urlencoded
$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) $payload = $_POST;

$email = isset($payload['email']) ? trim((string)$payload['email']) : '';
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  json_out(false, 'Invalid email address.', 400);
}

$name = trim((string)($payload['name'] ?? ''));
if ($name === '') $name = explode('@', $email)[0];

try {
  $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
} catch (Throwable $e) {
  $code = str_pad((string)mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

require_once __DIR__ . '/connect.php';
if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_errno) {
  json_out(false, 'Database connection not available.', 500);
}

// Housekeeping and insert (UTC)
@mysqli_query($conn, "DELETE FROM email_verification WHERE ExpiresAt < UTC_TIMESTAMP() OR UsedAt IS NOT NULL");

$sql = "
  INSERT INTO email_verification (Email, Code, Purpose, ExpiresAt, CreatedAt, UsedAt)
  VALUES (?, ?, 'signup', DATE_ADD(UTC_TIMESTAMP(), INTERVAL 10 MINUTE), UTC_TIMESTAMP(), NULL)
";
$stmt = $conn->prepare($sql);
if (!$stmt) json_out(false, 'Server error: cannot prepare statement.', 500);
$stmt->bind_param('ss', $email, $code);
if (!$stmt->execute()) {
  $stmt->close();
  json_out(false, 'Server error: failed to save code.', 500);
}
$stmt->close();

// Build mail
$subject = 'Your verification code';
$html = "
  <p>Your verification code is <strong>" . htmlspecialchars($code) . "</strong>.</p>
  <p>This code will expire in <strong>10 minutes</strong>.</p>
";
$alt = "Your verification code is $code. It expires in 10 minutes.";

require_once __DIR__ . '/mail.php';

// Keep response JSON clean
ob_start();
$sendOk = false;
$sendErr = null;

try {
  $sendOk = sendMail($email, $name, $subject, $html, $alt);
} catch (Throwable $e) {
  $sendErr = $e->getMessage();
}
$garbage = ob_get_clean();

// Log any stray output
if ($garbage !== '') {
  $logDir = __DIR__ . '/logs';
  if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
  @file_put_contents($logDir . '/smtp_debug.log', '[' . date('c') . "]\n" . $garbage . "\n", FILE_APPEND);
}

if ($sendErr !== null) {
  json_out(false, 'Mailer error: ' . $sendErr, 500);
}
if (!$sendOk) {
  // DEV: Surface last log line for quicker diagnosis
  $logFile = __DIR__ . '/logs/mail_error.log';
  $lastMsg = 'Email could not be sent. Check mail_error.log and SMTP settings.';
  if (is_file($logFile)) {
    $lines = @file($logFile);
    if ($lines && count($lines)) $lastMsg = trim($lines[count($lines) - 1]);
  }
  json_out(false, $lastMsg, 500);
}

json_out(true, 'Verification code sent successfully.');
