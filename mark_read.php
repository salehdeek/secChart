<?php
require_once "db.php";
require_login();
require_verified();

header("Content-Type: application/json; charset=utf-8");

$me = (int)$_SESSION["user_id"];
$message_id = (int)($_POST["message_id"] ?? 0);

if ($message_id <= 0) {
  echo json_encode(["ok"=>false, "error"=>"bad_message_id"], JSON_UNESCAPED_UNICODE);
  exit;
}

// علّم الرسالة مقروءة فقط إذا أنا المستلم ولم تُحذف من جهتي
$pdo->prepare("
  UPDATE messages
  SET is_read = 1, read_at = NOW()
  WHERE id = ?
    AND receiver_id = ?
    AND is_read = 0
    AND receiver_deleted = 0
")->execute([$message_id, $me]);

echo json_encode(["ok"=>true], JSON_UNESCAPED_UNICODE);
