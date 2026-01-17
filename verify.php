<?php
require_once "db.php";
require_once "mailer.php";

$err = "";
$ok  = "";

// لازم pending من login
if (!isset($_SESSION["pending_user_id"], $_SESSION["pending_user_email"], $_SESSION["pending_user_name"])) {
  $_SESSION["msg"] = "جلسة التحقق غير صالحة. سجل دخول مرة أخرى.";
  header("Location: login.php"); exit;
}

$user_id = (int)$_SESSION["pending_user_id"];
$email   = (string)$_SESSION["pending_user_email"];

function verify_otp(PDO $pdo, int $user_id, string $code): array {
  $st = $pdo->prepare("SELECT id, code_hash, expires_at, is_used FROM otp_codes WHERE user_id=? ORDER BY id DESC LIMIT 1");
  $st->execute([$user_id]);
  $row = $st->fetch();
  if (!$row) return [false, "لا يوجد OTP. اضغط إعادة إرسال."];

  if ((int)$row["is_used"] === 1) return [false, "هذا OTP مستخدم. اطلب جديد."];
  if (strtotime($row["expires_at"]) < time()) return [false, "انتهت صلاحية OTP. اطلب جديد."];
  if (!password_verify($code, $row["code_hash"])) return [false, "OTP غير صحيح."];

  $pdo->prepare("UPDATE otp_codes SET is_used=1 WHERE id=?")->execute([(int)$row["id"]]);
  return [true, "تم التحقق."];
}

function create_otp(PDO $pdo, int $user_id): string {
  $otp = strval(random_int(100000, 999999));
  $hash = password_hash($otp, PASSWORD_DEFAULT);
  $expires = date("Y-m-d H:i:s", time() + 5*60);

  $pdo->prepare("UPDATE otp_codes SET is_used=1 WHERE user_id=? AND is_used=0")->execute([$user_id]);
  $pdo->prepare("INSERT INTO otp_codes(user_id, code_hash, expires_at, is_used) VALUES (?,?,?,0)")
      ->execute([$user_id, $hash, $expires]);

  return $otp;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $action = $_POST["action"] ?? "verify";

  if ($action === "resend") {
    $otp = create_otp($pdo, $user_id);
    [$sent, $info] = send_otp_email($email, $otp);
    if (!$sent) $err = "فشل إعادة إرسال OTP: " . $info;
    else $ok = "تم إرسال OTP جديد. افحص البريد/Spam.";
  } else {
    $code = trim($_POST["otp"] ?? "");
    if ($code === "" || strlen($code) < 4) {
      $err = "أدخل OTP صحيح.";
    } else {
      [$success, $msg] = verify_otp($pdo, $user_id, $code);
      if (!$success) {
        $err = $msg;
      } else {
        // login final
        $_SESSION["user_id"] = $user_id;
        $_SESSION["user_name"] = (string)$_SESSION["pending_user_name"];
        $_SESSION["user_email"] = (string)$_SESSION["pending_user_email"];

        $_SESSION["is_verified"] = 1;
        $pdo->prepare("UPDATE users SET is_verified=1 WHERE id=?")->execute([$user_id]);

        // trust device
        trust_this_device($pdo, $user_id, 30);

        unset($_SESSION["pending_user_id"], $_SESSION["pending_user_name"], $_SESSION["pending_user_email"], $_SESSION["otp_sent_once"]);

        header("Location: home.php"); exit;
      }
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Verify OTP</title>
  <link rel="stylesheet" href="ui.css">
</head>
<body>
<div class="container">
  <div class="card">
    <div class="brand">
      <div class="brandLogo">🔒</div>
      <div class="brandName">SecChat</div>
    </div>

    <div class="h1">Two-Factor Verification</div>
    <div class="p">Enter the OTP sent to your email</div>

    <?php if ($ok): ?><div class="alert ok"><?=e($ok)?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert err"><?=e($err)?></div><?php endif; ?>

    <form class="form" method="post" autocomplete="off">
      <input type="hidden" name="action" value="verify">
      <div class="label">OTP Code</div>
      <input class="input" name="otp" placeholder="Enter 6-digit code" required>

      <div class="actions">
        <button class="btn" type="submit">Verify</button>
      </div>
    </form>

    <form class="form" method="post" style="margin-top:10px;">
      <input type="hidden" name="action" value="resend">
      <button class="btnGhost" type="submit">Resend OTP</button>
    </form>

    <div class="footerLinks">
      <a class="link" href="login.php">Back to Login</a>
    </div>
  </div>
</div>
</body>
</html>
