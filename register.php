<?php
require_once "db.php";
require_once "mailer.php";

$err = "";
$ok  = "";
$name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $name  = trim($_POST["name"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $pass  = $_POST["password"] ?? "";
  $pass2 = $_POST["password2"] ?? "";

  if ($name==="" || $email==="" || $pass==="" || $pass2==="") {
    $err = "املأ كل الحقول.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $err = "الإيميل غير صحيح.";
  } elseif ($pass !== $pass2) {
    $err = "تأكيد كلمة السر غير مطابق.";
  } elseif (strlen($pass) < 6) {
    $err = "كلمة السر لازم 6 أحرف على الأقل.";
  } else {
    $st = $pdo->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
    $st->execute([$email]);
    if ($st->fetch()) {
      $err = "هذا الإيميل مستخدم من قبل.";
    } else {
      $hash = password_hash($pass, PASSWORD_DEFAULT);

      $pdo->prepare("INSERT INTO users(name,email,password_hash,is_verified) VALUES(?,?,?,0)")
          ->execute([$name,$email,$hash]);

      $uid = (int)$pdo->lastInsertId();

      // pending session
      $_SESSION["pending_user_id"] = $uid;
      $_SESSION["pending_user_name"] = $name;
      $_SESSION["pending_user_email"] = $email;

      // OTP
      $otp = strval(random_int(100000, 999999));
      $oh = password_hash($otp, PASSWORD_DEFAULT);
      $expires = date("Y-m-d H:i:s", time() + 5*60);

      $pdo->prepare("UPDATE otp_codes SET is_used=1 WHERE user_id=? AND is_used=0")->execute([$uid]);
      $pdo->prepare("INSERT INTO otp_codes(user_id, code_hash, expires_at, is_used) VALUES (?,?,?,0)")
          ->execute([$uid, $oh, $expires]);

      [$sent, $info] = send_otp_email($email, $otp);
      $_SESSION["msg"] = $sent ? "تم إرسال OTP إلى بريدك." : ("فشل إرسال OTP: " . $info);

      header("Location: verify.php"); exit;
    }
  }
}

$msg = $_SESSION["msg"] ?? "";
unset($_SESSION["msg"]);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Register</title>
  <link rel="stylesheet" href="ui.css">
</head>
<body>
<div class="container">
  <div class="card">
    <div class="brand">
      <div class="brandLogo">🔒</div>
      <div class="brandName">SecChat</div>
    </div>

    <div class="h1">Create Account</div>
    <div class="p">Join your secure chat account</div>

    <?php if ($msg): ?><div class="alert ok"><?=e($msg)?></div><?php endif; ?>
    <?php if ($ok): ?><div class="alert ok"><?=e($ok)?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert err"><?=e($err)?></div><?php endif; ?>

    <form class="form" method="post" autocomplete="off">
      <div class="label">Full Name</div>
      <input class="input" name="name" value="<?=e($name)?>" placeholder="Enter your name" required>

      <div class="label">Email Address</div>
      <input class="input" name="email" value="<?=e($email)?>" placeholder="Enter your email" required>

      <div class="label">Password</div>
      <input class="input" type="password" name="password" placeholder="Enter password" required>

      <div class="label">Confirm Password</div>
      <input class="input" type="password" name="password2" placeholder="Confirm password" required>

      <div class="actions">
        <button class="btn" type="submit">Create New Account</button>
        <a class="btnGhost" href="login.php" style="text-decoration:none;text-align:center;">Back to Login</a>
      </div>
    </form>

    <div class="footerLinks">
      <a class="link" href="#">Terms of Service</a>
      <span class="dividerDot">•</span>
      <a class="link" href="#">Privacy Policy</a>
    </div>
  </div>
</div>
</body>
</html>
