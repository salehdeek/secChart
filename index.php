<?php
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
  header("Location: login.php"); exit;
}
if ((int)($_SESSION["is_verified"] ?? 0) !== 1) {
  header("Location: verify.php"); exit;
}
header("Location: home.php"); exit;
