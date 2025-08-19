<?php
// edit_booking.php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$me_id = (int)$_SESSION['user_id'];

$me_name = '';
$is_admin = 0;
if ($stmt = $conn->prepare("SELECT COALESCE(name, username) AS display_name, COALESCE(is_admin,0) AS is_admin FROM users WHERE id=?")) {
  $stmt->bind_param("i", $me_id);
  $stmt->execute();
  $u = $stmt->get_result()->fetch_assoc();
  if ($u) { $me_name = $u['display_name']; $is_admin = (int)$u['is_admin']; }
}

$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($booking_id <= 0) { header('Location: status.php'); exit; }

$stmt = $conn->prepare("SELECT * FROM bookings WHERE id=?");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
if (!$booking) { echo "ไม่พบการจอง"; exit; }

if ((int)$booking['user_id'] !== $me_id && $is_admin !== 1) {
  http_response_code(403); echo "Forbidden"; exit;
}

$hourOpts = ["08:00","09:00","10:00","11:00","12:00","13:00","14:00","15:00"];

$error = "";
$ok = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $date         = trim($_POST['date'] ?? '');
  $start_time   = trim($_POST['start_time'] ?? '');
  $end_time     = trim($_POST['end_time'] ?? '');
  $topic        = trim($_POST['topic'] ?? '');
  $room         = trim($_POST['room'] ?? '');
  $department   = trim($_POST['department'] ?? '');
  $phone        = trim($_POST['phone'] ?? '');
  $participants = (int)($_POST['participants'] ?? 0);
  $equipment    = trim($_POST['equipment'] ?? '');
  $booker_name  = trim($_POST['booker_name'] ?? '');

  if ($date === '' || $start_time === '' || $end_time === '') {
    $error = "กรุณากรอกวันที่และเวลาให้ครบ";
  } elseif (!in_array($start_time, $hourOpts, true) || !in_array($end_time, $hourOpts, true)) {
    $error = "เวลาไม่ถูกต้อง (ต้องเป็นช่วง 08:00–15:00)";
  } elseif ($start_time >= $end_time) {
    $error = "เวลาเริ่มต้นต้องน้อยกว่าเวลาสิ้นสุด";
  } else {
    $st_full = (strlen($start_time)===5) ? $start_time.":00" : $start_time;
    $en_full = (strlen($end_time)  ===5) ? $end_time.":00"   : $end_time;

    // กันชนเฉพาะที่ approved และไม่นับเรคคอร์ดตัวเอง
    $stmt = $conn->prepare("
      SELECT COUNT(*) AS cnt
      FROM bookings
      WHERE date = ?
        AND (room = ? OR (room IS NULL AND ?=''))
        AND id <> ?
        AND status = 'approved'
        AND NOT (end_time <= ? OR start_time >= ?)
    ");
    $stmt->bind_param("ssisss", $date, $room, $room, $booking_id, $st_full, $en_full);
    $stmt->execute();
    $cnt = (int)$stmt->get_result()->fetch_assoc()['cnt'];

    if ($cnt > 0) {
      $error = "ช่วงเวลานี้ชนกับการจองที่อนุมัติแล้ว";
    } else {
      // อัปเดต (owner แก้ของตัวเอง / ถ้า admin จะอัปเดตได้ทุกเรคอร์ด)
      if ($is_admin === 1) {
        $stmt = $conn->prepare("
          UPDATE bookings
          SET date=?, start_time=?, end_time=?, topic=?, room=?, department=?, phone=?, participants=?, equipment=?, booker_name=?
          WHERE id=?
        ");
        $stmt->bind_param(
          "ssssssssssi",
          $date, $st_full, $en_full, $topic, $room, $department, $phone,
          $participants, $equipment, $booker_name, $booking_id
        );
      } else {
        $stmt = $conn->prepare("
          UPDATE bookings
          SET date=?, start_time=?, end_time=?, topic=?, room=?, department=?, phone=?, participants=?, equipment=?, booker_name=?
          WHERE id=? AND user_id=?
        ");
        $stmt->bind_param(
          "ssssssssssii",
          $date, $st_full, $en_full, $topic, $room, $department, $phone,
          $participants, $equipment, $booker_name, $booking_id, $me_id
        );
      }

      if ($stmt->execute()) {
        $ok = true;
        $stmt2 = $conn->prepare("SELECT * FROM bookings WHERE id=?");
        $stmt2->bind_param("i", $booking_id);
        $stmt2->execute();
        $booking = $stmt2->get_result()->fetch_assoc();
      } else {
        $error = "บันทึกไม่สำเร็จ กรุณาลองใหม่";
      }
    }
  }

  if ($error) {
    $booking = array_merge($booking, [
      'date'=>$date, 'start_time'=>$start_time, 'end_time'=>$end_time,
      'topic'=>$topic, 'room'=>$room, 'department'=>$department,
      'phone'=>$phone, 'participants'=>$participants, 'equipment'=>$equipment,
      'booker_name'=>$booker_name
    ]);
  }
}
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <title>แก้ไขการจอง</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    :root{--brand:#8B0000;--ok:#0f9d58;--danger:#d93025}
    *{box-sizing:border-box}
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f7f7f7;margin:0}
    .wrap{max-width:800px;margin:24px auto;padding:0 16px}
    .card{background:#fff;border-radius:12px;box-shadow:0 6px 16px rgba(0,0,0,.08);padding:16px}
    h1{margin:0 0 12px 0;font-size:20px}
    label{display:block;margin:10px 0 6px;color:#444;font-size:14px}
    input,select,textarea{width:100%;padding:10px;border:1px solid #ddd;border-radius:8px}
    .grid{display:grid;gap:12px;grid-template-columns:1fr 1fr}
    .grid .full{grid-column:1/-1}
    .actions{margin-top:12px;display:flex;gap:10px}
    .btn{border:0;border-radius:8px;padding:10px 14px;cursor:pointer}
    .btn-save{background:var(--ok);color:#fff}
    .btn-back{background:#666;color:#fff;text-decoration:none}
    .alert{padding:10px;border-radius:8px;margin-bottom:10px}
    .error{background:#fde2e1;color:#7a1a18}
    .ok{background:#e6f4ea;color:#0b7a39}

    /* Popup กลางจอ */
    .popup-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;z-index:9999}
    .popup-card{width:min(420px,92vw);background:#fff;border-radius:14px;text-align:center;padding:20px 24px;box-shadow:0 10px 30px rgba(0,0,0,.25)}
    .popup-title{font-size:20px;font-weight:800;color:#0f9d58;margin-bottom:8px}
    .popup-text{font-size:16px;margin-bottom:14px}
    .popup-btn{border:none;border-radius:8px;padding:8px 16px;cursor:pointer;background:#0f9d58;color:#fff;font-weight:700}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <h1>แก้ไขการจอง</h1>

      <?php if ($error): ?>
        <div class="alert error"><?=htmlspecialchars($error)?></div>
      <?php endif; ?>

      <form method="post">
        <div class="grid">
          <div>
            <label>วันที่</label>
            <input type="date" name="date" value="<?=htmlspecialchars($booking['date'])?>" required>
          </div>
          <div>
            <label>ชื่อผู้จอง</label>
            <input type="text" name="booker_name"
                   value="<?=htmlspecialchars($booking['booker_name'] ?? '')?>"
                   placeholder="ชื่อ-สกุลผู้จอง" required>
          </div>

          <div>
            <label>เวลาเริ่มต้น (08:00–15:00)</label>
            <select name="start_time" required>
              <?php foreach($hourOpts as $t): ?>
                <option value="<?=$t?>" <?=$booking['start_time']===$t || rtrim($booking['start_time'])===$t ? 'selected':''?>><?=$t?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>เวลาสิ้นสุด</label>
            <select name="end_time" required>
              <?php foreach($hourOpts as $t): ?>
                <option value="<?=$t?>" <?=$booking['end_time']===$t || rtrim($booking['end_time'])===$t ? 'selected':''?>><?=$t?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label>แผนก</label>
            <input type="text" name="department" value="<?=htmlspecialchars($booking['department'] ?? '')?>">
          </div>

          <div>
            <label>เบอร์โทร</label>
            <input type="text" name="phone" value="<?=htmlspecialchars($booking['phone'] ?? '')?>">
          </div>
          <div>
            <label>จำนวนผู้เข้าร่วม</label>
            <input type="number" name="participants" min="0" value="<?= (int)($booking['participants'] ?? 0) ?>">
          </div>

          <div class="full">
            <label>หัวข้อประชุม</label>
            <input type="text" name="topic" value="<?=htmlspecialchars($booking['topic'] ?? '')?>">
          </div>

          <div class="full">
            <label>อุปกรณ์ที่ต้องการ</label>
            <textarea name="equipment" rows="3" placeholder="เช่น ไมค์สาย 1, โปรเจคเตอร์ 1, ..."

             style="resize: none; width: 100%; border: 1px solid #7c7c7c; border-radius: 5px; padding: 10px;"><?=htmlspecialchars($booking['equipment'] ?? '')?></textarea>
          </div>
        </div>

        <div class="actions">
          <button class="btn btn-save" type="submit">บันทึกการแก้ไข</button>
          <a class="btn btn-back" href="status.php">กลับ</a>
        </div>
      </form>
    </div>
  </div>

  <?php if ($ok): ?>
    <!-- ป็อปอัปแจ้งแก้ไขสำเร็จ กลางจอ -->
    <div class="popup-overlay" id="successModal" role="dialog" aria-modal="true">
      <div class="popup-card">
        <div class="popup-title">✅ แก้ไขสำเร็จ</div>
        <div class="popup-text">บันทึกข้อมูลการจองเรียบร้อยแล้ว</div>
        <button class="popup-btn" onclick="goStatus()">ตกลง</button>
      </div>
    </div>
    <script>
      function goStatus(){ location.href = 'status.php?edited=1'; }
      // ถ้าอยากให้หายเองอัตโนมัติหลัง 2 วินาที ให้ปลดคอมเมนต์ด้านล่าง
      // setTimeout(goStatus, 2000);
      // ปิดด้วย ESC หรือคลิกพื้นหลังเพื่ออยู่หน้านี้ต่อ
      document.addEventListener('keydown', e => { if(e.key==='Escape'){ document.getElementById('successModal').style.display='none'; }});
      document.addEventListener('click', e => {
        const ov = document.getElementById('successModal');
        if (ov && e.target === ov) ov.style.display = 'none';
      });
    </script>
  <?php endif; ?>
</body>
</html>