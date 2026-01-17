<?php
require_once "db.php";
require_once "mailer.php";

require_login();
require_verified();

$me = (int)$_SESSION["user_id"];
$meName = $_SESSION["user_name"] ?? "User";
$meEmail = $_SESSION["user_email"] ?? "";

$err = "";
$ok  = "";

// step: form | otp_update | otp_delete
$step = $_GET["step"] ?? "form";

$st = $pdo->prepare("SELECT id, name, email, password_hash FROM users WHERE id=? LIMIT 1");
$st->execute([$me]);
$user = $st->fetch();
if (!$user) die("User not found");

// ===================== OTP helpers =====================
function create_otp(PDO $pdo, int $user_id): string {
  $otp = strval(random_int(100000, 999999));
  $hash = password_hash($otp, PASSWORD_DEFAULT);
  $expires = date("Y-m-d H:i:s", time() + 5*60);

  $pdo->prepare("UPDATE otp_codes SET is_used=1 WHERE user_id=? AND is_used=0")->execute([$user_id]);
  $pdo->prepare("INSERT INTO otp_codes(user_id, code_hash, expires_at, is_used) VALUES (?,?,?,0)")
      ->execute([$user_id, $hash, $expires]);

  return $otp;
}

function verify_otp(PDO $pdo, int $user_id, string $code): array {
  $st = $pdo->prepare("SELECT id, code_hash, expires_at, is_used FROM otp_codes WHERE user_id=? ORDER BY id DESC LIMIT 1");
  $st->execute([$user_id]);
  $row = $st->fetch();
  if (!$row) return [false, "لا يوجد OTP. اطلب جديد."];
  if ((int)$row["is_used"] === 1) return [false, "هذا OTP مستخدم. اطلب جديد."];
  if (strtotime($row["expires_at"]) < time()) return [false, "انتهت صلاحية OTP. اطلب جديد."];
  if (!password_verify($code, $row["code_hash"])) return [false, "OTP غير صحيح."];

  $pdo->prepare("UPDATE otp_codes SET is_used=1 WHERE id=?")->execute([(int)$row["id"]]);
  return [true, "OK"];
}

// ===================== Revoke trusted device =====================
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "revoke_device") {
  $token = $_COOKIE["secchat_device"] ?? "";
  if ($token === "") {
    $ok = "هذا الجهاز غير موثوق أصلًا.";
  } else {
    $h = hash("sha256", $token);
    $pdo->prepare("UPDATE trusted_devices SET revoked=1 WHERE user_id=? AND token_hash=?")->execute([$me, $h]);

    $secure = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off");
    $opts = ["expires"=>time()-3600,"path"=>"/","httponly"=>true,"samesite"=>"Lax"];
    if ($secure) $opts["secure"] = true;
    setcookie("secchat_device", "", $opts);

    $ok = "تمت إزالة توثيق هذا الجهاز ✅";
  }
  $step = "form";
}

