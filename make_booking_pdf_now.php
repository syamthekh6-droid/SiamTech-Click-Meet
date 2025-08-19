<?php
// make_booking_pdf_now.php
session_start();
require_once 'connect.php';

// ต้องล็อกอิน
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$user_id = (int)$_SESSION['user_id'];

// ตรวจ method + csrf
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: status.php?msg=invalid'); exit; }
if (empty($_POST['csrf']) || $_POST['csrf'] !== ($_SESSION['csrf'] ?? '')) {
  header('Location: status.php?msg=invalid'); exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) { header('Location: status.php?msg=invalid'); exit; }

// ดึงข้อมูลจอง (เฉพาะของผู้ใช้ และต้อง approved)
$sql = "SELECT id, user_id, room_name, date, start_time, end_time, topic, department, booker_name, phone, participants, status
        FROM bookings
        WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) { header('Location: status.php?msg=errprep'); exit; }
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$bk = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$bk) { header('Location: status.php?msg=notfound'); exit; }
if ($bk['status'] !== 'approved') { header('Location: status.php?msg=pdf_fail'); exit; }

// เตรียมโฟลเดอร์เก็บไฟล์
$dir = __DIR__ . '/storage/bookings';
if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
if (!is_dir($dir) || !is_writable($dir)) { header('Location: status.php?msg=pdf_fail'); exit; }

$filename = 'booking_'.$bk['id'].'.pdf';
$absPath  = $dir . '/' . $filename;
$relPath  = 'storage/bookings/' . $filename; // เก็บลง pdf_path

// เนื้อหา PDF (เรียบง่าย)
function thai_date($ymd) {
  [$y,$m,$d] = explode('-', $ymd);
  $th = ['มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
  return ltrim($d,'0').' '.$th[(int)$m-1].' '.((int)$y+543);
}
$start_hm = substr($bk['start_time'],0,5);
$end_hm   = substr($bk['end_time'],0,5);

$html = '
<!doctype html>
<html lang="th">
<meta charset="utf-8">
<style>
  body{font-family:DejaVu Sans, "TH Sarabun New", sans-serif; font-size:14px; color:#111;}
  h1{font-size:20px;margin:0 0 8px;color:#900;}
  .box{border:1px solid #ccc;border-radius:8px;padding:14px;margin-top:10px}
  .row{display:flex;justify-content:space-between;margin:6px 0}
  .label{color:#555;width:160px}
  .value{font-weight:700}
</style>
<body>
  <h1>เอกสารยืนยันการจองห้องประชุม</h1>
  <div>รหัสการจอง: <strong>#'.$bk['id'].'</strong></div>
  <div class="box">
    <div class="row"><div class="label">ห้อง</div><div class="value">'.htmlspecialchars($bk['room_name']).'</div></div>
    <div class="row"><div class="label">วันที่</div><div class="value">'.thai_date($bk['date']).'</div></div>
    <div class="row"><div class="label">เวลา</div><div class="value">'.$start_hm.' – '.$end_hm.' น.</div></div>
    <div class="row"><div class="label">หัวข้อประชุม</div><div class="value">'.htmlspecialchars($bk['topic'] ?? '').'</div></div>
    <div class="row"><div class="label">ผู้จอง</div><div class="value">'.htmlspecialchars($bk['booker_name'] ?? '').'</div></div>
    <div class="row"><div class="label">แผนก</div><div class="value">'.htmlspecialchars($bk['department'] ?? '').'</div></div>
    <div class="row"><div class="label">เบอร์โทร</div><div class="value">'.htmlspecialchars($bk['phone'] ?? '').'</div></div>
    <div class="row"><div class="label">จำนวนผู้เข้าร่วม</div><div class="value">'.(int)$bk['participants'].' คน</div></div>
    <div class="row"><div class="label">สถานะ</div><div class="value">อนุมัติ</div></div>
  </div>
  <p style="margin-top:14px;color:#666">* เอกสารนี้จัดทำโดยระบบอัตโนมัติของ SIAMTECH</p>
</body>
</html>
';

// ใช้ Dompdf สร้าง PDF
try {
    require_once __DIR__.'/vendor/autoload.php';
    $dompdf = new Dompdf\Dompdf([
        'isRemoteEnabled' => true,
        'defaultFont' => 'dejavu sans'
    ]);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $pdfOutput = $dompdf->output();

    if (file_put_contents($absPath, $pdfOutput) === false) {
        header('Location: status.php?msg=pdf_fail'); exit;
    }

    // อัปเดตเส้นทาง
    $u = $conn->prepare("UPDATE bookings SET pdf_path=? WHERE id=? AND user_id=?");
    if ($u) {
        $u->bind_param("sii", $relPath, $id, $user_id);
        $u->execute();
        $u->close();
    }

    header('Location: status.php?msg=pdf_ok'); exit;

} catch (Throwable $e) {
    // ถ้า Dompdf ยังไม่ติดตั้ง หรือมี error อื่น
    // คุณสามารถ log $e->getMessage() ได้ตามต้องการ
    header('Location: status.php?msg=pdf_fail'); exit;
}