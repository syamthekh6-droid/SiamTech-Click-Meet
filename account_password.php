<?php
// account_password.php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$me_id = (int)$_SESSION['user_id'];

// --- helpers ---
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf_make(): string {
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf_token'];
}
function csrf_check($t): bool {
  return isset($_SESSION['csrf_token']) && is_string($t) && hash_equals($_SESSION['csrf_token'], $t);
}

// ดึงข้อมูลแสดงชื่อผู้ใช้
$u = $conn->prepare("SELECT COALESCE(name, username) AS display_name FROM users WHERE id=?");
$u->bind_param("i", $me_id);
$u->execute();
$me = $u->get_result()->fetch_assoc();
$me_name = $me['display_name'] ?? 'ผู้ใช้';

// --- handle POST ---
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $csrf  = $_POST['csrf'] ?? '';
  $current = (string)($_POST['current_password'] ?? '');
  $new     = (string)($_POST['new_password'] ?? '');
  $confirm = (string)($_POST['confirm_password'] ?? '');

  if (!csrf_check($csrf)) {
    $errors[] = 'เซสชันหมดอายุหรือไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง';
  }

  // ตรวจความยาว/ความซับซ้อนพื้นฐาน (ปรับเพิ่มได้)
  if ($new === '' || strlen($new) < 8) {
    $errors[] = 'รหัสผ่านใหม่ต้องมีอย่างน้อย 8 ตัวอักษร';
  }
  if ($new !== $confirm) {
    $errors[] = 'รหัสผ่านใหม่ และ ยืนยันรหัสผ่าน ไม่ตรงกัน';
  }

  // ดึง hash เดิมมาเช็ค
  if (!$errors) {
    $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id=?");
    $stmt->bind_param("i", $me_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $hash = $row['password_hash'] ?? '';

    if (!$hash || !password_verify($current, $hash)) {
      $errors[] = 'รหัสผ่านปัจจุบันไม่ถูกต้อง';
    } elseif (password_verify($new, $hash)) {
      $errors[] = 'รหัสผ่านใหม่ต้องแตกต่างจากรหัสผ่านปัจจุบัน';
    }
  }

  // อัปเดตรหัส
  if (!$errors) {
    $newHash = password_hash($new, PASSWORD_DEFAULT);
    $upd = $conn->prepare("UPDATE users SET password_hash=? WHERE id=?");
    $upd->bind_param("si", $newHash, $me_id);
    if ($upd->execute()) {
      $success = true;
      // หมุน CSRF token ใหม่หลังอัปเดต
      $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
      $errors[] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่';
    }
  }
}

$csrf_token = csrf_make();
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>เปลี่ยนรหัสผ่าน</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
  :root{--brand:#8B0000;--ok:#0f9d58;--danger:#d93025;}
  *{box-sizing:border-box}
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f6f7f9;margin:0}
  .topbar{background:var(--brand);color:#fff;padding:12px 20px;display:flex;align-items:center;gap:12px}
  .topbar a{color:#fff;text-decoration:none;margin-left:auto}
  .wrap{max-width:720px;margin:24px auto;padding:0 16px}
  .card{background:#fff;border-radius:14px;box-shadow:0 10px 26px rgba(0,0,0,.06);padding:18px}
  h1{margin:0 0 12px 0;font-size:22px}
  .row{display:flex;flex-direction:column;gap:6px;margin:10px 0}
  label{font-weight:600}
  .input{display:flex;align-items:center;gap:8px}
  .input input{flex:1;padding:10px 12px;border:1px solid #ddd;border-radius:10px}
  .toggle{border:1px solid #cbd5e1;background:#fff;border-radius:10px;padding:8px 10px;cursor:pointer}
  .btn{border:0;border-radius:10px;padding:10px 14px;cursor:pointer}
  .btn-save{background:#0f9d58;color:#fff;font-weight:700}
  .msg-ok{background:#e8f5e9;color:#0f9d58;border:1px solid #c8e6c9;padding:10px 12px;border-radius:10px;margin-bottom:12px}
  .msg-err{background:#fdecea;color:#d93025;border:1px solid #f5c2c7;padding:10px 12px;border-radius:10px;margin-bottom:12px}
  .help{color:#555;font-size:13px}
</style>
</head>
<body>
<div class="topbar">
  <strong>บัญชีของฉัน</strong>
  <span>สวัสดี, <?=esc($me_name)?></span>
  <a href="home.php">กลับหน้าหลัก</a>
  <a href="login.php">ออกจากระบบ</a>
</div>

<div class="wrap">
  <div class="card">
    <h1>เปลี่ยนรหัสผ่าน</h1>

    <?php if ($success): ?>
      <div class="msg-ok">✅ เปลี่ยนรหัสผ่านเรียบร้อยแล้ว</div>
    <?php endif; ?>

    <?php if ($errors): ?>
      <div class="msg-err">
        <strong>ไม่สามารถบันทึกได้:</strong>
        <ul style="margin:6px 0 0 18px">
          <?php foreach($errors as $e): ?><li><?=esc($e)?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <input type="hidden" name="csrf" value="<?=$csrf_token?>">

      <div class="row">
        <label for="current_password">รหัสผ่านปัจจุบัน</label>
        <div class="input">
          <input id="current_password" name="current_password" type="password" required>
          <button class="toggle" data-target="current_password" type="button">ดู</button>
        </div>
      </div>

      <div class="row">
        <label for="new_password">รหัสผ่านใหม่</label>
        <div class="input">
          <input id="new_password" name="new_password" type="password" minlength="8" required>
          <button class="toggle" data-target="new_password" type="button">ดู</button>
        </div>
        <div class="help">ควรมีอย่างน้อย 8 ตัวอักษร แนะนำให้ผสมตัวพิมพ์เล็ก/ใหญ่ ตัวเลข และสัญลักษณ์</div>
      </div>

      <div class="row">
        <label for="confirm_password">ยืนยันรหัสผ่านใหม่</label>
        <div class="input">
          <input id="confirm_password" name="confirm_password" type="password" minlength="8" required>
          <button class="toggle" data-target="confirm_password" type="button">ดู</button>
        </div>
      </div>

      <div style="margin-top:14px">
        <button class="btn btn-save" type="submit">บันทึกการเปลี่ยนแปลง</button>
      </div>
    </form>

    <hr style="margin:18px 0;border:none;border-top:1px solid #eee">
    <p class="help">
      🔒 หมายเหตุ: ด้วยเหตุผลด้านความปลอดภัย ระบบจะไม่สามารถ “ดูรหัสผ่านเดิม” ที่บันทึกไว้ได้
      (รหัสถูกเก็บแบบแฮช) ปุ่ม “ดู” ในหน้านี้มีไว้เพื่อแสดง/ซ่อนเฉพาะข้อความที่คุณกำลังพิมพ์เท่านั้น
    </p>
  </div>
</div>

<script>
document.querySelectorAll('.toggle').forEach(btn=>{
  btn.addEventListener('click', ()=>{
    const id = btn.getAttribute('data-target');
    const input = document.getElementById(id);
    if (!input) return;
    const isPwd = input.type === 'password';
    input.type = isPwd ? 'text' : 'password';
    btn.textContent = isPwd ? 'ซ่อน' : 'ดู';
  });
});
</script>
</body>
</html>