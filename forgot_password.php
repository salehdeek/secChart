<?php
require_once "db.php";
require_once "mailer.php";

$err = "";
$ok  = "";

function create_reset_otp(PDO $pdo, int $user_id): string {
  $otp = strval(random_int(100000, 999999));
  $hash = password_hash($otp, PASSWORD_DEFAULT);
  $expires = date("Y-m-d H:i:s", time() + 5*60);

  $pdo->prepare("UPDATE otp_codes SET is_used=1 WHERE user_id=? AND is_used=0")->execute([$user_id]);
  $pdo->prepare("INSERT INTO otp_codes(user_id, code_hash, expires_at, is_used) VALUES (?,?,?,0)")
      ->execute([$user_id, $hash, $expires]);

  return $otp;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email = trim($_POST["email"] ?? "");

  if ($email === "") {
    $err = "أدخل الإيميل.";
  } else {
    // لا نكشف إذا الإيميل موجود أو لا
    $st = $pdo->prepare("SELECT id,email FROM users WHERE email=? LIMIT 1");
    $st->execute([$email]);
    $u = $st->fetch();

    if ($u) {
      $otp = create_reset_otp($pdo, (int)$u["id"]);
      send_otp_email($u["email"], $otp);
    }

    $_SESSION["reset_email"] = $email;
    header("Location: reset_password.php"); exit;
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Forgot Password</title>
  <link rel="stylesheet" href="ui.css">
</head>
<body>
<div class="container">
  <div class="card">
    <div class="brand">
      <div class="brandLogo">🔒</div>
      <div class="brandName">SecChat</div>
    </div>

    <div class="h1">Forgot Password</div>
    <div class="p">We will send an OTP to your email</div>

    <?php if ($err): ?><div class="alert err"><?=e($err)?></div><?php endif; ?>

    <form class="form" method="post" autocomplete="off">
      <div class="label">Email Address</div>
      <input class="input" name="email" type="email" placeholder="Enter your email" required>

      <div class="actions">
        <button class="btn" type="submit">Send OTP</button>
        <a class="btnGhost" href="login.php" style="text-decoration:none;text-align:center;">Back to Login</a>
      </div>
    </form>

    <div class="footerLinks">
      <a class="link" href="register.php">Create New Account</a>
    </div>
  </div>
</div>
</body>
</html>
