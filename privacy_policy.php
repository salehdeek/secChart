<?php
// privacy_policy.php
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Privacy Policy - SecChat</title>
  <link rel="stylesheet" href="ui.css">
  <style>
    .pp h2{margin:0 0 10px}
    .pp h3{margin:18px 0 8px}
    .pp p, .pp li{color:var(--muted); line-height:1.9}
    .pp ul{margin:8px 0 0; padding-left:18px}
    .tag{
      display:inline-block;
      padding:4px 10px;
      border-radius:999px;
      font-size:12px;
      background:rgba(37,99,235,.10);
      border:1px solid rgba(37,99,235,.22);
      color:var(--primary);
      margin-top:10px;
    }
    .note{font-size:12px;color:var(--muted)}
  </style>
</head>
<body>
<div class="container">
  <div class="card pp">
    <div class="brand">
      <div class="brandLogo">🔒</div>
      <div class="brandName">SecChat</div>
    </div>

    <h2>Privacy Policy</h2>
    <div class="note">Last updated: 2026-01-15</div>
    <div class="tag">Transparent • Secure • User-Focused</div>

    <h3>1) Identification, Scope, and Contact</h3>
    <p>
      This Privacy Policy applies to <b>SecChat</b> (a secure messaging web application) and explains how we collect,
      use, store, and protect your information when you use our services (registration, login, OTP verification,
      messaging, and password recovery).
    </p>
    <p>
      Privacy contact: <b>privacy@secchat.local</b> (replace with your real email).
    </p>

    <h3>2) Types of Information We Collect</h3>
    <ul>
      <li><b>Account data:</b> name, email, and (optional) phone number.</li>
      <li><b>Security & verification data:</b> one-time passwords (OTP) used for two-factor authentication and account verification status.</li>
      <li><b>Trusted device token:</b> a cookie token to remember a device and reduce OTP prompts on future logins.</li>
      <li><b>Message content:</b> messages are stored in the database as an <b>encrypted payload</b>.</li>
      <li><b>Technical data:</b> limited technical identifiers such as browser user-agent for security and troubleshooting.</li>
    </ul>

    <h3>Cookies</h3>
    <p>We use cookies for:</p>
    <ul>
      <li>Keeping you signed in (session cookie).</li>
      <li>Remembering a trusted device to reduce OTP prompts.</li>
    </ul>

    <h3>3) How We Use Your Information</h3>
    <ul>
      <li>To create and manage your account.</li>
      <li>To authenticate you, including OTP-based 2FA and password reset.</li>
      <li>To improve stability, performance, and user experience.</li>
      <li>To protect the service from abuse, fraud, and unauthorized access.</li>
    </ul>

    <h3>4) When We Might Share Information</h3>
    <p>We do not sell personal data. We may share limited data only when necessary:</p>
    <ul>
      <li><b>Email delivery provider (SMTP):</b> to send OTP emails.</li>
      <li><b>Legal obligations:</b> if required by law or valid legal requests (production deployments).</li>
      <li><b>Security & abuse prevention:</b> to investigate misuse or protect users and the service.</li>
    </ul>

    <h3>5) Opt-in / Opt-out Choices</h3>
    <ul>
      <li>Phone number is optional; you may choose not to provide it.</li>
      <li>You may remove your device’s “trusted” status from your account settings.</li>
      <li>You may delete your account (with OTP confirmation) from account settings.</li>
    </ul>

    <h3>6) Data Retention</h3>
    <ul>
      <li>We keep your account data while your account exists.</li>
      <li>OTP codes expire after a short period (e.g., 5 minutes) and are marked used after verification.</li>
      <li>Trusted device tokens expire (e.g., 30 days) or can be revoked at any time.</li>
      <li>If you delete your account, we delete associated records (messages, conversations, OTP, trusted devices) from the database.</li>
    </ul>

    <h3>7) Seal Programs</h3>
    <p>
      SecChat may not currently display third-party privacy seals (e.g., TrustArc, BBB Online, ePrivacy Seal).
      In a production deployment, the service may pursue compliance certifications and audits where appropriate.
    </p>

    <h3>8) Security Assurances</h3>
    <ul>
      <li><b>Encryption:</b> messages are encrypted on the client side before sending and stored as encrypted payloads.</li>
      <li><b>Password protection:</b> passwords are stored using secure hashing (not in plain text).</li>
      <li><b>Access control:</b> protected pages require authenticated sessions.</li>
      <li><b>Two-factor authentication:</b> OTP is used on new-device login and sensitive operations (e.g., account changes, account deletion).</li>
    </ul>

    <h3>9) Children’s Privacy</h3>
    <p>
      SecChat is not intended for children under 13. We do not knowingly collect personal information from children.
      If you believe a child has provided us data, please contact us to remove it.
    </p>

    <div class="footerLinks">
      <a class="link" href="login.php">Back to Login</a>
      <span class="dividerDot">•</span>
      <a class="link" href="terms.php">Terms of Service</a>
    </div>
  </div>
</div>
</body>
</html>
