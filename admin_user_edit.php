<?php
// admin_user_edit.php
session_start();
require_once 'connect.php';

// ---- check admin ----
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$me_id = (int)$_SESSION['user_id'];
$meq = $conn->prepare("SELECT is_admin FROM users WHERE id=?");
$meq->bind_param("i", $me_id);
$meq->execute();
$me = $meq->get_result()->fetch_assoc();
if (!$me || (int)$me['is_admin'] !== 1) { http_response_code(403); echo "Forbidden"; exit; }

function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf_make(): string {
  if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf_token'];
}
function csrf_check($t): bool {
  return isset($_SESSION['csrf_token']) && is_string($t) && hash_equals($_SESSION['csrf_token'], $t);
}

/** เช็กว่าตารางมีคอลัมน์นั้นๆ ไหม (กัน error schema ต่างกัน) */
function has_column($conn, string $table, string $column): bool {
  $sql = "SELECT 1 FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1";
  $st = $conn->prepare($sql);
  $st->bind_param("ss", $table, $column);
  $st->execute();
  return (bool)$st->get_result()->fetch_row();
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if (!$id) { http_response_code(400); echo "Bad Request"; exit; }

// โหลดข้อมูลผู้ใช้
$uq = $conn->prepare("SELECT id, username, COALESCE(name, username) AS display_name, name FROM users WHERE id=?");
$uq->bind_param("i", $id);
$uq->execute();
$user = $uq->get_result()->fetch_assoc();
if (!$user) { http_response_code(404); echo "User not found"; exit; }

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) $errors[] = 'เซสชันหมดอายุ กรุณาลองใหม่';
  $new_username = trim((string)($_POST['username'] ?? ''));
  $new_name     = trim((string)($_POST['name'] ?? ''));
  $new_pw       = (string)($_POST['new_password'] ?? '');
  $new_pw_cfm   = (string)($_POST['confirm_password'] ?? '');
  $force_change = !empty($_POST['must_change_password']) ? 1 : 0;

  if ($new_username === '') $errors[] = 'กรุณากรอกชื่อผู้ใช้';
  if ($new_username !== '') {
    // ตรวจชื่อซ้ำ
    $dq = $conn->prepare("SELECT 1 FROM users WHERE username=? AND id<>?");
    $dq->bind_param("si", $new_username, $id);
    $dq->execute();
    if ($dq->get_result()->fetch_row()) {
      $errors[] = 'ชื่อผู้ใช้ซ้ำกับบัญชีอื่น';
    }
  }
  if ($new_pw !== '') {
    if (strlen($new_pw) < 8) $errors[] = 'รหัสผ่านใหม่ต้องมีอย่างน้อย 8 ตัวอักษร';
    if ($new_pw !== $new_pw_cfm) $errors[] = 'รหัสผ่านใหม่และยืนยันไม่ตรงกัน';
  }

  if (!$errors) {
    // อัปเดต username / name
    $up1 = $conn->prepare("UPDATE users SET username=?, name=? WHERE id=?");
    // ถ้าคอลัมน์ name ไม่รับ NULL ให้เปลี่ยนเป็น '' ได้ตาม schema ของคุณ
    $nm = ($new_name !== '' ? $new_name : null);
    $up1->bind_param("ssi", $new_username, $nm, $id);
    $ok1 = $up1->execute();

    // ตรวจ schema แบบไดนามิก
    $has_pw_hash = has_column($conn, 'users', 'password_hash');
    $has_pw_plain= has_column($conn, 'users', 'password'); // fallback ถ้ามี schema เก่า
    $has_mcp     = has_column($conn, 'users', 'must_change_password');

    // อัปเดตรหัสผ่าน (ถ้ากรอก)
    $ok2 = true;
    if ($new_pw !== '') {
      if (!$has_pw_hash && !$has_pw_plain) {
        $errors[] = 'ไม่พบคอลัมน์สำหรับเก็บรหัสผ่าน (password_hash หรือ password)';
        $ok2 = false;
      } else {
        $hash = password_hash($new_pw, PASSWORD_DEFAULT);

        if ($has_pw_hash) {
          if ($has_mcp) {
            $up2 = $conn->prepare("UPDATE users SET password_hash=?, must_change_password=? WHERE id=?");
            $up2->bind_param("sii", $hash, $force_change, $id);
          } else {
            $up2 = $conn->prepare("UPDATE users SET password_hash=? WHERE id=?");
            $up2->bind_param("si", $hash, $id);
          }
        } else { // ใช้คอลัมน์ password (schema เก่า) — เก็บเป็น hash เช่นกัน
          if ($has_mcp) {
            $up2 = $conn->prepare("UPDATE users SET password=?, must_change_password=? WHERE id=?");
            $up2->bind_param("sii", $hash, $force_change, $id);
          } else {
            $up2 = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $up2->bind_param("si", $hash, $id);
          }
        }
        $ok2 = $up2->execute();
      }
    } else {
      // ไม่เปลี่ยนรหัส: อัปเดต must_change_password เฉพาะเมื่อมีคอลัมน์นี้
      if ($has_mcp) {
        $up3 = $conn->prepare("UPDATE users SET must_change_password=? WHERE id=?");
        $up3->bind_param("ii", $force_change, $id);
        $ok2 = $up3->execute();
      }
    }

    $success = ($ok1 && $ok2 && !$errors);
    if ($success) {
      // reload ข้อมูลใหม่
      $uq = $conn->prepare("SELECT id, username, COALESCE(name, username) AS display_name, name FROM users WHERE id=?");
      $uq->bind_param("i", $id);
      $uq->execute();
      $user = $uq->get_result()->fetch_assoc();
      // หมุน CSRF ใหม่
      $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
      if (!$errors) $errors[] = 'บันทึกไม่สำเร็จ กรุณาลองใหม่';
    }
  }
}

