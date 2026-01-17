<?php
require_once "db.php";
header("Content-Type: application/json; charset=utf-8");

require_login();
require_verified();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  echo json_encode(["ok"=>false]); exit;
}

$me = (int)$_SESSION["user_id"];
$conv_id = (int)($_POST["conversation_id"] ?? 0);
$other_id = (int)($_POST["other_id"] ?? 0);
$payload = $_POST["payload"] ?? "";

if ($conv_id<=0 || $other_id<=0 || $payload==="") {
  echo json_encode(["ok"=>false, "error"=>"bad_params"]); exit;
}

$a = min($me, $other_id);
$b = max($me, $other_id);

$st = $pdo->prepare("SELECT id FROM conversations WHERE id=? AND user1_id=? AND user2_id=? LIMIT 1");
$st->execute([$conv_id,$a,$b]);
if(!$st->fetch()){
  echo json_encode(["ok"=>false, "error"=>"invalid_conversation"]); exit;
}

// ✅ أظهر المحادثة للطرفين عند وصول رسالة جديدة (اختياري)
$pdo->prepare("UPDATE conversations SET user1_hidden=0, user2_hidden=0 WHERE id=?")->execute([$conv_id]);

$st = $pdo->prepare("
  INSERT INTO messages (conversation_id, sender_id, receiver_id, body, is_read, read_at, sender_deleted, receiver_deleted)
  VALUES (?,?,?,?,0,NULL,0,0)
");
$st->execute([$conv_id, $me, $other_id, $payload]);

echo json_encode(["ok"=>true], JSON_UNESCAPED_UNICODE);
