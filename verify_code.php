
<?php
// verify_code.php — validates a 6-digit code (UTC-safe) and returns JSON
ob_start();
header('Content-Type: application/json; charset=utf-8');

function json_out(bool $ok, string $msg, array $extra = []): void {
    if (ob_get_length()) { ob_clean(); }
    http_response_code($ok ? 200 : 400);
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(false, 'Invalid request method.');
}

$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$code  = preg_replace('/\D+/', '', (string)($_POST['code'] ?? '')); // numeric only

if (!$email || !preg_match('/^\d{6}$/', $code)) {
    json_out(false, 'Invalid email or code.');
}

require_once __DIR__ . '/connect.php';
if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_errno) {
    json_out(false, 'Database connection not available.');
}

// Find latest unused, unexpired code (UTC)
$sql = "SELECT ID
        FROM email_verification
        WHERE Email = ? AND Code = ? AND UsedAt IS NULL AND ExpiresAt > UTC_TIMESTAMP()
        ORDER BY CreatedAt DESC
        LIMIT 1";
$stmt = $conn->prepare($sql);
if (!$stmt) json_out(false, 'Server error: cannot prepare statement.');
$stmt->bind_param('ss', $email, $code);
$stmt->execute();
$stmt->bind_result($rowId);
$found = $stmt->fetch();
$stmt->close();

if (!$found) {
    json_out(false, 'Verification code has expired or is invalid. Please request a new one.');
}

// Mark used
$u = $conn->prepare("UPDATE email_verification SET UsedAt = UTC_TIMESTAMP() WHERE ID = ?");
if (!$u) json_out(false, 'Server error: cannot prepare update.');
$u->bind_param('i', $rowId);
$u->execute();
$u->close();

json_out(true, 'Verification successful.');
