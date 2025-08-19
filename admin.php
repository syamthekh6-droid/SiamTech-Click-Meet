<?php
// admin.php
session_start();
require_once 'connect.php';

// --- check login & admin ---
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$me_id = (int)$_SESSION['user_id'];

$u = $conn->prepare("SELECT is_admin, COALESCE(name, username) AS display_name FROM users WHERE id=?");
$u->bind_param("i",$me_id);
$u->execute();
$me = $u->get_result()->fetch_assoc();
if (!$me || (int)$me['is_admin'] !== 1) { http_response_code(403); echo "Forbidden"; exit; }
$me_name = $me['display_name'] ?? '';

// --- helpers ---
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
/** แปลงพาธเว็บ -> พาธไฟล์จริง (ไว้เช็คว่ามีไฟล์ PDF จริงไหม) */
function web_to_fs_path(?string $webPath): ?string {
  if (!$webPath) return null;
  if (preg_match('~^https?://~i', $webPath)) return null; // เป็นลิงก์นอกไซต์ ข้าม
  $webPath = trim($webPath);
  if ($webPath === '') return null;
  if ($webPath[0] !== '/') $webPath = '/'.$webPath; // ให้เป็น absolute web path
  $root = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/');
  return $root ? $root.$webPath : null;
}
function status_badge_th($s){
  $map = [
    'pending'  => ['รอตรวจสอบ', '#f9ab00', '#fff8e1'],
    'approved' => ['อนุมัติ',     '#0f9d58', '#e8f5e9'],
    'rejected' => ['ปฏิเสธ',      '#d93025', '#fdecea'],
  ];
  $row = $map[$s] ?? [$s,'#666','#eee'];
  return '<span style="padding:4px 10px;border-radius:999px;background:'.$row[2].';color:'.$row[1].';font-size:13px">'.$row[0].'</span>';
}

// --- filters ---
$status  = $_GET['status'] ?? '';
$month   = $_GET['month']  ?? '';
$year    = $_GET['year']   ?? '';
$q       = trim($_GET['q'] ?? '');

$params = [];
$types  = '';
$where  = [];

// map สถานะจากอินพุต (ภาษาไทย) -> คีย์ใน DB
$mapToDb = ['รอตรวจสอบ'=>'pending','อนุมัติ'=>'approved','ปฏิเสธ'=>'rejected'];
if ($status !== '' && isset($mapToDb[$status])) {
  $where[] = "b.status=?";
  $types  .= 's';
  $params[] = $mapToDb[$status];
}

// เดือน/ปี
if ($month !== '') { $where[] = "MONTH(b.date)=?"; $types .= 'i'; $params[] = (int)$month; }
if ($year  !== '') { $where[] = "YEAR(b.date)=?";  $types .= 'i'; $params[] = (int)$year; }

// ค้นหา หลายคอลัมน์
if ($q !== '') {
  $where[] = "(b.topic LIKE ? OR b.department LIKE ? OR b.phone LIKE ? OR COALESCE(b.room_name,b.room,'') LIKE ? OR COALESCE(b.booker_name, u.name, u.username) LIKE ?)";
  $types  .= 'sssss';
  $kw = "%$q%";
  array_push($params, $kw, $kw, $kw, $kw, $kw);
}

$sql = "
SELECT 
  b.*,
  COALESCE(b.booker_name, u.name, u.username) AS booker
FROM bookings b
LEFT JOIN users u ON u.id=b.user_id
";
if ($where) $sql .= " WHERE ".implode(' AND ', $where);
$sql .= " ORDER BY b.date DESC, b.start_time ASC, b.id DESC";

