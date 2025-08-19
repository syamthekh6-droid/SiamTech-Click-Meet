<?php
// status.php (updated - lock approved & rejected; fix PDF button logic)
session_start();
require_once 'connect.php';

// ต้องล็อกอินก่อน
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$user_id = (int)$_SESSION['user_id'];

// CSRF token
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];

/* ---------- helpers ---------- */
function thai_date($ymd) {
    if (!$ymd) return '';
    [$y,$m,$d] = explode('-', $ymd);
    $thMonths = ['มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
    $d = ltrim($d, '0');
    $m_i = max(1, min(12, (int)$m));
    return $d.' '.$thMonths[$m_i-1].' '.((int)$y+543);
}
function hm($t) { return htmlspecialchars(substr((string)$t,0,5)); }

/* map สถานะ */
$status_map = [
    'pending'  => 'รอตรวจสอบ',
    'approved' => 'อนุมัติ',
    'rejected' => 'ปฏิเสธ',
];

/* สร้าง path ฝั่งไฟล์จากพาธเว็บ (เพื่อเช็คว่ามีไฟล์จริงไหม) */
function web_to_fs_path(?string $webPath): ?string {
    if (!$webPath) return null;
    if (preg_match('~^https?://~i', $webPath)) return null; // เป็น URL นอก — ข้าม
    $webPath = trim($webPath);
    if ($webPath === '') return null;
    if ($webPath[0] !== '/') $webPath = '/'.$webPath; // ให้เป็นพาธเว็บแบบ absolute
    $root = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/');
    return $root ? $root.$webPath : null;
}

/* ดึงข้อมูล (รวม pdf_path) */
$sql = "SELECT id, room_name, date, start_time, end_time, status, COALESCE(pdf_path,'') AS pdf_path
        FROM bookings
        WHERE user_id = ?
        ORDER BY date DESC, start_time ASC, id DESC";
$stmt = $conn->prepare($sql);
if (!$stmt) { die("DB Error: " . $conn->error); }
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

/* popup ?msg= */
$msgKey = $_GET['msg'] ?? '';
$messages = [
  'deleted'  => 'ลบรายการเรียบร้อยแล้ว',
  'notfound' => 'ไม่พบรายการที่จะลบ หรือคุณไม่มีสิทธิ์ลบรายการนี้',
  'invalid'  => 'รหัสรายการไม่ถูกต้อง',
  'errprep'  => 'เกิดข้อผิดพลาดภายใน (เตรียมคำสั่งลบไม่สำเร็จ)',
  'error'    => 'ลบไม่สำเร็จ กรุณาลองใหม่',
  'pdf_ok'   => 'สร้างไฟล์ PDF เรียบร้อยแล้ว',
  'pdf_fail' => 'สร้างไฟล์ PDF ไม่สำเร็จ',
];
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>สถานะการจองของคุณ</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="style.css">
<style>
  :root{ --brand:#990000; --ink:#1d1d1f; --line:#e6e6e6; --muted:#6b7280; }
  body{font-family: system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f7f7f7;margin:0;color:var(--ink)}
  .topbar{background:var(--brand);color:#fff;padding:12px 20px;display:flex;justify-content:space-between;align-items:center}
  .topbar a{color:#fff;text-decoration:none}

  .wrap{max-width:1100px;margin:26px auto;padding:0 12px}
  .card{background:#fff;border-radius:14px;box-shadow:0 8px 24px rgba(0,0,0,.08);padding:18px;border:1px solid #f0f0f0}
  h1{font-size:20px;margin:0 0 12px}

  .table-wrap{overflow-x:auto;border-radius:10px;border:1px solid #eee}
  table{width:100%;border-collapse:separate;border-spacing:0;min-width:820px}
  th,td{padding:12px 14px;border-bottom:1px solid #eee;text-align:center;vertical-align:middle;font-size:14px}
  thead th{background:#fff4f4;color:#7a1a18;position:sticky;top:0;z-index:1}
  tbody tr:hover{background:#fafafa}
  .empty{padding:16px;text-align:center;color:#666}

  .btn{display:inline-block;padding:7px 12px;border-radius:8px;text-decoration:none;font-weight:700;font-size:13px;border:1px solid transparent;white-space:nowrap}
  .btn-primary{background:#0b79d0;color:#fff}
  .btn-danger{background:#dc3545;color:#fff}
  .btn-outline{background:#fff;border-color:#cbd5e1;color:#334155}
  .btn-sm{padding:6px 10px;font-size:13px}
  .btn:hover{filter:brightness(1.03)}
  .btn:active{transform:scale(.98)}
  .chip{display:inline-block;padding:6px 10px;border-radius:999px;font-size:12px;font-weight:800}
  .chip-pending{background:#fff3cd;color:#7a5d00}
  .chip-approved{background:#d1fae5;color:#065f46}
  .chip-rejected{background:#fde2e2;color:#9b1c1c}
  .chip-locked{display:inline-block;padding:6px 10px;border-radius:999px;background:#f1f3f5;color:#6c757d;font-size:12px;font-weight:800}
  .dl-wrap{display:flex;gap:8px;justify-content:center;flex-wrap:wrap}

  .popup-overlay{position:fixed; inset:0; background:rgba(0,0,0,.45); display:none; align-items:center; justify-content:center; z-index:9999; backdrop-filter:saturate(120%) blur(1px)}
  .popup-content{width:min(520px,92vw); background:#fff; border-radius:14px; padding:20px 22px; box-shadow:0 10px 30px rgba(0,0,0,.25); text-align:center}
  .popup-title{ font-weight:800; font-size:20px; margin-bottom:8px; color:#222; }
  .popup-text{ font-size:16px; margin-bottom:14px; }
  .popup-btn{ border:none; border-radius:8px; padding:8px 18px; cursor:pointer; background:#b30000; color:#fff; font-weight:700; font-size:14px; }
  .popup-btn:hover{ filter:brightness(.95); }
</style>
</head>
<body>

<div class="topbar">
  <div style="display:flex; align-items:center; gap:10px;">
    <img src="logo (1).png" alt="SIAMTECH Logo" style="height:48px;">
    <strong>SIAMTECH</strong>
  </div>
  <div class="welcome">ยินดีต้อนรับ | <a href="login.php">ออกจากระบบ</a></div>
</div>
<div class="navbar">
  <a href="index.php">หน้าแรก</a>
  <a href="booking.php">จองห้องประชุม</a>
  <a href="calendar.php">ปฏิทิน</a>
  <a href="status.php" class="active">สถานะการจอง</a>
</div>

<div class="wrap">
  <div class="card">
    <h1>สถานะการจองของคุณ</h1>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th style="width:70px">ลำดับ</th>
            <th>ห้อง</th>
            <th>วันที่</th>
            <th>เวลา</th>
            <th>สถานะ</th>
            <th style="width:360px">จัดการ</th>
          </tr>
        </thead>
        <tbody>
        <?php if ($result && $result->num_rows > 0): ?>
          <?php $i=1; while($row = $result->fetch_assoc()):
            $thai_status = $status_map[$row['status']] ?? $row['status'];

            // >>> เปลี่ยนตรงนี้: ล็อกทั้ง approved และ rejected
            $isApproved = ($row['status'] === 'approved');
            $isRejected = ($row['status'] === 'rejected');
            $locked     = ($isApproved || $isRejected);

            $pdf_path = trim((string)$row['pdf_path']);
            $fs_path  = $pdf_path ? web_to_fs_path($pdf_path) : null;
            $pdf_exists = $fs_path ? is_file($fs_path) : false;
          ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($row['room_name']) ?></td>
            <td><?= htmlspecialchars(thai_date($row['date'])) ?></td>
            <td><?= hm($row['start_time']) ?>–<?= hm($row['end_time']) ?></td>
            <td>
              <?php if ($row['status'] === 'pending'): ?>
                <span class="chip chip-pending"><?= htmlspecialchars($thai_status) ?></span>
              <?php elseif ($row['status'] === 'approved'): ?>
                <span class="chip chip-approved"><?= htmlspecialchars($thai_status) ?></span>
              <?php elseif ($row['status'] === 'rejected'): ?>
                <span class="chip chip-rejected"><?= htmlspecialchars($thai_status) ?></span>
              <?php else: ?>
                <?= htmlspecialchars($thai_status) ?>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($isApproved): ?>
                <div class="dl-wrap">
                  <!-- พิมพ์ลงแบบฟอร์ม (ทับ PDF เทมเพลต) -->
                  <a class="btn btn-outline btn-sm" target="_blank"
                     href="print_booking.php?id=<?= (int)$row['id'] ?>">🖨 พิมพ์ฟอร์ม</a>

                  <?php if ($pdf_exists): ?>
                    <!-- ถ้ามีไฟล์แล้ว ให้ดาวน์โหลดได้ -->
                    <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($pdf_path) ?>" target="_blank" rel="noopener">⬇ ดาวน์โหลด PDF</a>
                 
                  <?php endif; ?>
                </div>

              <?php elseif ($isRejected): ?>
                <!-- ถูกปฏิเสธ: ไม่อนุญาตให้แก้ไข/ลบ -->
                <span class="chip-locked" title="รายการถูกปฏิเสธ ไม่สามารถแก้ไขหรือลบได้">ล็อก (ปฏิเสธ)</span>

              <?php else: ?>
                <div class="dl-wrap">
                  <a class="btn btn-primary btn-sm" href="edit_booking.php?id=<?= (int)$row['id'] ?>">แก้ไข</a>
                  <a class="btn btn-danger btn-sm" href="delete_booking.php?id=<?= (int)$row['id'] ?>&from=status.php"
                     onclick="return confirm('ยืนยันการลบรายการนี้หรือไม่?');">🗑 ลบ</a>
                </div>
              <?php endif; ?>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td class="empty" colspan="6">ยังไม่มีรายการจอง</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>

<?php if (isset($messages[$msgKey])): ?>
  <div id="popup" class="popup-overlay" role="dialog" aria-modal="true" style="display:flex;">
    <div class="popup-content">
      <div class="popup-title">แจ้งเตือน</div>
      <div class="popup-text"><?= htmlspecialchars($messages[$msgKey]) ?></div>
      <button type="button" class="popup-btn" onclick="closePopup()">ตกลง</button>
    </div>
  </div>
  <script>
    function closePopup(){
      var el = document.getElementById('popup');
      if (el) el.style.display = 'none';
      var url = new URL(window.location);
      url.searchParams.delete('msg');
      history.replaceState({}, '', url);
    }
    document.addEventListener('keydown', e => { if(e.key === 'Escape') closePopup(); });
    document.addEventListener('click', e => {
      const overlay = document.getElementById('popup');
      if (overlay && e.target === overlay) closePopup();
    });
  </script>
<?php endif; ?>
</body>
</html>