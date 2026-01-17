<?php
require_once "db.php";
require_login();
require_verified();

$userName  = $_SESSION["user_name"]  ?? "User";
$userEmail = $_SESSION["user_email"] ?? "";

// ✅ عدّل هذا المسار حسب مكان واسم صورة اللوجو عندك
$logoPath = "pic/logo.png";
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>Home</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .homeBox{
      width:min(680px,92%);
      margin:70px auto;
      background:var(--panel);
      border:1px solid var(--line);
      border-radius:22px;
      padding:28px 22px;
      text-align:center;
    }
    .homeBox h2{margin:0}
    .homeBox p{color:var(--muted); margin:8px 0 0}

    .logoWrap{
      display:flex;
      justify-content:center;
      margin:22px 0 18px;
    }
    .logoWrap img{
      width:min(1000px, 100%);
      max-height:160px;
      object-fit:contain;
      filter: drop-shadow(0 12px 24px rgba(0,0,0,.25));
    }

    .row{
      display:flex;
      gap:12px;
      flex-wrap:wrap;
      justify-content:center;
      margin-top:18px;
    }
    .row a{
      flex:1;
      min-width:180px;
      text-align:center;
    }
  </style>
</head>
<body>
  <div class="homeBox">
    <h2>👋 Welcome, <?=e($userName)?> </h2>
    <p><?=e($userEmail)?></p>

    <!-- ✅ Logo in the center -->
    <div class="logoWrap">
      <img src="<?= e($logoPath) ?>" alt="Logo">
    </div>

    <!-- ✅ Buttons under the logo (English) -->
    <div class="row" dir="ltr">
      <a class="btn" href="chat.php">Open Chat</a>
      <a class="btn" href="profile_edit.php">Account Settings</a>
      <a class="btn" href="logout.php">Logout</a>
    </div>
  </div>
</body>
</html>
