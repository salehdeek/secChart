<?php
require_once "db.php";
require_login();

header("Content-Type: application/json; charset=utf-8");

$userId = (int)($_SESSION["user_id"] ?? 0);

$st = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
$st->execute([$userId]);

$count = (int)$st->fetchColumn();

echo json_encode([
  "ok" => true,
  "count" => $count
], JSON_UNESCAPED_UNICODE);