// ===================== (A) UPDATE FLOW =====================
// prepare_update -> send OTP -> confirm_update
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "prepare_update") {

  $newName  = trim($_POST["name"] ?? "");
  $newEmail = trim($_POST["email"] ?? "");
  $currPw   = $_POST["current_password"] ?? "";
  $newPw    = $_POST["new_password"] ?? "";
  $confPw   = $_POST["confirm_password"] ?? "";

  if ($currPw === "" || !password_verify($currPw, $user["password_hash"])) {
    $err = "كلمة السر الحالية غير صحيحة.";
  } else {

    $fields = [];

    // ✅ الاسم
    if ($newName !== "" && $newName !== $user["name"]) {
      if (mb_strlen($newName) < 2) {
        $err = "الاسم قصير جدًا.";
      } else {
        $fields["name"] = $newName;
      }
    }

    // ✅ الإيميل
    if ($err === "" && $newEmail !== "" && $newEmail !== $user["email"]) {
      if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $err = "الإيميل غير صالح.";
      } else {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email=? AND id<>? LIMIT 1");
        $chk->execute([$newEmail, $me]);
        if ($chk->fetch()) $err = "هذا الإيميل مستخدم من قبل.";
        else $fields["email"] = $newEmail;
      }
    }

    // ✅ كلمة السر (اختياري)
    if ($err === "" && $newPw !== "") {
      if (strlen($newPw) < 6) $err = "كلمة السر الجديدة 6 أحرف على الأقل.";
      elseif ($newPw !== $confPw) $err = "تأكيد كلمة السر غير متطابق.";
      else $fields["password_hash"] = password_hash($newPw, PASSWORD_DEFAULT);
    }

    if ($err === "" && count($fields) === 0) {
      $err = "لا يوجد تغييرات.";
    }

    if ($err === "") {
      $_SESSION["profile_pending_update"] = $fields;

      // OTP إلى الإيميل الحالي
      $otp = create_otp($pdo, $me);
      [$sent, $info] = send_otp_email($user["email"], $otp);

      if (!$sent) {
        unset($_SESSION["profile_pending_update"]);
        $err = "فشل إرسال OTP: " . $info;
      } else {
        header("Location: profile_edit.php?step=otp_update"); exit;
      }
    }
  }

  $step = "form";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "confirm_update") {
  $otp = trim($_POST["otp"] ?? "");
  $pending = $_SESSION["profile_pending_update"] ?? null;

  if (!$pending || !is_array($pending) || count($pending) === 0) {
    $err = "لا يوجد تعديل معلّق.";
    $step = "form";
  } elseif ($otp === "") {
    $err = "أدخل OTP.";
    $step = "otp_update";
  } else {
    [$success, $msg] = verify_otp($pdo, $me, $otp);
    if (!$success) {
      $err = $msg;
      $step = "otp_update";
    } else {
      $setParts = [];
      $vals = [];
      foreach ($pending as $k => $v) { $setParts[] = "$k=?"; $vals[] = $v; }
      $vals[] = $me;

      $pdo->prepare("UPDATE users SET " . implode(", ", $setParts) . " WHERE id=?")->execute($vals);

      // تحديث session
      if (isset($pending["name"]))  $_SESSION["user_name"]  = $pending["name"];
      if (isset($pending["email"])) $_SESSION["user_email"] = $pending["email"];

      unset($_SESSION["profile_pending_update"]);

      $ok = "تم حفظ التغييرات ✅";
      $step = "form";

      // reload
      $st = $pdo->prepare("SELECT id, name, email, password_hash FROM users WHERE id=? LIMIT 1");
      $st->execute([$me]);
      $user = $st->fetch();
    }
  }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "resend_update_otp") {
  $pending = $_SESSION["profile_pending_update"] ?? null;

  if (!$pending || !is_array($pending) || count($pending) === 0) {
    $err = "لا يوجد تعديل معلّق.";
    $step = "form";
  } else {
    $otp = create_otp($pdo, $me);
    [$sent, $info] = send_otp_email($user["email"], $otp);
    if (!$sent) $err = "فشل الإرسال: " . $info;
    else $ok = "تم إرسال OTP جديد.";
    $step = "otp_update";
  }
}

// ===================== (B) DELETE ACCOUNT FLOW =====================
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "prepare_delete") {
  $_SESSION["delete_account_pending"] = 1;

  $otp = create_otp($pdo, $me);
  [$sent, $info] = send_otp_email($user["email"], $otp);
  if (!$sent) {
    unset($_SESSION["delete_account_pending"]);
    $err = "فشل إرسال OTP: " . $info;
    $step = "form";
  } else {
    header("Location: profile_edit.php?step=otp_delete"); exit;
  }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "confirm_delete") {
  $otp = trim($_POST["otp"] ?? "");

  if (!isset($_SESSION["delete_account_pending"])) {
    $err = "لا يوجد طلب حذف معلّق.";
    $step = "form";
  } elseif ($otp === "") {
    $err = "أدخل OTP.";
    $step = "otp_delete";
  } else {
    [$success, $msg] = verify_otp($pdo, $me, $otp);
    if (!$success) {
      $err = $msg;
      $step = "otp_delete";
    } else {
      try {
        $pdo->beginTransaction();

        $pdo->prepare("DELETE FROM messages WHERE sender_id=? OR receiver_id=?")->execute([$me, $me]);
        $pdo->prepare("DELETE FROM conversations WHERE user1_id=? OR user2_id=?")->execute([$me, $me]);
        $pdo->prepare("DELETE FROM otp_codes WHERE user_id=?")->execute([$me]);
        $pdo->prepare("DELETE FROM trusted_devices WHERE user_id=?")->execute([$me]);
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$me]);

        $pdo->commit();
      } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = "فشل حذف الحساب. جرّب مرة أخرى.";
        $step = "form";
        goto render_page;
      }

      $secure = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off");
      $opts = ["expires"=>time()-3600,"path"=>"/","httponly"=>true,"samesite"=>"Lax"];
      if ($secure) $opts["secure"] = true;
      setcookie("secchat_device", "", $opts);

      session_unset();
      session_destroy();

      header("Location: login.php");
      exit;
    }
  }
}

render_page:
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>My Account</title>
  <link rel="stylesheet" href="ui.css">
