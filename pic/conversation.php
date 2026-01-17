<?php
require_once "db.php";
require_login();
require_verified();

$me = (int)$_SESSION["user_id"];
$other_id = (int)($_GET["user_id"] ?? 0);

if ($other_id <= 0 || $other_id === $me) {
  header("Location: users.php");
  exit;
}

$st = $pdo->prepare("SELECT id,name FROM users WHERE id=? LIMIT 1");
$st->execute([$other_id]);
$other = $st->fetch();
if (!$other) {
  header("Location: users.php");
  exit;
}

// conversation (user1_id < user2_id)
$a = min($me, $other_id);
$b = max($me, $other_id);

// get/create conversation
$st = $pdo->prepare("SELECT id FROM conversations WHERE user1_id=? AND user2_id=? LIMIT 1");
$st->execute([$a, $b]);
$row = $st->fetch();

if (!$row) {
  $pdo->prepare("INSERT INTO conversations(user1_id,user2_id) VALUES(?,?)")->execute([$a,$b]);
  $conv_id = (int)$pdo->lastInsertId();
} else {
  $conv_id = (int)$row["id"];
}

// ✅ أهم سطر: بمجرد فتح المحادثة اعتبر الرسائل "مقروءة"
$pdo->prepare("
  UPDATE messages
  SET is_read=1, read_at=NOW()
  WHERE conversation_id=?
    AND receiver_id=?
    AND sender_id=?
    AND is_read=0
    AND receiver_deleted=0
")->execute([$conv_id, $me, $other_id]);

// fetch visible messages (not deleted from my side)
$st = $pdo->prepare("
  SELECT id,sender_id,receiver_id,body,sent_at,is_read,read_at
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

$last_id = 0;
if ($msgs) $last_id = (int)$msgs[count($msgs)-1]["id"];
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>محادثة</title>
  <link rel="stylesheet" href="style.css">
  <script src="crypto/crypto.js"></script>
</head>
<body>

<div class="box" style="width:920px;max-width:100%;">
  <h2>محادثة مع <?= e($other["name"]) ?></h2>

  <div style="display:flex; gap:8px; margin:10px 0;">
    <a class="btn" href="home.php">الرئيسية</a>
    <a class="btn" href="users.php">رجوع</a>
  </div>

  <div style="padding:10px;border:1px solid #243044;border-radius:12px;margin-bottom:10px;">
    <h3 style="margin:0 0 8px;">كودي الخاص (أنا)</h3>
    <input id="myCode" readonly style="width:100%;">
    <button onclick="newMyCode()" style="margin-top:8px;">إنشاء كود جديد</button>

    <h3 style="margin:14px 0 8px;">كود <?= e($other["name"]) ?></h3>
    <input id="otherCode" placeholder="الصق كوده هنا..." style="width:100%;">

    <button onclick="decryptAll()" style="margin-top:10px;">فك الرسائل</button>
    <div id="decStatus" style="margin-top:8px;color:#94a3b8;font-size:13px;"></div>
  </div>

  <div id="chatBox" style="background:#0b1220;border:1px solid #243044;border-radius:12px;padding:12px;height:360px;overflow:auto;">
    <?php foreach($msgs as $m): ?>
      <div class="msg"
           data-id="<?= (int)$m["id"] ?>"
           data-sender="<?= (int)$m["sender_id"] ?>"
           data-receiver="<?= (int)$m["receiver_id"] ?>"
           data-body='<?= e($m["body"]) ?>'
           data-isread="<?= (int)$m["is_read"] ?>"
           data-sentat="<?= e($m["sent_at"]) ?>"
           style="margin:8px 0; padding:10px; border:1px solid #243044; border-radius:12px;">
        <div class="meta" style="font-size:12px;color:#94a3b8;"></div>
        <div class="msgText" style="margin-top:6px;white-space:pre-wrap;">[Encrypted]</div>
      </div>
    <?php endforeach; ?>
  </div>

  <div style="display:flex; gap:8px; margin-top:10px;">
    <input id="msgInput" placeholder="اكتب رسالة..." style="flex:1;">
    <button onclick="sendMsg()" style="width:140px;">إرسال</button>
  </div>
  <div id="sendStatus" style="margin-top:8px;color:#94a3b8;font-size:13px;"></div>
</div>

<script>
const ME_ID = <?= (int)$me ?>;
const OTHER_ID = <?= (int)$other_id ?>;
const CONV_ID = <?= (int)$conv_id ?>;
let lastId = <?= (int)$last_id ?>;

(function init(){
  document.getElementById("myCode").value = ensureMyCode(ME_ID);

  const oc = getOtherCode(ME_ID, OTHER_ID);
  document.getElementById("otherCode").value = oc;
  document.getElementById("otherCode").addEventListener("input", function(){
    setOtherCode(ME_ID, OTHER_ID, this.value);
  });

  for (const el of document.querySelectorAll(".msg")) {
    setMeta(el);
    el.querySelector(".msgText").textContent = "[Encrypted]";
  }

  // polling للرسائل الجديدة + تحديث علامات القراءة
  setInterval(fetchNew, 2000);
  setInterval(fetchReadStatus, 2000);

  const box = document.getElementById("chatBox");
  box.scrollTop = box.scrollHeight;
})();

function setMeta(el){
  const senderId = parseInt(el.dataset.sender,10);
  const sentAt = el.dataset.sentat;
  const isRead = parseInt(el.dataset.isread,10);
  const meta = el.querySelector(".meta");

  if(senderId === ME_ID){
    meta.textContent = `أنا - ${sentAt} ` + (isRead ? "✓✓" : "✓");
  }else{
    meta.textContent = `<?= e($other["name"]) ?> - ${sentAt}`;
  }
}

function newMyCode(){
  const c = rotateMyCode(ME_ID);
  document.getElementById("myCode").value = c;
  alert("تم إنشاء كود جديد. أرسله للطرف الآخر لقراءة رسائلك الجديدة.");
}

async function sendMsg(){
  const text = document.getElementById("msgInput").value.trim();
  if(!text) return;

  const myCode = ensureMyCode(ME_ID);
  const payload = await encryptWithSenderCode(myCode, text);

  document.getElementById("sendStatus").textContent = "جارٍ الإرسال...";

  const fd = new FormData();
  fd.append("conversation_id", CONV_ID);
  fd.append("other_id", OTHER_ID);
  fd.append("payload", JSON.stringify(payload));

  const res = await fetch("send_message_ajax.php", {method:"POST", body:fd});
  const data = await res.json();

  if(data.ok){
    document.getElementById("msgInput").value = "";
    document.getElementById("sendStatus").textContent = "";
  }else{
    document.getElementById("sendStatus").textContent = "فشل الإرسال.";
  }
}

async function decryptAll(){
  const myCode = ensureMyCode(ME_ID);
  const otherCode = getOtherCode(ME_ID, OTHER_ID).trim();

  let ok=0, fail=0;

  for(const el of document.querySelectorAll(".msg")){
    const senderId = parseInt(el.dataset.sender,10);
    const payloadStr = el.dataset.body;
    const out = el.querySelector(".msgText");

    let payload=null;
    try{ payload = JSON.parse(payloadStr); }catch{ payload=null; }

    if(!payload || payload.type!=="enc_v3"){
      out.textContent = payloadStr;
      continue;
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
  }

  document.getElementById("decStatus").textContent = `تم فك ${ok} رسالة، وفشل ${fail}.`;
}

function appendMessage(m){
  const el = document.createElement("div");
  el.className = "msg";
  el.dataset.id = m.id;
  el.dataset.sender = m.sender_id;
  el.dataset.receiver = m.receiver_id;
  el.dataset.body = m.body;
  el.dataset.isread = m.is_read;
  el.dataset.sentat = m.sent_at;

  el.style.margin = "8px 0";
  el.style.padding = "10px";
  el.style.border = "1px solid #243044";
  el.style.borderRadius = "12px";

  const meta = document.createElement("div");
  meta.className = "meta";
  meta.style.fontSize = "12px";
  meta.style.color = "#94a3b8";

  const txt = document.createElement("div");
  txt.className = "msgText";
  txt.style.marginTop = "6px";
  txt.style.whiteSpace = "pre-wrap";
  txt.textContent = "[Encrypted]";

  el.appendChild(meta);
  el.appendChild(txt);

  document.getElementById("chatBox").appendChild(el);
  setMeta(el);
}

async function fetchNew(){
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
      const box = document.getElementById("chatBox");
      box.scrollTop = box.scrollHeight;
    }
  }catch(e){}
}

async function fetchReadStatus(){
  try{
    const url = `fetch_read_status.php?conversation_id=${encodeURIComponent(CONV_ID)}&other_id=${encodeURIComponent(OTHER_ID)}`;
    const res = await fetch(url, {cache:"no-store"});
    const data = await res.json();
    if(!data.ok) return;

    const map = {};
    for(const r of data.rows) map[parseInt(r.id,10)] = parseInt(r.is_read,10);

    for(const el of document.querySelectorAll(".msg")){
      const mid = parseInt(el.dataset.id,10);
      const senderId = parseInt(el.dataset.sender,10);
      if(senderId !== ME_ID) continue;

      if(map[mid] !== undefined){
        el.dataset.isread = map[mid];
        setMeta(el);
      }
    }
  }catch(e){}
}
</script>

</body>
</html>
