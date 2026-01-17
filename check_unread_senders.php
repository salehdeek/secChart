<?php
require_once "db.php";
require_login();
require_verified();

header("Content-Type: application/json; charset=utf-8");

$me = (int)($_SESSION["user_id"] ?? 0);

$st = $pdo->prepare("
  SELECT 
    m.sender_id,
    u.name,
    COUNT(*) AS cnt,
    MAX(m.id) AS last_id
  FROM messages m
  JOIN users u ON u.id = m.sender_id
  WHERE m.receiver_id = ?
    AND m.is_read = 0
    AND m.receiver_deleted = 0
  GROUP BY m.sender_id, u.name
  ORDER BY last_id DESC
  LIMIT 10
");
$st->execute([$me]);

$rows = $st->fetchAll();

$total = 0;
$senders = [];
foreach ($rows as $r) {
  $c = (int)$r["cnt"];
  $total += $c;
  $senders[] = [
    "user_id" => (int)$r["sender_id"],
    "name"    => (string)$r["name"],
    "count"   => $c
  ];
}

echo json_encode([
  "ok" => true,
  "total" => $total,
  "senders" => $senders
], JSON_UNESCAPED_UNICODE);
