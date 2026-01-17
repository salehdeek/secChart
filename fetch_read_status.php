<?php
require_once "db.php";
header("Content-Type: application/json; charset=utf-8");

require_login();
require_verified();

$me = (int)$_SESSION["user_id"];
$conv_id = (int)($_GET["conversation_id"] ?? 0);
$other_id = (int)($_GET["other_id"] ?? 0);

if ($conv_id<=0 || $other_id<=0) { echo json_encode(["ok"=>false]); exit; }

$a=min($me,$other_id); $b=max($me,$other_id);
$st=$pdo->prepare("SELECT id FROM conversations WHERE id=? AND user1_id=? AND user2_id=? LIMIT 1");
$st->execute([$conv_id,$a,$b]);
if(!$st->fetch()){ echo json_encode(["ok"=>false]); exit; }

$st=$pdo->prepare("SELECT id, is_read FROM messages WHERE conversation_id=? AND sender_id=?");
$st->execute([$conv_id,$me]);

echo json_encode(["ok"=>true, "rows"=>$st->fetchAll()], JSON_UNESCAPED_UNICODE);