$csrf = csrf_make();

// สำหรับการแสดงผลฟอร์ม: เช็กว่ามี must_change_password ไหม เพื่อตัดสินใจแสดง checkbox
$show_mcp = has_column($conn, 'users', 'must_change_password');
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>แก้ไขผู้ใช้ </title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
  :root{--brand:#8B0000;--ok:#0f9d58;--danger:#d93025;}
  *{box-sizing:border-box}
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f6f7f9;margin:0}
  .admin-menu{display:flex;gap:12px;align-items:center;padding:10px 14px;background:#222;color:#fff;margin-bottom:14px;border-radius:10px}
  .admin-menu a{color:#fff;text-decoration:none;padding:6px 10px;border-radius:8px}
  .admin-menu a:hover{background:rgba(255,255,255,.12)}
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
  .btn-back{background:#eee}
  .msg-ok{background:#e8f5e9;color:#0f9d58;border:1px solid #c8e6c9;padding:10px 12px;border-radius:10px;margin-bottom:12px}
  .msg-err{background:#fdecea;color:#d93025;border:1px solid #f5c2c7;padding:10px 12px;border-radius:10px;margin-bottom:12px}
  .help{color:#555;font-size:13px}
</style>
</head>
<body>
<div class="admin-menu">
  <strong>Admin</strong>
  <a href="admin.php">การจอง</a>
  <a href="admin_calendar.php">ปฎิทิน</a>
  <a href="admin_holidays.php">วันหยุด</a>
  <a href="admin_users.php">ผู้ใช้</a>
  <span style="margin-left:auto"></span>
  <a href="login.php">ออกจากระบบ</a>
</div>

<div class="wrap">
  <div class="card">
    <h1>แก้ไขผู้ใช้ </h1>

    <?php if ($success): ?>
      <div class="msg-ok">✅ บันทึกสำเร็จ</div>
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
      <input type="hidden" name="csrf" value="<?=$csrf?>">
      <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">

      

      <div class="row">
        <label for="username">รหัสอาจารย์ </label>
        <input id="username" name="username" type="text" required value="<?=esc($user['username'])?>">
      </div>

      

      <hr style="margin:16px 0;border:none;border-top:1px solid #eee">

      <div class="row">
        <label for="new_password">รหัสผ่านใหม่ (ถ้าต้องการเปลี่ยน)</label>
        <div class="input">
          <input id="new_password" name="new_password" type="password" minlength="8" placeholder="เว้นว่างหากไม่เปลี่ยน">
          <button class="toggle" data-target="new_password" type="button">ดู</button>
          
        </div>
        <div class="help">อย่างน้อย 8 ตัวอักษร แนะนำให้ผสมตัวพิมพ์เล็ก/ใหญ่ ตัวเลข และสัญลักษณ์</div>
      </div>

      <div class="row">
        <label for="confirm_password">ยืนยันรหัสผ่านใหม่</label>
        <div class="input">
          <input id="confirm_password" name="confirm_password" type="password" minlength="8" placeholder="เว้นว่างหากไม่เปลี่ยน">
          <button class="toggle" data-target="confirm_password" type="button">ดู</button>
        </div>
      </div>

      
   

      <div style="margin-top:14px;display:flex;gap:10px">
        <button class="btn btn-save" type="submit">บันทึก</button>
        <a class="btn btn-back" href="admin_users.php">กลับ</a>
      </div>
    </form>

    <p class="help" style="margin-top:14px">
      🔒 หมายเหตุ: ระบบไม่สามารถ “ดูรหัสผ่านเดิม” ได้ (เก็บแบบแฮช) — หน้านี้ใช้สำหรับตั้งรหัสใหม่เท่านั้น
    </p>
  </div>
</div>

<script>
document.querySelectorAll('.toggle[data-target]').forEach(btn=>{
  btn.addEventListener('click', ()=>{
    const id = btn.getAttribute('data-target');
    const input = document.getElementById(id);
    if (!input) return;
    const isPwd = input.type === 'password';
    input.type = isPwd ? 'text' : 'password';
    btn.textContent = isPwd ? 'ซ่อน' : 'ดู';
  });
});

// สุ่มรหัสแบบง่าย (ฝั่ง client)
document.getElementById('genPw').addEventListener('click', ()=>{
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789@#$%';
  let pw = '';
  for (let i=0;i<12;i++) pw += chars[Math.floor(Math.random()*chars.length)];
  const p1 = document.getElementById('new_password');
  const p2 = document.getElementById('confirm_password');
  p1.value = pw; p2.value = pw;
});
</script>
</body>
</html>