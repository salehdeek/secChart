<?php
// logout.php
declare(strict_types=1);
require_once __DIR__ . "/db.php";

require_login();

$meId = (int)$_SESSION['user_id'];

// (اختياري) سلوكك السابق: حذف الرسائل من جهة المستخدم عند الخروج
// إذا بدك تظل نفس الفكرة (تنحذف الرسائل من جهازه عند logout) خليه كما هو:
try {
  $pdo->prepare("UPDATE messages SET sender_deleted = 1 WHERE sender_id = ?")->execute([$meId]);
  $pdo->prepare("UPDATE messages SET receiver_deleted = 1 WHERE receiver_id = ?")->execute([$meId]);
} catch (Throwable $e) {
  // تجاهل
}

// ⚠️ لا تعمل clear_trusted_device_cookie(); لأنه هكذا بتخرب فكرة الجهاز الموثوق

// إنهاء الجلسة
$_SESSION = [];
if (ini_get("session.use_cookies")) {
  $params = session_get_cookie_params();
  setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}
session_destroy();

header("Location: login.php");
exit;
