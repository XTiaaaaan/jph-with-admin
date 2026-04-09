<?php
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';

function send_verification_email($to_email, $name, $token) {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'hanzsicat00@gmail.com';
        $mail->Password   = 'pbyd zuaa yvby qgdw'; // <-- update this
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('hanzsicat00@gmail.com', 'JPH Sports Complex');
        $mail->addAddress($to_email, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Verify Your JPH Sports Complex Account';
        $mail->Body    = email_template($name, $token);
        $mail->AltBody = "Hi $name, please verify your email: http://jph-sports.free.nf/verify.php?token=$token";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer: ' . $mail->ErrorInfo);
        return false;
    }
}

function email_template($name, $token) {
    $firstName = htmlspecialchars(explode(' ', trim($name))[0]);
    $verifyUrl = "http://localhost/jph-sports-php/verify.php?token=" . urlencode($token);

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:0;background-color:#f0f2f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f0f2f5;padding:40px 16px;">
    <tr><td align="center">
      <table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.10);">
        <!-- Header -->
        <tr>
          <td style="background:linear-gradient(135deg,#1a1a2e 0%,#16213e 100%);padding:36px 40px;text-align:center;">
            <div style="background:#f5c518;border-radius:50%;width:60px;height:60px;line-height:60px;text-align:center;font-size:28px;margin:0 auto 14px;">🏆</div>
            <span style="font-size:11px;font-weight:700;letter-spacing:4px;color:#f5c518;text-transform:uppercase;">JPH Sports Complex</span>
            <h1 style="margin:8px 0 0;color:#ffffff;font-size:24px;font-weight:700;">Email Verification</h1>
          </td>
        </tr>
        <!-- Body -->
        <tr>
          <td style="padding:40px 40px 32px;">
            <p style="margin:0 0 10px;font-size:18px;font-weight:600;color:#1a1a2e;">Hello, {$firstName}! 👋</p>
            <p style="margin:0 0 28px;font-size:14px;color:#6b7280;line-height:1.8;">
              Welcome to <strong style="color:#1a1a2e;">JPH Sports Complex</strong>! Please verify your email address to activate your account and start booking courts.
            </p>
            <table width="100%" cellpadding="0" cellspacing="0">
              <tr>
                <td align="center" style="padding:4px 0 32px;">
                  <a href="{$verifyUrl}" style="display:inline-block;background:#f5c518;color:#1a1a2e;padding:16px 48px;border-radius:50px;text-decoration:none;font-weight:700;font-size:15px;">
                    ✓ &nbsp; Verify My Email
                  </a>
                </td>
              </tr>
            </table>
            <hr style="border:none;border-top:1px solid #e5e7eb;margin:0 0 24px;">
            <p style="margin:0 0 8px;font-size:13px;color:#9ca3af;">Or copy and paste this link into your browser:</p>
            <p style="margin:0 0 24px;font-size:12px;word-break:break-all;">
              <a href="{$verifyUrl}" style="color:#2563eb;">{$verifyUrl}</a>
            </p>
            <table width="100%" cellpadding="0" cellspacing="0">
              <tr>
                <td style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:16px 18px;">
                  <p style="margin:0;font-size:13px;color:#92400e;line-height:1.7;">
                    ⏰ <strong>This link expires in 24 hours.</strong><br>
                    If you did not create this account, you can safely ignore this email.
                  </p>
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <!-- Sports strip -->
        <tr>
          <td style="background:#f9fafb;padding:18px 40px;text-align:center;border-top:1px solid #f3f4f6;">
            <span style="font-size:22px;margin:0 6px;">⚽</span>
            <span style="font-size:22px;margin:0 6px;">🏀</span>
            <span style="font-size:22px;margin:0 6px;">🏸</span>
            <span style="font-size:22px;margin:0 6px;">🎾</span>
            <span style="font-size:22px;margin:0 6px;">🏐</span>
          </td>
        </tr>
        <!-- Footer -->
        <tr>
          <td style="background:#1a1a2e;padding:20px 40px;text-align:center;">
            <p style="margin:0 0 4px;font-size:12px;color:#6b7280;">© 2026 JPH Sports Complex · All rights reserved</p>
            <p style="margin:0;font-size:11px;color:#4b5563;">This is an automated message, please do not reply.</p>
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
}
?>
