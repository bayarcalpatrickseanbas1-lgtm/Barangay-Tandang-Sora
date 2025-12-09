
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Composer autoloader (ensure path is correct in your project)
require_once __DIR__ . '/vendor/autoload.php';

/** SMTP CONFIG — EDIT THESE (use Gmail App Password; account must have 2FA enabled) **/
const MAIL_HOST         = 'smtp.gmail.com';
const MAIL_USERNAME     = 'rokusakuraxxx@gmail.com';      // your Gmail address
const MAIL_PASSWORD     = 'aqejlvzvirzouqwu';             // 16-char Gmail App Password
const MAIL_FROM_ADDR    = MAIL_USERNAME;                  // sender must match Gmail account
const MAIL_FROM_NAME    = 'Barangay Tandang Sora';

// Debug levels: 0 prod; 2 for additional logging to file
const MAIL_DEBUG        = 0;

// Primary path (SMTPS) then fallback (STARTTLS)
const MAIL_PRIMARY_SECURE = 'ssl';   // 'ssl' (SMTPS) on 465
const MAIL_PRIMARY_PORT   = 465;
const MAIL_FALLBACK_SECURE= 'tls';   // 'tls' (STARTTLS) on 587
const MAIL_FALLBACK_PORT  = 587;

/**
 * Configure a PHPMailer instance.
 */
function configureMailer(PHPMailer $mail, string $secure, int $port): void {
  $mail->isSMTP();
  $mail->Host       = MAIL_HOST;                      // IMPORTANT: keep hostname (no IP replacement)
  $mail->SMTPAuth   = true;
  $mail->Username   = MAIL_USERNAME;
  $mail->Password   = MAIL_PASSWORD;

  $mail->SMTPSecure = ($secure === 'ssl')
    ? PHPMailer::ENCRYPTION_SMTPS
    : PHPMailer::ENCRYPTION_STARTTLS;

  $mail->Port       = $port;

  $mail->Timeout       = 15;   // seconds
  $mail->SMTPKeepAlive = false;

  // Strong TLS options (avoid self-signed)
  $mail->SMTPOptions = [
    'ssl' => [
      'verify_peer'       => true,
      'verify_peer_name'  => true,
      'allow_self_signed' => false,
    ]
  ];

  // Debug → file logs (not stdout)
  $mail->SMTPDebug  = MAIL_DEBUG;
  if (MAIL_DEBUG > 0) {
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
    $mail->Debugoutput = function ($str, $level) use ($logDir) {
      @file_put_contents($logDir . '/smtp_debug.log', '[' . date('c') . "] L$level: $str\n", FILE_APPEND);
    };
  }

  $mail->setFrom(MAIL_FROM_ADDR, MAIL_FROM_NAME);
}

/**
 * Send an email via PHPMailer (SMTPS first, fallback to STARTTLS).
 */
function sendMail(string $toEmail, string $toName, string $subject, string $html, string $alt): bool {
  // Sanity: OpenSSL must be available for TLS/SSL
  if (!extension_loaded('openssl')) {
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
    @file_put_contents($logDir . '/mail_error.log',
      '[' . date('c') . "] OpenSSL extension missing; cannot use TLS/SSL\n", FILE_APPEND);
    return false;
  }

  $mail = new PHPMailer(true);
  try {
    // --- Primary: SMTPS (ssl:465) ---
    configureMailer($mail, MAIL_PRIMARY_SECURE, MAIL_PRIMARY_PORT);

    $mail->addAddress($toEmail, $toName);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = $html;
    $mail->AltBody = $alt;

    $mail->send();
    return true;

  } catch (Exception $e1) {
    // Log primary path error
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
    @file_put_contents($logDir . '/mail_error.log',
      '[' . date('c') . '] SMTPS error: ' . $mail->ErrorInfo . ' Exception: ' . $e1->getMessage() . PHP_EOL, FILE_APPEND);

    // --- Fallback: STARTTLS (tls:587) ---
    try {
      $mail2 = new PHPMailer(true);
      configureMailer($mail2, MAIL_FALLBACK_SECURE, MAIL_FALLBACK_PORT);

      $mail2->addAddress($toEmail, $toName);
      $mail2->isHTML(true);
      $mail2->Subject = $subject;
      $mail2->Body    = $html;
      $mail2->AltBody = $alt;

      $mail2->send();
      return true;

    } catch (Exception $e2) {
      @file_put_contents($logDir . '/mail_error.log',
        '[' . date('c') . '] STARTTLS error: ' . $mail2->ErrorInfo . ' Exception: ' . $e2->getMessage() . PHP_EOL, FILE_APPEND);
      return false;
    }
  }
}