$stmt = $conn->prepare($sql);
if ($types !== '') $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>แผงควบคุมแอดมิน</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
  :root{--brand:#8B0000;--ok:#0f9d58;--warn:#f9ab00;--danger:#d93025;}
  *{box-sizing:border-box}
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f6f7f9;margin:0}
  .topbar{background:var(--brand);color:#fff;padding:12px 20px;display:flex;justify-content:space-between;align-items:center}
  .topbar a{color:#fff;text-decoration:none}
  .wrap{max-width:1600px;margin:24px auto;padding:0 16px}
  .card{background:#fff;border-radius:14px;box-shadow:0 10px 26px rgba(0,0,0,.06);padding:18px}
  h1{margin:0 0 12px 0;font-size:22px}

  .filters{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}
  .filters select,.filters input{padding:9px 10px;border:1px solid #ddd;border-radius:10px;background:#fff}
  .btn{border:0;border-radius:10px;padding:9px 14px;cursor:pointer}
  .btn-search{background:#eee}
  .btn-reset{background:#ffecec;color:#b31212}

  /* ตารางหลัก */
  table{
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    overflow:hidden;
    border-radius:12px;
    table-layout:fixed; /* แบ่งคอลัมน์คงที่ตาม colgroup */
  }
  thead th{
    background:#f4f6f8;
    text-align:left;
    font-weight:600;
    color:#333;
    padding:10px;
    border-bottom:1px solid #eee
  }
  tbody td{
    padding:12px;
    border-bottom:1px solid #f0f0f0;
    vertical-align:middle;
    white-space:nowrap;      /* ไม่ตัดบรรทัด */
    overflow:hidden;         /* ซ่อนส่วนเกิน */
    text-overflow:ellipsis;  /* … เมื่อยาวเกินช่อง */
  }
  tbody tr:hover{background:#fafafa}

  .muted{color:#666;font-size:13px}
  .chip{padding:4px 8px;border-radius:8px;background:#f1f1f1;font-size:12px;display:inline-block}
  .actions{display:flex;gap:6px;flex-wrap:nowrap;justify-content:center}
  .actions a, .actions span{display:inline-block}
  .btn-xs{padding:6px 10px;border-radius:8px;font-size:13px;border:0}
  .btn-ok{background:#e8f5e9;color:#0f9d58}
  .btn-no{background:#fdecea;color:#d93025}
  .btn-edit{background:#e3f2fd;color:#0b63b3}
  .btn-del{background:#f3e5f5;color:#6a1b9a}
  .btn-outline{background:#fff;border:1px solid #cbd5e1;color:#334155}
  .chip-locked{padding:6px 10px;border-radius:999px;background:#f1f3f5;color:#6c757d;font-size:12px;font-weight:800}

  .admin-menu{display:flex;gap:12px;align-items:center;padding:10px 14px;background:#222;color:#fff;margin-bottom:14px;border-radius:10px}
  .admin-menu a{color:#fff;text-decoration:none;padding:6px 10px;border-radius:8px}
  .admin-menu a:hover{background:rgba(255,255,255,.12)}
  .btn-delete{display:inline-block;background-color:#dc3545;color:#fff;padding:6px 14px;border-radius:6px;text-decoration:none;font-weight:bold;font-size:14px;transition:background-color .3s}
  .btn-delete:hover{background-color:#b02a37}

  /* จัดแนว */
  .tc{text-align:center}
  .tl{text-align:left}

  /* popup */
  .popup-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;z-index:9999}
  .popup-card{width:min(420px,92vw);background:#fff;border-radius:14px;text-align:center;padding:20px 24px;box-shadow:0 10px 30px rgba(0,0,0,.25)}
  .popup-title{font-size:20px;font-weight:800;margin-bottom:8px}
  .popup-text{font-size:16px;margin-bottom:14px}
  .popup-btn{border:none;border-radius:8px;padding:8px 16px;cursor:pointer;color:#fff;font-weight:700}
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
    <h1>รายการจองห้องประชุม</h1>

    <form class="filters" method="get">
      <select name="status">
        <option value="">-- ทุกสถานะ --</option>
        <option value="รอตรวจสอบ" <?=($status==='รอตรวจสอบ'?'selected':'')?>>รอตรวจสอบ</option>
        <option value="อนุมัติ" <?=($status==='อนุมัติ'?'selected':'')?>>อนุมัติ</option>
        <option value="ปฏิเสธ" <?=($status==='ปฏิเสธ'?'selected':'')?>>ปฏิเสธ</option>
      </select>

      <select name="month">
        <option value="">เดือน (ทั้งหมด)</option>
        <?php for($m=1;$m<=12;$m++): ?>
          <option value="<?=$m?>" <?=($month==(string)$m?'selected':'')?>><?=sprintf('%02d',$m)?></option>
        <?php endfor; ?>
      </select>

      <select name="year">
        <option value="">ปี (ทั้งหมด)</option>
        <?php $yr=(int)date('Y'); for($y=$yr-1;$y<=$yr+2;$y++): ?>
          <option value="<?=$y?>" <?=($year==(string)$y?'selected':'')?>><?=$y?></option>
        <?php endfor; ?>
      </select>

      <input type="text" name="q" value="<?=esc($q)?>" placeholder="ค้นหา (หัวข้อ/แผนก/ห้อง/ผู้จอง)">
      <button class="btn btn-search" type="submit">ค้นหา</button>
      <a class="btn btn-reset" href="admin.php">ล้างตัวกรอง</a>
    </form>

    <div style="overflow:auto">
      <table>
        <!-- คุมความกว้างคอลัมน์ให้ “เท่ากัน” และไม่ตัดบรรทัด -->
        <colgroup>
          <col style="width:64px">    <!-- ลำดับ -->
          <col style="width:120px">   <!-- วันที่ -->
          <col style="width:120px">   <!-- เวลา -->
          <col style="width:140px">   <!-- ห้อง -->
          <col style="width:80px">   <!-- หัวข้อ -->
          <col style="width:140px">   <!-- ผู้จอง -->
          <col style="width:60px">   <!-- แผนก -->
          <col style="width:110px">   <!-- ผู้เข้าร่วม -->
          <col style="width:90px">   <!-- สถานะ -->
          <col style="width:250px">   <!-- จัดการ -->
        </colgroup>

        <thead>
          <tr>
            <th class="tc">ลำดับ</th>
            <th class="tc">วันที่</th>
            <th class="tc">เวลา</th>
            <th class="tl">ห้อง</th>
            <th class="tl">หัวข้อ</th>
            <th class="tl">ผู้จอง</th>
            <th class="tl">แผนก</th>
            <th class="tc">ผู้เข้าร่วม</th>
            <th class="tc">สถานะ</th>
            <th class="tc">จัดการ</th>
          </tr>
        </thead>
        <tbody>
        <?php
          $i = 1;
          while ($row = $result->fetch_assoc()):
            $roomName  = $row['room_name'] ?? $row['room'] ?? '';
            $approved  = ($row['status'] === 'approved');

            // เผื่ออนาคต: ถ้าเคยสร้างไฟล์จริงเก็บ path ไว้คอลัมน์ pdf_path
            $pdf_path   = trim((string)($row['pdf_path'] ?? ''));
            $fs_path    = $pdf_path ? web_to_fs_path($pdf_path) : null;
            $pdf_exists = $fs_path ? is_file($fs_path) : false;
        ?>
          <tr>
            <td class="tc muted" title="<?=$i?>"><?=$i++?></td>
            <td class="tc" title="<?=esc($row['date'])?>"><?=esc($row['date'])?></td>
            <td class="tc" title="<?=esc(substr($row['start_time'],0,5))?>–<?=esc(substr($row['end_time'],0,5))?>">
              <?=esc(substr($row['start_time'],0,5))?>–<?=esc(substr($row['end_time'],0,5))?>
            </td>
            <td class="tl" title="<?=esc($roomName)?>"><?=esc($roomName)?></td>
            <td class="tl" title="<?=esc($row['topic'])?>"><?=esc($row['topic'])?></td>
            <td class="tl" title="<?=esc($row['booker'])?>"><?=esc($row['booker'])?></td>
            <td class="tl" title="<?=esc($row['department'])?>"><?=esc($row['department'])?></td>
            <td class="tc" title="<?=esc((string)$row['participants'])?>"><?=esc((string)$row['participants'])?></td>
            <td class="tc" title="<?=esc(strip_tags(status_badge_th($row['status'])))?>"><?=status_badge_th($row['status'])?></td>
            <td class="tc">
              <div class="actions">
                <a class="btn btn-xs btn-edit" href="admin_edit.php?id=<?= (int)$row['id'] ?>">แก้ไข</a>

                <?php if ($approved): ?>
                  <!-- ปุ่มพิมพ์/ดู PDF: เรียก print_booking.php โดยตรง -->
                  <a class="btn btn-xs btn-outline"
                     href="print_booking.php?id=<?= (int)$row['id'] ?>"
                     target="_blank" rel="noopener"
                     title="พิมพ์/ดู PDF">
                     🖨 พิมพ์/ดู PDF
                  </a>
                  <?php if ($pdf_exists): ?>
                    <span class="chip" title="ไฟล์ถูกสร้างเก็บไว้แล้ว">มีไฟล์</span>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="chip-locked" title="ต้องอนุมัติก่อนจึงพิมพ์ได้">ยังพิมพ์ไม่ได้</span>
                <?php endif; ?>

                <a href="delete_booking.php?id=<?= (int)$row['id'] ?>&from=admin.php"
                   class="btn-delete"
                   onclick="return confirm('ยืนยันการลบการจองนี้หรือไม่?');">🗑 ลบ</a>
              </div>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Popup กลางจอ ใช้แจ้งลบสำเร็จ/แก้ไขสำเร็จ -->
<div id="adminModal" class="popup-overlay" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
  <div class="popup-card">
    <div id="modalTitle" class="popup-title">แจ้งเตือน</div>
    <div id="modalText" class="popup-text"></div>
    <button id="modalOk" class="popup-btn">ตกลง</button>
  </div>
</div>

<script>
// อ่านพารามิเตอร์จาก URL: ?deleted=1 หรือ ?edited=1
(function(){
  const url = new URL(location.href);
  const isDeleted = url.searchParams.get('deleted') === '1';
  const isEdited  = url.searchParams.get('edited')  === '1';
  if (!isDeleted && !isEdited) return;

  const modal = document.getElementById('adminModal');
  const title = document.getElementById('modalTitle');
  const text  = document.getElementById('modalText');
  const okBtn = document.getElementById('modalOk');

  if (isDeleted) {
    title.textContent = '🗑️ ลบสำเร็จ';
    title.style.color = '#d93025';
    text.textContent  = 'ข้อมูลการจองถูกลบเรียบร้อยแล้ว';
    okBtn.style.background = '#d93025';
  } else {
    title.textContent = '✅ แก้ไขสำเร็จ';
    title.style.color = '#0f9d58';
    text.textContent  = 'บันทึกข้อมูลการจองเรียบร้อยแล้ว';
    okBtn.style.background = '#0f9d58';
  }

  modal.style.display = 'flex';

  function closeModal(){
    modal.style.display = 'none';
    if (isDeleted) url.searchParams.delete('deleted');
    if (isEdited)  url.searchParams.delete('edited');
    history.replaceState({}, '', url);
  }

  okBtn.addEventListener('click', closeModal);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
  document.addEventListener('click', e => { if (e.target === modal) closeModal(); });
})();
</script>
</body>
</html>