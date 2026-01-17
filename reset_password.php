<?php
require_once "db.php";
require_once "mailer.php";

$err = "";
$ok  = "";

function verify_reset_otp(PDO $pdo, int $user_id, string $code): array {
  $st = $pdo->prepare("SELECT id, code_hash, expires_at, is_used FROM otp_codes WHERE user_id=? ORDER BY id DESC LIMIT 1");
  $st->execute([$user_id]);
  $row = $st->fetch();
  if (!$row) return [false, "لا يوجد OTP. اطلب جديد."];

  if ((int)$row["is_used"] === 1) return [false, "هذا OTP مستخدم. اطلب جديد."];
  if (strtotime($row["expires_at"]) < time()) return [false, "انتهت صلاحية OTP. اطلب جديد."];
  if (!password_verify($code, $row["code_hash"])) return [false, "OTP غير صحيح."];

  $pdo->prepare("UPDATE otp_codes SET is_used=1 WHERE id=?")->execute([(int)$row["id"]]);
  return [true, "تم التحقق."];
}

function create_reset_otp(PDO $pdo, int $user_id): string {
  $otp = strval(random_int(100000, 999999));
  $hash = password_hash($otp, PASSWORD_DEFAULT);
  $expires = date("Y-m-d H:i:s", time() + 5*60);

  $pdo->prepare("UPDATE otp_codes SET is_used=1 WHERE user_id=? AND is_used=0")->execute([$user_id]);
  $pdo->prepare("INSERT INTO otp_codes(user_id, code_hash, expires_at, is_used) VALUES (?,?,?,0)")
      ->execute([$user_id, $hash, $expires]);

  return $otp;
}

$email = trim($_SESSION["reset_email"] ?? "");
if ($email === "") {
  header("Location: forgot_password.php"); exit;
}

$st = $pdo->prepare("SELECT id,email FROM users WHERE email=? LIMIT 1");
$st->execute([$email]);
$u = $st->fetch();
$user_id = $u ? (int)$u["id"] : 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $action = $_POST["action"] ?? "reset";

  if ($action === "resend") {
    if ($u) {
      $otp = create_reset_otp($pdo, $user_id);
      send_otp_email($u["email"], $otp);
    }
    $ok = "إذا الإيميل صحيح، تم إرسال OTP جديد. افحص البريد/Spam.";
  } else {
    $otp = trim($_POST["otp"] ?? "");
    $newPw = $_POST["new_password"] ?? "";
    $conf = $_POST["confirm_password"] ?? "";

    if ($otp==="" || $newPw==="" || $conf==="") $err = "املأ كل الحقول.";
    elseif (strlen($newPw) < 6) $err = "كلمة السر الجديدة لازم 6 أحرف على الأقل.";
    elseif ($newPw !== $conf) $err = "تأكيد كلمة السر غير متطابق.";
    else {
      if (!$u) {
        $err = "OTP غير صحيح أو انتهت صلاحيته.";
      } else {
        [$success, $msg] = verify_reset_otp($pdo, $user_id, $otp);
        if (!$success) $err = $msg;
        else {
          $hash = password_hash($newPw, PASSWORD_DEFAULT);
          $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$hash, $user_id]);

          // قوي: بعد تغيير كلمة السر، ألغي توثيق الأجهزة
          $pdo->prepare("UPDATE trusted_devices SET revoked=1 WHERE user_id=?")->execute([$user_id]);

          unset($_SESSION["reset_email"]);
          $_SESSION["msg"] = "تم تغيير كلمة السر بنجاح. سجل دخول الآن.";
          header("Location: login.php"); exit;
        }
      }
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Reset Password</title>
  <link rel="stylesheet" href="ui.css">
</head>
<body>
<div class="container">
  <div class="card">
    <div class="brand">
      <div class="brandLogo">🔒</div>
      <div class="brandName">SecChat</div>
    </div>

    <div class="h1">Reset Password</div>
    <div class="p">Enter OTP and set your new password</div>

    <?php if ($ok): ?><div class="alert ok"><?=e($ok)?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert err"><?=e($err)?></div><?php endif; ?>

    <form class="form" method="post" autocomplete="off">
      <input type="hidden" name="action" value="reset">

      <div class="label">OTP Code</div>
      <input class="input" name="otp" placeholder="Enter 6-digit code" required>

      <div class="label">New Password</div>
      <input class="input" type="password" name="new_password" placeholder="Enter new password" required>

      <div class="label">Confirm New Password</div>
      <input class="input" type="password" name="confirm_password" placeholder="Confirm new password" required>

      <div class="actions">
        <button class="btn" type="submit">Save New Password</button>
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
