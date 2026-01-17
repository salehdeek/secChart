<?php
require_once "db.php";
header("Content-Type: application/json; charset=utf-8");

require_login();
require_verified();

$me = (int)$_SESSION["user_id"];
$conv_id = (int)($_GET["conversation_id"] ?? 0);
$other_id = (int)($_GET["other_id"] ?? 0);
$after_id = (int)($_GET["after_id"] ?? 0);

if ($conv_id<=0 || $other_id<=0) { echo json_encode(["ok"=>false]); exit; }

$a = min($me, $other_id);
$b = max($me, $other_id);

// تحقق من المحادثة
$st = $pdo->prepare("SELECT id FROM conversations WHERE id=? AND user1_id=? AND user2_id=? LIMIT 1");
$st->execute([$conv_id,$a,$b]);
if(!$st->fetch()){ echo json_encode(["ok"=>false]); exit; }

// اجلب الرسائل الجديدة (مع فلترة الحذف من جهتي)
$st = $pdo->prepare("
  SELECT id, sender_id, receiver_id, body, sent_at, is_read, read_at
  FROM messages
  WHERE conversation_id=? AND id > ?
    AND (
      (sender_id=? AND sender_deleted=0)
      OR
      (receiver_id=? AND receiver_deleted=0)
    )
  ORDER BY id ASC
");
$st->execute([$conv_id, $after_id, $me, $me]);
$messages = $st->fetchAll();

// ✅ طالما أنا فاتح المحادثة: أي رسالة وصلت لي من الطرف الآخر اعتبرها مقروءة فورًا
$idsToMark = [];
foreach ($messages as $m) {
  if ((int)$m["receiver_id"] === $me
      && (int)$m["sender_id"] === $other_id
      && (int)$m["is_read"] === 0) {
    $idsToMark[] = (int)$m["id"];
  }
}

if ($idsToMark) {
  $in = implode(",", array_fill(0, count($idsToMark), "?"));
  $params = $idsToMark;
  $params[] = $me;

  $pdo->prepare("
    UPDATE messages
    SET is_read=1, read_at=NOW()
    WHERE id IN ($in)
      AND receiver_id=?
      AND receiver_deleted=0
  ")->execute($params);

  // حدّث القيمة بالاستجابة
  foreach ($messages as &$m) {
    if ((int)$m["receiver_id"] === $me && (int)$m["sender_id"] === $other_id) {
      $m["is_read"] = 1;
    }
  }
}

echo json_encode(["ok"=>true, "messages"=>$messages], JSON_UNESCAPED_UNICODE);
