<?php
// secChat/mailer.php
require_once __DIR__ . '/db.php';

function load_phpmailer(): array {
  // 1) Composer
  $autoload = __DIR__ . '/vendor/autoload.php';
  if (file_exists($autoload)) {
    require_once $autoload;
    return [true, 'composer'];
  }

  // 2) Manual folder: secChat/PHPMailer/src/*.php
  $p1 = __DIR__ . '/PHPMailer/src/PHPMailer.php';
  $p2 = __DIR__ . '/PHPMailer/src/SMTP.php';
  $p3 = __DIR__ . '/PHPMailer/src/Exception.php';

  if (file_exists($p1) && file_exists($p2) && file_exists($p3)) {
    require_once $p3;
    require_once $p2;
    require_once $p1;
    return [true, 'manual'];
  }

  return [false, 'PHPMailer not found. Put it in secChat/PHPMailer/src or install via Composer.'];
}

function send_otp_email(string $to, string $otp): array {
  $subject = 'SecChat - Your Login Verification Code';

  // Local logo (embed it into the email)
  // Put your logo here: secChat/assets/logo.png
  $logoPath = __DIR__ . '/pic/logo.png';

  // HTML Email
  $html = '
  <div style="font-family:Arial,Helvetica,sans-serif;background:#f6f7fb;padding:24px;">
    <div style="max-width:560px;margin:auto;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,.08);">

      <div style="background:#0f172a;padding:18px;text-align:center;">
        <img src="cid:seclogo" alt="SecChat" style="height:90px;display:inline-block;">
      </div>

      <div style="padding:24px;color:#111827;">
        <h2 style="margin:0 0 10px 0;font-size:18px;">Login verification code</h2>

        <p style="margin:0 0 14px 0;color:#374151;line-height:1.7;">
          We received a request to sign in to your <b>SecChat</b> account.
        </p>

        <div style="text-align:center;margin:18px 0 10px 0;">
          <div style="
            display:inline-block;
            background:#eef2ff;
            border:1px solid #c7d2fe;
            color:#1e1b4b;
            padding:14px 24px;
            border-radius:10px;
            font-size:28px;
            letter-spacing:6px;
            font-weight:700;">
            '.$otp.'
          </div>
        </div>

        <p style="margin:12px 0 0 0;color:#374151;line-height:1.7;">
          This code expires in <b>5 minutes</b>.
        </p>

        <p style="margin:14px 0 0 0;color:#6b7280;font-size:13px;line-height:1.6;">
          If you did not request this code, you can safely ignore this email.
        </p>
      </div>

      <div style="background:#f3f4f6;padding:12px;text-align:center;color:#6b7280;font-size:12px;">
        © '.date('Y').' SecChat
      </div>
    </div>
  </div>';

  // Plain text fallback
  $plain =
    "SecChat - Your Login Verification Code\n\n" .
    "Your code is: {$otp}\n" .
    "This code expires in 5 minutes.\n\n" .
    "If you did not request this code, ignore this email.";

  [$loaded, $how] = load_phpmailer();
  if (!$loaded) return [false, $how];

  try {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->CharSet = 'UTF-8';

    // SMTP settings (from db.php constants)
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USER;
    $mail->Password   = SMTP_PASS;
    $mail->SMTPSecure = SMTP_SECURE; // 'tls'
    $mail->Port       = SMTP_PORT;

    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    $mail->addAddress($to);

    // Embed local logo
    if (file_exists($logoPath)) {
      $mail->addEmbeddedImage($logoPath, 'seclogo');
    }

    $mail->Subject = $subject;

    // HTML + fallback
    $mail->isHTML(true);
    $mail->Body    = $html;
    $mail->AltBody = $plain;

    $mail->send();
    return [true, 'sent'];
  } catch (Exception $e) {
    return [false, 'SMTP send failed: ' . $e->getMessage()];
  }
}
