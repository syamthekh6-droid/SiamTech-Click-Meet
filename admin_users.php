<?php
// admin_users.php
session_start();
require_once 'connect.php';

// ---- check admin ----
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$me_id = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT is_admin, COALESCE(name, username) AS display_name FROM users WHERE id=?");
$stmt->bind_param("i", $me_id);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();
if (!$me || (int)$me['is_admin'] !== 1) { http_response_code(403); echo "Forbidden"; exit; }
$me_name = $me['display_name'] ?? 'Admin';

function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// --- load users ---
$users = $conn->query("SELECT id, username, COALESCE(name, username) AS display_name, is_admin FROM users ORDER BY id DESC");
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>ผู้ใช้ (สำหรับผู้ดูแลระบบ)</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
  :root{--brand:#8B0000;}
  *{box-sizing:border-box}
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f6f7f9;margin:0}
  .admin-menu{display:flex;gap:12px;align-items:center;padding:10px 14px;background:#222;color:#fff;margin-bottom:14px;border-radius:10px}
  .admin-menu a{color:#fff;text-decoration:none;padding:6px 10px;border-radius:8px}
  .admin-menu a:hover{background:rgba(255,255,255,.12)}
  .wrap{max-width:1100px;margin:24px auto;padding:0 16px}
  .card{background:#fff;border-radius:14px;box-shadow:0 10px 26px rgba(0,0,0,.06);padding:18px}
  h1{margin:0 0 12px 0;font-size:22px}
  table{width:100%;border-collapse:separate;border-spacing:0;border-radius:12px;overflow:hidden;table-layout:fixed}
  thead th{background:#f4f6f8;text-align:left;font-weight:600;color:#333;padding:10px;border-bottom:1px solid #eee}
  tbody td{padding:12px;border-bottom:1px solid #f0f0f0;vertical-align:middle;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .muted{color:#666;font-size:13px}
  .actions{display:flex;gap:8px;flex-wrap:wrap}
  .btn{border:0;border-radius:10px;padding:8px 12px;cursor:pointer;font-size:13px;background:#e3f2fd;color:#0b63b3;text-decoration:none;display:inline-block}
</style>
</head>
<body>
<div class="admin-menu">
  <strong>Admin</strong>
  <a href="admin.php">การจอง</a>
  <a href="admin_calendar.php">ปฎิทิน</a>
  <a href="admin_holidays.php">วันหยุด</a>
  <a href="admin_users.php" style="background:#444">ผู้ใช้</a>
  <span style="margin-left:auto"></span>
  <a href="login.php">ออกจากระบบ</a>
</div>

<div class="wrap">
  <div class="card">
    <h1>ผู้ใช้ทั้งหมด</h1>
    <div style="overflow:auto">
      <table>
        <colgroup>
          <col style="width:90px"><col><col style="width:160px"><col style="width:160px">
        </colgroup>
        <thead>
          <tr>
            <th>ลำดับ</th>
            <th>รหัสอาจารย์</th>
            <th>สิทธิ์</th>
            <th>จัดการ</th>
          </tr>
        </thead>
        <tbody>
          <?php $i = 1; while($u = $users->fetch_assoc()): ?>
          <tr>
            <td class="muted" title="ID: <?= (int)$u['id'] ?>">  <?= $i++ ?></td>
            <td title="<?=esc($u['username'])?> (<?=esc($u['display_name'])?>)">
              <div><strong><?=esc($u['display_name'])?></strong></div>
              <div class="muted"><?=esc($u['username'])?></div>
            </td>
            <td><?= ((int)$u['is_admin']===1?'แอดมิน':'ผู้ใช้') ?></td>
            <td>
              <div class="actions">
                <a class="btn" href="admin_user_edit.php?id=<?= (int)$u['id'] ?>">แก้ไขชื่อผู้ใช้/รหัสผ่าน</a>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <p class="muted" style="margin-top:10px">
      🔒 หมายเหตุ: เพื่อความปลอดภัย ระบบไม่แสดง “รหัสผ่านเดิม” (ถูกเก็บแบบแฮช) แต่สามารถตั้งรหัสใหม่ให้ผู้ใช้ได้
    </p>
  </div>
</div>
</body>
</html>