</head>
<body>
<div class="shell">
  <aside class="side">
    <div class="profile">
      <div class="pfp"><?= e(mb_strtoupper(mb_substr($meName,0,1))) ?></div>
      <div class="pmeta">
        <div class="n"><?= e($meName) ?></div>
        <div class="e"><?= e($meEmail) ?></div>
      </div>
    </div>

    <div class="sideNav">
      <a href="chat.php">💬 Chats</a>
      <a href="users.php">👤 Contacts</a>
      <a class="active" href="profile_edit.php">⚙ My Account</a>
      <a href="logout.php">🚪 Logout</a>
       <a class="active" href="privacy_policy.php">📜Privacy Policy</a>


    </div>
  </aside>

  <main class="main">
    <div class="sectionTitle">My Account</div>

    <?php if ($ok): ?><div class="alert ok" style="max-width:820px;"><?=e($ok)?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert err" style="max-width:820px;"><?=e($err)?></div><?php endif; ?>

    <div class="panel">
      <h3>Account Info</h3>

      <div class="label">Current Name</div>
      <input class="input" value="<?=e($user["name"])?>" disabled>

      <div class="label">Current Email</div>
      <input class="input" value="<?=e($user["email"])?>" disabled>

      <div class="hr"></div>

      <?php if ($step === "otp_update"): ?>
        <h3>Two-Factor Confirmation</h3>
        <small>Enter OTP to confirm your changes.</small>

        <form method="post" class="form" style="margin-top:10px;">
          <input type="hidden" name="action" value="confirm_update">
          <div class="label">OTP</div>
          <input class="input" name="otp" required>
          <div class="saveRow">
            <button class="btnSmall primary" type="submit">Confirm</button>
            <a class="btnSmall" href="profile_edit.php" style="text-decoration:none;">Cancel</a>
          </div>
        </form>

        <form method="post" style="margin-top:10px;">
          <input type="hidden" name="action" value="resend_update_otp">
          <button class="btnSmall" type="submit">Resend OTP</button>
        </form>

      <?php elseif ($step === "otp_delete"): ?>
        <h3 style="color:#b91c1c;">Delete Account</h3>
        <small style="color:#b91c1c;">This action is permanent. Enter OTP to confirm.</small>

        <form method="post" class="form" style="margin-top:10px;">
          <input type="hidden" name="action" value="confirm_delete">
          <div class="label">OTP</div>
          <input class="input" name="otp" required>
          <div class="saveRow">
            <button class="btnSmall primary" type="submit" style="background:#ef4444;">Delete Account</button>
            <a class="btnSmall" href="profile_edit.php" style="text-decoration:none;">Cancel</a>
          </div>
        </form>

      <?php else: ?>
        <h3>Change Account Data</h3>
        <small>Any change requires current password + OTP.</small>

        <form method="post" class="form" autocomplete="off">
          <input type="hidden" name="action" value="prepare_update">

          <div class="label">New Name (optional)</div>
          <input class="input" name="name" placeholder="Enter new name">

          <div class="label">New Email (optional)</div>
          <input class="input" name="email" placeholder="Enter new email">

          <div class="hr"></div>

          <h3 style="margin-top:0;">Change Password</h3>
          <div class="label">Current Password</div>
          <input class="input" type="password" name="current_password" required placeholder="Enter your current password">

          <div class="row" style="margin-top:10px;">
            <div>
              <div class="label">New Password</div>
              <input class="input" type="password" name="new_password" placeholder="Enter new password">
            </div>
            <div>
              <div class="label">Confirm New Password</div>
              <input class="input" type="password" name="confirm_password" placeholder="Confirm new password">
            </div>
          </div>

          <div class="saveRow">
            <button class="btnSmall primary" type="submit">Save Changes</button>
          </div>
        </form>

        <div class="hr"></div>

        <h3>Trusted Device</h3>
        <small>Remove trusted status for this browser (OTP required next login).</small>
        <form method="post" onsubmit="return confirm('Remove trusted device for this browser?');" style="margin-top:10px;">
          <input type="hidden" name="action" value="revoke_device">
          <button class="btnSmall" type="submit">Remove Trusted Device</button>
        </form>

        <div class="hr"></div>

        <h3 style="color:#b91c1c;">Delete Account</h3>
        <small style="color:#b91c1c;">We will send an OTP to confirm account deletion.</small>
        <form method="post" onsubmit="return confirm('Warning: This is permanent. Continue?');" style="margin-top:10px;">
          <input type="hidden" name="action" value="prepare_delete">
          <button class="btnSmall" type="submit" style="border-color: rgba(239,68,68,.35); color:#b91c1c;">
            Request OTP to Delete Account
          </button>
        </form>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>
