<?php
require_once "db.php";
require_login();
require_verified();

$me = (int)$_SESSION["user_id"];
$meName = $_SESSION["user_name"] ?? "User";
$meEmail = $_SESSION["user_email"] ?? "";

$q = trim($_GET["q"] ?? "");

if ($q !== "") {
  $st = $pdo->prepare("SELECT id,name,email FROM users WHERE id<>? AND (name LIKE ? OR email LIKE ?) ORDER BY name ASC LIMIT 200");
  $like = "%" . $q . "%";
  $st->execute([$me, $like, $like]);
} else {
  $st = $pdo->prepare("SELECT id,name,email FROM users WHERE id<>? ORDER BY name ASC LIMIT 200");
  $st->execute([$me]);
}
$users = $st->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Contacts</title>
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

    <form class="sideSearch" method="get">
      <span style="opacity:.6">🔍</span>
      <input name="q" value="<?= e($q) ?>" placeholder="Search by email or name">
    </form>

    <div class="sideNav">
      <a href="chat.php">💬 Chats</a>
      <a class="active" href="users.php">👤 All Contacts</a>
      <a href="profile_edit.php">⚙ My Account</a>
      <a href="logout.php">🚪 Logout</a>
    </div>

    <div class="sideBottom">
      <button class="smallBtn" type="button" onclick="location.href='users.php'">＋ Add Contact</button>
    </div>
  </aside>

  <main class="main">
    <div class="sectionTitle">All Contacts</div>

    <div class="cards">
      <?php foreach($users as $u): ?>
        <div class="item">
          <div class="pfp"><?= e(mb_strtoupper(mb_substr($u["name"],0,1))) ?></div>
          <div>
            <div class="name"><?= e($u["name"]) ?></div>
            <div class="email"><?= e($u["email"]) ?></div>
          </div>

          <div class="itemRight">
            <div class="lock" title="Encrypted">🔒</div>
            <a class="dots" href="chat.php?user_id=<?= (int)$u["id"] ?>" title="Open Chat" style="text-decoration:none;">⋮</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div style="margin-top:14px;color:var(--muted);font-size:12px;">
      اضغط ⋮ لفتح المحادثة مع المستخدم.
    </div>
  </main>
</div>
</body>
</html>
