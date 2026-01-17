// crypto/crypto.js

function bufToB64(buf){ return btoa(String.fromCharCode(...new Uint8Array(buf))); }
function b64ToBuf(b64){ return Uint8Array.from(atob(b64), c => c.charCodeAt(0)); }

async function deriveKey(pass, saltB64){
  const salt = b64ToBuf(saltB64);
  const base = await crypto.subtle.importKey(
    "raw",
    new TextEncoder().encode(pass),
    "PBKDF2",
    false,
    ["deriveKey"]
  );
  return crypto.subtle.deriveKey(
    { name:"PBKDF2", salt, iterations:120000, hash:"SHA-256" },
    base,
    { name:"AES-GCM", length:256 },
    false,
    ["encrypt","decrypt"]
  );
}

// ===== Storage keys (per user, single active code only) =====
function myCodeKey(meId){ return "my_code_active_" + meId; }
function otherCodeKey(meId, otherId){ return "other_code_active_" + meId + "_" + otherId; }

function generateRandomCode(){
  const chars = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789";
  let out = "";
  const rnd = crypto.getRandomValues(new Uint8Array(24));
  for (let i=0;i<24;i++) out += chars[rnd[i] % chars.length];
  return out;
}

// my code
function getMyCode(meId){ return localStorage.getItem(myCodeKey(meId)) || ""; }
function setMyCode(meId, code){ localStorage.setItem(myCodeKey(meId), code.trim()); }

// other code (one only)
function getOtherCode(meId, otherId){ return localStorage.getItem(otherCodeKey(meId, otherId)) || ""; }
function setOtherCode(meId, otherId, code){ localStorage.setItem(otherCodeKey(meId, otherId), code.trim()); }

// ensure my code exists
function ensureMyCode(meId){
  let c = getMyCode(meId);
  if(!c){
    c = generateRandomCode();
    setMyCode(meId, c);
  }
  return c;
}

// rotate: REPLACE old code completely
function rotateMyCode(meId){
  const c = generateRandomCode();
  setMyCode(meId, c);     // ✅ يستبدل القديم مباشرة
  return c;
}

// encrypt/decrypt
async function encryptWithSenderCode(senderCode, plainText){
  const salt = crypto.getRandomValues(new Uint8Array(16));
  const saltB64 = bufToB64(salt);
  const key = await deriveKey(senderCode, saltB64);

  const iv = crypto.getRandomValues(new Uint8Array(12));
  const cipher = await crypto.subtle.encrypt(
    { name:"AES-GCM", iv },
    key,
    new TextEncoder().encode(plainText)
  );

  return { type:"enc_v3", salt:saltB64, iv:bufToB64(iv), ciphertext:bufToB64(cipher) };
}

async function decryptWithSenderCode(senderCode, payload){
  const key = await deriveKey(senderCode, payload.salt);
  const plainBuf = await crypto.subtle.decrypt(
    { name:"AES-GCM", iv: b64ToBuf(payload.iv) },
    key,
    b64ToBuf(payload.ciphertext)
  );
  return new TextDecoder().decode(plainBuf);
}

// wipe all codes for this user
function wipeLocalForUser(meId){
  try{
    localStorage.removeItem(myCodeKey(meId));
    const prefix = "other_code_active_" + meId + "_";
    for (let i = localStorage.length - 1; i >= 0; i--) {
      const k = localStorage.key(i);
      if (k && k.startsWith(prefix)) localStorage.removeItem(k);
    }
  }catch(e){}
}
