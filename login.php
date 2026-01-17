<?php
require_once "db.php";
require_once "mailer.php";

$email = "";
$err = "";

if (isset($_SESSION["user_id"])) {
  header("Location: home.php"); exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email = trim($_POST["email"] ?? "");
  $pass = $_POST["password"] ?? "";

  if ($email === "" || $pass === "") {
    $err = "املأ الحقول المطلوبة.";
  } else {
    $st = $pdo->prepare("SELECT id,name,email,password_hash,is_verified FROM users WHERE email=? LIMIT 1");
    $st->execute([$email]);
    $u = $st->fetch();

    if (!$u || !password_verify($pass, $u["password_hash"])) {
      $err = "بيانات الدخول غير صحيحة.";
    } else {
      // ✅ Trusted device -> دخول بدون OTP
      if (is_trusted_device($pdo, (int)$u["id"])) {
        $_SESSION["user_id"] = (int)$u["id"];
        $_SESSION["user_name"] = $u["name"];
        $_SESSION["user_email"] = $u["email"];
        $_SESSION["is_verified"] = (int)$u["is_verified"];
        header("Location: home.php"); exit;
      }

      // ✅ Pending session -> OTP
      $_SESSION["pending_user_id"] = (int)$u["id"];
      $_SESSION["pending_user_name"] = $u["name"];
      $_SESSION["pending_user_email"] = $u["email"];

      $otp = strval(random_int(100000, 999999));
      $hash = password_hash($otp, PASSWORD_DEFAULT);
      $expires = date("Y-m-d H:i:s", time() + 5*60);

      $pdo->prepare("UPDATE otp_codes SET is_used=1 WHERE user_id=? AND is_used=0")->execute([(int)$u["id"]]);
      $pdo->prepare("INSERT INTO otp_codes(user_id, code_hash, expires_at, is_used) VALUES (?,?,?,0)")
          ->execute([(int)$u["id"], $hash, $expires]);

      [$sent, $info] = send_otp_email($u["email"], $otp);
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
  <title>Login</title>
  <link rel="stylesheet" href="ui.css">
</head>
<body>
<div class="container">
  <div class="card">
    <div class="brand">
      <div class="brandLogo">🔒</div>
      <div class="brandName">SecChat</div>
    </div>

    <div class="h1">Welcome Back</div>
    <div class="p">Log in to your secure account</div>

    <?php if ($msg): ?><div class="alert ok"><?=e($msg)?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert err"><?=e($err)?></div><?php endif; ?>

    <form class="form" method="post" autocomplete="off">
      <div class="label">Email Address</div>
      <input class="input" name="email" value="<?=e($email)?>" placeholder="Enter your email" required>

      <div class="label">Password</div>
      <input class="input" type="password" name="password" placeholder="Enter your password" required>

      <div class="inline">
        <a class="link" href="forgot_password.php">Forgot Password?</a>
        <a class="link" href="register.php">Create New Account</a>
      </div>

      <div class="actions">
        <button class="btn" type="submit">Login</button>
        <a class="btnGhost" href="register.php" style="text-decoration:none;text-align:center;">Create New Account</a>
      </div>
    </form>

   
    <div class="footerLinks">
      <a class="link" href="terms.php">Terms of Service</a>
      <span class="dividerDot">•</span>
      <a class="link" href="privacy_policy.php">Privacy Policy</a>
    </div>
  </div>
</div>
</body>
</html>
