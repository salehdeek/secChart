<?php
require_once "db.php";
require_login();
require_verified();

$me = (int)$_SESSION["user_id"];
$meName = $_SESSION["user_name"] ?? "User";
$meEmail = $_SESSION["user_email"] ?? "";

// conversation selected by user_id
$other_id = (int)($_GET["user_id"] ?? 0);

// ===== Sidebar conversations list =====
// نجلب كل المحادثات + الطرف الآخر + آخر وقت + عدد غير المقروء
$st = $pdo->prepare("
  SELECT
    c.id AS conv_id,
    CASE WHEN c.user1_id = ? THEN c.user2_id ELSE c.user1_id END AS other_id,
    u.name AS other_name,
    u.email AS other_email,
    (
      SELECT MAX(m.sent_at)
      FROM messages m
      WHERE m.conversation_id = c.id
        AND (
          (m.sender_id = ? AND m.sender_deleted = 0)
          OR
          (m.receiver_id = ? AND m.receiver_deleted = 0)
        )
    ) AS last_time,
    (
      SELECT COUNT(*)
      FROM messages m2
      WHERE m2.conversation_id = c.id
        AND m2.receiver_id = ?
        AND m2.is_read = 0
        AND m2.receiver_deleted = 0
    ) AS unread_count
  FROM conversations c
  JOIN users u
    ON u.id = CASE WHEN c.user1_id = ? THEN c.user2_id ELSE c.user1_id END
  WHERE (c.user1_id = ? AND c.user1_hidden = 0)
     OR (c.user2_id = ? AND c.user2_hidden = 0)
  ORDER BY last_time DESC
");
$st->execute([$me,$me,$me,$me,$me,$me,$me]);
$convs = $st->fetchAll();

// ===== If selected conversation, build/get conv + messages like conversation.php =====
$other = null;
$conv_id = 0;
$msgs = [];
$last_id = 0;

if ($other_id > 0 && $other_id !== $me) {
  $st = $pdo->prepare("SELECT id,name,email FROM users WHERE id=? LIMIT 1");
  $st->execute([$other_id]);
  $other = $st->fetch();

  if ($other) {
    $a = min($me, $other_id);
    $b = max($me, $other_id);

    // get/create conversation
    $st = $pdo->prepare("SELECT id FROM conversations WHERE user1_id=? AND user2_id=? LIMIT 1");
    $st->execute([$a,$b]);
    $row = $st->fetch();
    if (!$row) {
      $pdo->prepare("INSERT INTO conversations(user1_id,user2_id) VALUES(?,?)")->execute([$a,$b]);
      $conv_id = (int)$pdo->lastInsertId();
    } else {
      $conv_id = (int)$row["id"];
    }

    // بمجرد فتح المحادثة: اقرأ رسائل الطرف الآخر إليّ (حتى يروح التنبيه)
    $pdo->prepare("
      UPDATE messages
      SET is_read=1, read_at=NOW()
      WHERE conversation_id=?
        AND receiver_id=?
        AND sender_id=?
        AND is_read=0
        AND receiver_deleted=0
    ")->execute([$conv_id, $me, $other_id]);

    // unhide from my side (اختياري لطيف)
    $pdo->prepare("UPDATE conversations SET user1_hidden=0 WHERE id=? AND user1_id=?")->execute([$conv_id,$me]);
    $pdo->prepare("UPDATE conversations SET user2_hidden=0 WHERE id=? AND user2_id=?")->execute([$conv_id,$me]);

    // fetch visible messages only (not deleted from my side)
    $st = $pdo->prepare("
      SELECT id, sender_id, receiver_id, body, sent_at, is_read
      FROM messages
      WHERE conversation_id=?
        AND (
          (sender_id=? AND sender_deleted=0)
          OR
          (receiver_id=? AND receiver_deleted=0)
        )
      ORDER BY id ASC
    ");
    $st->execute([$conv_id, $me, $me]);
    $msgs = $st->fetchAll();
    if ($msgs) $last_id = (int)$msgs[count($msgs)-1]["id"];
  }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>SecChat</title>
  <link rel="stylesheet" href="style.css">
  <script src="crypto/crypto.js"></script>
</head>
<body>

<div class="app">
  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebarTop">
      <div class="userRow">
        <div class="avatar"><?= e(mb_strtoupper(mb_substr($meName,0,1))) ?></div>
        <div class="userMeta">
          <div class="name"><?= e($meName) ?></div>
          <div class="email"><?= e($meEmail) ?></div>
        </div>
        <a class="gear" href="profile_edit.php" title="Settings">⚙</a>
      </div>
    </div>

    <nav class="nav">
      <a class="active" href="chat.php">💬 Chats</a>
      <a href="users.php">👤 Contacts</a>
      <a href="logout.php">📦 Archive/Logout</a>
    </nav>

    <div class="searchWrap">
      <input id="searchBox" placeholder="Search conversations...">
    </div>

    <div class="list" id="convList">
      <?php foreach($convs as $c): 
        $oid = (int)$c["other_id"];
        $active = ($oid === $other_id);
        $name = $c["other_name"] ?? "User";
        $last = $c["last_time"] ? date("H:i", strtotime($c["last_time"])) : "";
        $unread = (int)$c["unread_count"];
      ?>
        <a class="chatItem <?= $active ? "active":"" ?>" href="chat.php?user_id=<?= $oid ?>" data-name="<?= e(mb_strtolower($name)) ?>">
          <div class="avatar"><?= e(mb_strtoupper(mb_substr($name,0,1))) ?></div>
          <div class="meta">
            <div class="title">
              <div class="n"><?= e($name) ?></div>
              <div class="t"><?= e($last) ?></div>
            </div>
            <div class="sub">🔒 Encrypted message</div>
          </div>
          <?php if($unread > 0): ?>
            <div class="badge"><?= $unread ?></div>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="sidebarBottom">
      <a class="btn" href="users.php">New Conversation</a>
    </div>
  </aside>

  <!-- Main -->
  <main class="main">
    <div class="mainTop">
      <?php if(!$other): ?>
        <div>
          <div class="title">SecChat</div>
          <div class="sub">Select a conversation</div>
        </div>
      <?php else: ?>
        <div>
          <div class="title"><?= e($other["name"]) ?></div>
          <div class="sub">Encrypted chat</div>
        </div>
      <?php endif; ?>

      <div class="sp">
        <a href="home.php">Home</a>
        <a href="profile_edit.php">Settings</a>
      </div>
    </div>

    <?php if(!$other): ?>
      <div class="empty">
        <div class="emptyCard">
          <div class="emptyIcon">💬</div>
          <h2>Select a conversation</h2>
          <p>Choose from your existing conversations to start messaging.</p>
        </div>
      </div>
    <?php else: ?>
      <div class="chatPanel">
        <!-- Codes panel (optional) -->
        <div class="smallHint">
          ✅ فك التشفير يتم من جهازك عبر الكود. السيرفر لا يرى محتوى الرسائل.
        </div>

        <div class="composer" style="gap:10px;">
          <input id="myCode" readonly>
          <button onclick="rotateMy()">تغيير كودي</button>
          <input id="otherCode" placeholder="ضع كود <?= e($other['name']) ?> هنا">
          <button onclick="decryptAll()">فك</button>
        </div>

        <div id="chatBox" class="msgBox">
          <?php foreach($msgs as $m):
            $isMe = ((int)$m["sender_id"] === $me);
            // نخزن body كـ data-body ونخلي العرض [Encrypted] لحين فك
          ?>
            <div class="msgRow" 
                 data-id="<?= (int)$m["id"] ?>"
                 data-sender="<?= (int)$m["sender_id"] ?>"
                 data-receiver="<?= (int)$m["receiver_id"] ?>"
                 data-body='<?= e($m["body"]) ?>'
                 data-isread="<?= (int)$m["is_read"] ?>"
                 data-sentat="<?= e($m["sent_at"]) ?>">
              <div class="msgBubble <?= $isMe ? "me":"" ?>">
                <div class="msgText">🔒 [Encrypted]</div>
                <div class="msgMeta">
                  <?= $isMe ? "You" : e($other["name"]) ?> · <?= e(date("Y-m-d H:i", strtotime($m["sent_at"]))) ?>
                  <?php if($isMe): ?>
                    · <span class="seenMark"><?= ((int)$m["is_read"] ? "✓✓" : "✓") ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="composer">
          <input id="msgInput" placeholder="Type a message...">
          <button onclick="sendMsg()">Send</button>
        </div>

        <div class="smallHint" id="status"></div>
      </div>
    <?php endif; ?>
  </main>
</div>

<script>
// ===== Sidebar search filter =====
document.getElementById("searchBox").addEventListener("input", function(){
  const q = this.value.trim().toLowerCase();
  document.querySelectorAll("#convList .chatItem").forEach(a=>{
    const n = (a.getAttribute("data-name")||"");
    a.style.display = (!q || n.includes(q)) ? "" : "none";
  });
});

// ===== Chat logic (uses existing crypto.js + existing endpoints) =====
const ME_ID = <?= (int)$me ?>;
const OTHER_ID = <?= (int)$other_id ?>;
const CONV_ID = <?= (int)$conv_id ?>;
let lastId = <?= (int)$last_id ?>;

function initCodes(){
  if(!OTHER_ID) return;
  document.getElementById("myCode").value = ensureMyCode(ME_ID);
  const oc = getOtherCode(ME_ID, OTHER_ID);
  const otherInput = document.getElementById("otherCode");
  otherInput.value = oc;
  otherInput.addEventListener("input", function(){
    setOtherCode(ME_ID, OTHER_ID, this.value);
  });
}
initCodes();

function scrollBottom(){
  const box = document.getElementById("chatBox");
  if(box) box.scrollTop = box.scrollHeight;
}
scrollBottom();

function rotateMy(){
  const c = rotateMyCode(ME_ID);
  document.getElementById("myCode").value = c;
  alert("تم إنشاء كود جديد. أرسله للطرف الآخر لقراءة رسائلك الجديدة.");
}

async function sendMsg(){
  const input = document.getElementById("msgInput");
  const text = (input.value || "").trim();
  if(!text) return;

  const myCode = ensureMyCode(ME_ID);
  const payload = await encryptWithSenderCode(myCode, text);

  const fd = new FormData();
  fd.append("conversation_id", CONV_ID);
  fd.append("other_id", OTHER_ID);
  fd.append("payload", JSON.stringify(payload));

  document.getElementById("status").textContent = "Sending...";
  const res = await fetch("send_message_ajax.php", {method:"POST", body:fd});
  const data = await res.json().catch(()=>({ok:false}));

  if(data.ok){
    input.value = "";
    document.getElementById("status").textContent = "";
    // الرسالة ستظهر عبر polling
  }else{
    document.getElementById("status").textContent = "Failed to send.";
  }
}

async function decryptAll(){
  const myCode = ensureMyCode(ME_ID);
  const otherCode = (getOtherCode(ME_ID, OTHER_ID) || "").trim();

  let ok=0, fail=0;

  document.querySelectorAll("#chatBox .msgRow").forEach(async (row)=>{
    const senderId = parseInt(row.dataset.sender,10);
    const bodyStr = row.dataset.body;
    const out = row.querySelector(".msgText");

    let payload=null;
    try{ payload = JSON.parse(bodyStr); }catch{ payload=null; }

    if(!payload || payload.type!=="enc_v3"){
      out.textContent = bodyStr;
      return;
    }

    try{
      if(senderId === ME_ID){
        out.textContent = await decryptWithSenderCode(myCode, payload);
        ok++;
      }else{
        if(!otherCode){
          out.textContent = "[ضع كود المرسل لفك الرسالة]";
          fail++;
        }else{
          out.textContent = await decryptWithSenderCode(otherCode, payload);
          ok++;
        }
      }
    }catch{
      out.textContent = "[Wrong code / cannot decrypt]";
      fail++;
    }
    document.getElementById("status").textContent = `Decrypted: ${ok}, Failed: ${fail}`;
  });
}

// Polling for new messages + read status (نفس نظامك)
async function fetchNew(){
  if(!CONV_ID || !OTHER_ID) return;
  try{
    const url = `fetch_messages.php?conversation_id=${encodeURIComponent(CONV_ID)}&other_id=${encodeURIComponent(OTHER_ID)}&after_id=${encodeURIComponent(lastId)}`;
    const res = await fetch(url, {cache:"no-store"});
    const data = await res.json();
    if(!data.ok) return;

    if(data.messages && data.messages.length){
      for(const m of data.messages){
        appendMessage(m);
        lastId = parseInt(m.id,10);
      }
      scrollBottom();
    }
  }catch(e){}
}

function appendMessage(m){
  const box = document.getElementById("chatBox");
  const isMe = parseInt(m.sender_id,10) === ME_ID;

  const row = document.createElement("div");
  row.className = "msgRow";
  row.dataset.id = m.id;
  row.dataset.sender = m.sender_id;
  row.dataset.receiver = m.receiver_id;
  row.dataset.body = m.body;
  row.dataset.isread = m.is_read;
  row.dataset.sentat = m.sent_at;

  const bubble = document.createElement("div");
  bubble.className = "msgBubble " + (isMe ? "me": "");

  const txt = document.createElement("div");
  txt.className = "msgText";
  txt.textContent = "🔒 [Encrypted]";

  const meta = document.createElement("div");
  meta.className = "msgMeta";
  const who = isMe ? "You" : "<?= $other ? e($other['name']) : '' ?>";
  const when = m.sent_at ? m.sent_at : "";
  meta.innerHTML = `${who} · ${when}` + (isMe ? ` · <span class="seenMark">${m.is_read ? "✓✓":"✓"}</span>` : "");

  bubble.appendChild(txt);
  bubble.appendChild(meta);
  row.appendChild(bubble);
  box.appendChild(row);
}

async function fetchReadStatus(){
  if(!CONV_ID || !OTHER_ID) return;
  try{
    const url = `fetch_read_status.php?conversation_id=${encodeURIComponent(CONV_ID)}&other_id=${encodeURIComponent(OTHER_ID)}`;
    const res = await fetch(url, {cache:"no-store"});
    const data = await res.json();
    if(!data.ok) return;

    const map = {};
    for(const r of data.rows) map[parseInt(r.id,10)] = parseInt(r.is_read,10);

    document.querySelectorAll("#chatBox .msgRow").forEach(row=>{
      const senderId = parseInt(row.dataset.sender,10);
      if(senderId !== ME_ID) return;
      const id = parseInt(row.dataset.id,10);
      if(map[id] !== undefined){
        const seen = row.querySelector(".seenMark");
        if(seen) seen.textContent = map[id] ? "✓✓" : "✓";
      }
    });
  }catch(e){}
}

if(CONV_ID && OTHER_ID){
  setInterval(fetchNew, 2000);
  setInterval(fetchReadStatus, 2000);
}
</script>

</body>
</html>
