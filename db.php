<?php
/*********************************
 * secChat/db.php
 * Database + Session + Helpers
 * + Gmail SMTP Settings for OTP
 *********************************/

// =============================
// SESSION
// =============================
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// =============================
// DATABASE CONFIG
// =============================
define('DB_HOST', 'localhost');
define('DB_NAME', 'secchat');
define('DB_USER', 'root');   // عدّل إذا لزم
define('DB_PASS', '');       // عدّل إذا لزم
define('DB_CHARSET', 'utf8mb4');

// =============================
// PDO CONNECTION
// =============================
try {
  $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
  $pdo = new PDO($dsn, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
  ]);
} catch (PDOException $e) {
  die("DB Connection Failed: " . $e->getMessage());
}

// =====================================================
// EMAIL OTP (GMAIL SMTP) SETTINGS
// =====================================================

// في الإنتاج خليها false
define('APP_DEV', false);

// نحن نستخدم Gmail SMTP
define('USE_SMTP', true);

// Gmail SMTP info
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');

// إيميلك
define('SMTP_USER', 'salehdeek90@gmail.com');

// ✅ App Password (بدون مسافات)
define('SMTP_PASS', 'pumegdfbidvzxsco');

// From
define('MAIL_FROM', 'salehdeek90@gmail.com');
define('MAIL_FROM_NAME', 'SecChat');

// =============================
// HELPERS
// =============================

// Escape output (XSS protection)
function e(string $str): string {
  return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Require login
function require_login(): void {
  if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
  }
}

// Require verified
function require_verified(): void {
  if (!isset($_SESSION['is_verified']) || (int)$_SESSION['is_verified'] !== 1) {
    header("Location: verify.php");
    exit;
  }
}

// Current user helpers
function current_user_id(): ?int {
  return $_SESSION['user_id'] ?? null;
}

function current_user_email(): ?string {
  return $_SESSION['user_email'] ?? null;
}

function current_user_name(): ?string {
  return $_SESSION['user_name'] ?? null;
}

// =====================================================
// TRUSTED DEVICE (Device Fingerprint via Cookie Token)
// =====================================================
// بعد نجاح OTP على جهاز جديد، نخزن توكن في Cookie + نخزن hash في DB.
// عند تسجيل دخول لاحقاً، إذا الجهاز موثوق → نتجاوز OTP.

function _b64url_encode(string $bin): string {
  return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

function _device_cookie_name(): string {
  return 'secchat_device';
}

function get_device_token(): string {
  return $_COOKIE[_device_cookie_name()] ?? '';
}

function _set_device_token_cookie(string $token, int $days = 30): void {
  $expire = time() + ($days * 86400);

  // على localhost غالباً لا يوجد HTTPS
  $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

  $opts = [
    'expires'  => $expire,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
  ];
  if ($secure) $opts['secure'] = true;

  setcookie(_device_cookie_name(), $token, $opts);
}

function hash_device_token(string $token): string {
  return hash('sha256', $token);
}

function is_trusted_device(PDO $pdo, int $user_id): bool {
  $token = get_device_token();
  if ($token === '') return false;

  $h = hash_device_token($token);

  $st = $pdo->prepare("
    SELECT id
    FROM trusted_devices
    WHERE user_id = ?
      AND token_hash = ?
      AND revoked = 0
      AND expires_at > NOW()
    LIMIT 1
  ");
  $st->execute([$user_id, $h]);
  $row = $st->fetch();
  if (!$row) return false;

  // تحديث last_seen
  $pdo->prepare("UPDATE trusted_devices SET last_seen = NOW() WHERE id=?")
      ->execute([(int)$row['id']]);

  return true;
}

function trust_this_device(PDO $pdo, int $user_id, int $days = 30): void {
  $token = get_device_token();
  if ($token === '') {
    $token = _b64url_encode(random_bytes(32));
    _set_device_token_cookie($token, $days);
  } else {
    // مد عمر الكوكي
    _set_device_token_cookie($token, $days);
  }

  $h  = hash_device_token($token);
  $ua = substr(($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
  $expires = date('Y-m-d H:i:s', time() + ($days * 86400));

  // token_hash UNIQUE → upsert
  $st = $pdo->prepare("
    INSERT INTO trusted_devices (user_id, token_hash, user_agent, expires_at, revoked)
    VALUES (?, ?, ?, ?, 0)
    ON DUPLICATE KEY UPDATE
      user_id = VALUES(user_id),
      user_agent = VALUES(user_agent),
      expires_at = VALUES(expires_at),
      revoked = 0,
      last_seen = NOW()
  ");
  $st->execute([$user_id, $h, $ua, $expires]);
}
