<?php
// ============================================================
//  includes/mailer.php  (also compatible as smtp_helper.php)
//  Bundled PHPMailer loader — NO Composer required.
//
//  Place the PHPMailer/ folder (from this package) inside:
//      your-project/includes/PHPMailer/
//  So the structure is:
//      includes/PHPMailer/src/PHPMailer.php
//      includes/PHPMailer/src/SMTP.php
//      includes/PHPMailer/src/Exception.php
// ============================================================
 
// ── Load PHPMailer ──────────────────────────────────────────
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
 
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
 
// ── SMTP Configuration ─────────────────────────────────────
// CHANGE these four lines to your actual Gmail + App Password:
define('MAIL_HOST',       'smtp.gmail.com');
define('MAIL_PORT',       587);
define('MAIL_USERNAME',   'hanzsicat00@gmail.com');    // <-- your Gmail address
define('MAIL_PASSWORD',   'pbyd zuaa yvby qgdw');     // <-- 16-char Gmail App Password
define('MAIL_FROM_EMAIL', 'hanzsicat00@gmail.com');    // <-- same Gmail address
define('MAIL_FROM_NAME',  'JPH Sports Complex');
 
/**
 * Returns a configured PHPMailer instance ready to send.
 */
function create_mailer(): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USERNAME;
    $mail->Password   = MAIL_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;
    $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    return $mail;
}
 
/**
 * Send email verification to a newly registered user.
 *
 * @param string $toEmail  Recipient email address
 * @param string $toName   Recipient full name
 * @param string $token    Unique verification token (64 hex chars)
 * @return bool  true on success, false on failure (error logged)
 */
function send_verification_email(string $toEmail, string $toName, string $token): bool
{
    // Build absolute verification URL
    $protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
 
    // Detect base path: strip /register.php or /admin/... from the script name
    $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
    $basePath  = rtrim($scriptDir, '/');
    // If register.php is called from within admin/ or similar, walk up one level
    if (str_ends_with($basePath, '/admin') || str_ends_with($basePath, '/superadmin')) {
        $basePath = dirname($basePath);
    }
 
    $verifyUrl = "$protocol://$host$basePath/verify_email.php?token=" . urlencode($token);
 
    try {
        $mail = create_mailer();
        $mail->addAddress($toEmail, $toName);
        $mail->Subject = 'Verify Your JPH Sports Complex Account';
        $mail->Body    = email_template_verification($toName, $verifyUrl);
        $mail->AltBody = "Hello " . explode(' ', $toName)[0] . ",\n\n"
                       . "Please verify your email by visiting:\n$verifyUrl\n\n"
                       . "This link expires in 24 hours.\n\nJPH Sports Complex";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('[JPH Mailer] ' . $e->getMessage());
        return false;
    }
}
 
/**
 * HTML email template for the verification message.
 */
function email_template_verification(string $name, string $url): string
{
    $firstName = htmlspecialchars(explode(' ', trim($name))[0]);
    $safeUrl   = htmlspecialchars($url);
 
    return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f0f2f5;font-family:'Segoe UI',Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f0f2f5;padding:40px 0;">
    <tr><td align="center">
      <table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.10);">
 
        <!-- Header -->
        <tr>
          <td style="background:#1a1a2e;padding:32px 36px;text-align:center;">
            <p style="margin:0 0 6px;font-size:12px;color:#f5c518;font-weight:700;letter-spacing:3px;text-transform:uppercase;">JPH Sports Complex</p>
            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;">Email Verification</h1>
          </td>
        </tr>
 
        <!-- Body -->
        <tr>
          <td style="padding:38px 36px 28px;">
            <p style="margin:0 0 14px;font-size:16px;color:#1a1a2e;font-weight:600;">Hello, {$firstName}!</p>
            <p style="margin:0 0 26px;font-size:14px;color:#555;line-height:1.75;">
              Thank you for registering at <strong>JPH Sports Complex</strong>.<br>
              Click the button below to verify your email address and activate your account.
            </p>
 
            <div style="text-align:center;margin:0 0 28px;">
              <a href="{$safeUrl}"
                 style="display:inline-block;background:#f5c518;color:#1a1a2e;padding:15px 40px;
                        border-radius:8px;text-decoration:none;font-weight:700;font-size:15px;
                        letter-spacing:0.3px;">
                ✓ &nbsp;Verify My Email Address
              </a>
            </div>
 
            <p style="margin:0 0 8px;font-size:13px;color:#888;">
              Or copy and paste this link into your browser:
            </p>
            <p style="margin:0 0 24px;font-size:12px;word-break:break-all;">
              <a href="{$safeUrl}" style="color:#2563eb;">{$safeUrl}</a>
            </p>
 
            <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:14px 16px;">
              <p style="margin:0;font-size:13px;color:#92400e;">
                ⏰ <strong>This link expires in 24 hours.</strong><br>
                If you did not create this account, you can safely ignore this email.
              </p>
            </div>
          </td>
        </tr>
 
        <!-- Footer -->
        <tr>
          <td style="background:#f9fafb;border-top:1px solid #e5e7eb;padding:18px 36px;text-align:center;">
            <p style="margin:0;font-size:12px;color:#9ca3af;">
              © 2026 JPH Sports Complex · All rights reserved
            </p>
          </td>
        </tr>
 
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
}