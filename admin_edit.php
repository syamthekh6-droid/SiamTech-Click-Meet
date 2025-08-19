<?php
// admin_edit.php
session_start();
require_once 'connect.php';

// ---- ตรวจสิทธิ์ล็อกอิน/แอดมิน ----
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$me_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("SELECT is_admin, COALESCE(name, username) AS display_name FROM users WHERE id=?");
$stmt->bind_param("i", $me_id);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();
if (!$me || (int)$me['is_admin'] !== 1) { http_response_code(403); echo "Forbidden"; exit; }
$me_name = $me['display_name'] ?? '';

// ---- รับ id การจอง ----
$booking_id = 0;
if (!empty($_GET['id'])) $booking_id = (int)$_GET['id'];
if (!empty($_POST['id'])) $booking_id = (int)$_POST['id'];
if ($booking_id <= 0) { header('Location: admin.php'); exit; }

// ---- โหลดข้อมูลเดิม ----
$stmt = $conn->prepare("SELECT * FROM bookings WHERE id=?");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
if (!$booking) { echo "ไม่พบข้อมูลการจอง #{$booking_id}"; exit; }

$error = "";

// helper: คืนค่า HH:MM
$toHM = function($t){ return $t ? substr($t,0,5) : ''; };

// ---- เมื่อกดบันทึก ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $date        = $_POST['date']        ?? "";
  $start_time  = $toHM($_POST['start_time']  ?? "");
  $end_time    = $toHM($_POST['end_time']    ?? "");
  $room        = trim($_POST['room']   ?? "");
  $topic       = trim($_POST['topic']  ?? "");
  $department  = trim($_POST['department'] ?? "");
  $phone       = trim($_POST['phone']  ?? "");
  $participants= (int)($_POST['participants'] ?? 0);
  $equipment   = trim($_POST['equipment'] ?? "");
  $status      = $_POST['status'] ?? "pending";

  // ตรวจพื้นฐาน
  if (!$date || !$start_time || !$end_time) {
    $error = "กรุณากรอกวันที่และเวลาให้ครบ";
  } elseif ($start_time >= $end_time) {
    $error = "เวลาเริ่มต้นต้องน้อยกว่าเวลาสิ้นสุด";
  } else {
    // จำกัดช่วงเวลา 08:00–15:00
    if ($start_time < '08:00' || $end_time > '15:00') {
      $error = "อนุญาตเฉพาะช่วงเวลา 08:00 ถึง 15:00";
    } else {
      // อย่างน้อย 1 ชั่วโมง
      if ((int)substr($end_time,0,2) - (int)substr($start_time,0,2) < 1) {
        $error = "กรุณาเลือกช่วงเวลาอย่างน้อย 1 ชั่วโมง";
      } else {
        // แปลงเป็น HH:MM:SS
        $st_full = $start_time . ":00";
        $en_full = $end_time   . ":00";

        // *** สำคัญ: ตรวจชนเวลา "เฉพาะเมื่อจะอนุมัติ" และชนกับรายการ "approved" อื่นเท่านั้น ***
        if ($status === 'approved') {
          $chk = $conn->prepare("
            SELECT COUNT(*) AS cnt
            FROM bookings
            WHERE date = ?
              AND (room = ? OR (room IS NULL AND ?=''))
              AND id <> ?
              AND status = 'approved'
              AND NOT (end_time <= ? OR start_time >= ?)
          ");
          $chk->bind_param("ssisss", $date, $room, $room, $booking_id, $st_full, $en_full);
          $chk->execute();
          $cnt = (int)$chk->get_result()->fetch_assoc()['cnt'];
          if ($cnt > 0) {
            $error = "ไม่สามารถอนุมัติได้: ช่วงเวลานี้ทับกับการจองที่อนุมัติแล้ว";
          }
        }

        if ($error === "") {
          // อัปเดต
          $upd = $conn->prepare("
            UPDATE bookings
            SET date=?, start_time=?, end_time=?, room=?, topic=?, department=?, phone=?, participants=?, equipment=?, status=?
            WHERE id=?
          ");
          $upd->bind_param(
            "ssssssssssi",
            $date, $st_full, $en_full, $room, $topic, $department, $phone, $participants, $equipment, $status, $booking_id
          );
          if ($upd->execute()) {
            // กลับมาหน้าปัจจุบันและโชว์ popup สำเร็จ
            header("Location: admin_edit.php?id={$booking_id}&success=1");
            exit;
          } else {
            $error = "บันทึกไม่สำเร็จ กรุณาลองใหม่";
          }
        }
      }
    }
  }

  // สะท้อนค่าที่เพิ่งกรอกเมื่อมี error
  $booking = array_merge($booking, [
    'date'        => $date,
    'start_time'  => $start_time,
    'end_time'    => $end_time,
    'room'        => $room,
    'topic'       => $topic,
    'department'  => $department,
    'phone'       => $phone,
    'participants'=> $participants,
    'equipment'   => $equipment,
    'status'      => $status
  ]);
}

// ค่าเริ่มต้นสำหรับ select
$startHM = $toHM($booking['start_time']);
$endHM   = $toHM($booking['end_time']);
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>แก้ไขการจอง</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
  *{box-sizing:border-box}
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f7f7f7;margin:0}
  .topbar{background:#000;color:#fff;padding:12px 20px;display:flex;justify-content:space-between;align-items:center}
  .topbar a{color:#fff;text-decoration:none}
  .wrap{max-width:900px;margin:20px auto;padding:0 16px}
  .card{background:#fff;border-radius:12px;box-shadow:0 6px 18px rgba(0,0,0,.06);padding:16px}
  h1{margin:0 0 12px 0;font-size:22px}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .grid .full{grid-column:1/-1}
  label{font-size:14px;color:#444;margin-bottom:6px;display:block}
  input,select,textarea{width:100%;padding:10px;border:1px solid #ddd;border-radius:8px;background:#fff}
  textarea{min-height:90px}
  .actions{margin-top:14px;display:flex;gap:10px;flex-wrap:wrap}
  .btn{border:0;border-radius:8px;padding:10px 14px;cursor:pointer}
  .btn-save{background:#0f9d58;color:#fff}
  .btn-back{background:#777;color:#fff;text-decoration:none;display:inline-block}
  .alert{padding:10px;border-radius:8px;margin-bottom:12px}
  .alert-error{background:#fde2e1;color:#7a1a18}
  .muted{color:#666;font-size:13px}

  /* popup success */
  .popup-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;z-index:9999}
  .popup-card{width:min(420px,92vw);background:#fff;border-radius:14px;text-align:center;padding:20px 24px;box-shadow:0 10px 30px rgba(0,0,0,.25)}
  .popup-title{font-size:20px;font-weight:800;color:#0f9d58;margin-bottom:8px}
  .popup-btn{border:none;border-radius:8px;padding:8px 16px;cursor:pointer;color:#fff;font-weight:700}
  .ok{background:#0f9d58} .stay{background:#777}
</style>
</head>
<body>
<div class="topbar">
  <div><strong>Admin</strong> แก้ไขการจอง</div>
  <div><strong><?=htmlspecialchars($me_name)?></strong>  <a href="admin.php">กลับ</a></div>
</div>

<div class="wrap">
  <div class="card">
    <h1>แก้ไขข้อมูลการจอง</h1>

    <?php if ($error): ?>
      <div class="alert alert-error"><?=htmlspecialchars($error)?></div>
    <?php endif; ?>

    <form method="post">
      <input type="hidden" name="id" value="<?=htmlspecialchars($booking_id)?>">
      <div class="grid">
        <div>
          <label>วันที่</label>
          <input type="date" name="date" value="<?=htmlspecialchars($booking['date'])?>" required>
        </div>

        <div class="full">
          <label>หัวข้อประชุม</label>
          <input type="text" name="topic" value="<?=htmlspecialchars($booking['topic'] ?? '')?>">
        </div>

        <div>
          <label>เวลาเริ่มต้น <span class="muted">(08:00–15:00)</span></label>
          <select name="start_time" id="start_time" required>
            <?php
              foreach (["08:00","09:00","10:00","11:00","12:00","13:00","14:00"] as $t) {
                $sel = ($startHM === $t) ? "selected" : "";
                echo "<option value=\"$t\" $sel>$t</option>";
              }
            ?>
          </select>
        </div>

        <div>
          <label>เวลาสิ้นสุด</label>
          <select name="end_time" id="end_time" required>
            <?php
              foreach (["09:00","10:00","11:00","12:00","13:00","14:00","15:00"] as $t) {
                $sel = ($endHM === $t) ? "selected" : "";
                echo "<option value=\"$t\" $sel>$t</option>";
              }
            ?>
          </select>
        </div>

        <div>
          <label>ชื่อผู้จอง</label>
          <input type="text" name="booker_name" value="<?=htmlspecialchars($booking['booker_name'] ?? '')?>">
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

        <div>
          <label>สถานะ</label>
          <select name="status">
            <option value="pending"  <?=($booking['status']==='pending'?'selected':'')?>>รอตรวจสอบ</option>
            <option value="approved" <?=($booking['status']==='approved'?'selected':'')?>>อนุมัติ</option>
            <option value="rejected" <?=($booking['status']==='rejected'?'selected':'')?>>ปฏิเสธ</option>
          </select>
        </div>

        <div class="full">
          <label>อุปกรณ์ที่ต้องการ</label>
          <textarea name="equipment" placeholder="เช่น ไมค์สาย 1, โปรเจคเตอร์ 1, ..."><?=htmlspecialchars($booking['equipment'] ?? '')?></textarea>
        </div>
      </div>

      <div class="actions">
        <button class="btn btn-save" type="submit">บันทึกการเปลี่ยนแปลง</button>
        <a class="btn btn-back" href="admin.php">ยกเลิก</a>
      </div>
    </form>
  </div>
</div>

<script>
// บังคับให้ end_time > start_time เสมอ
(function(){
  const startSel = document.getElementById('start_time');
  const endSel   = document.getElementById('end_time');

  function refreshEndOptions() {
    const s = startSel.value;
    for (let i=0; i<endSel.options.length; i++) {
      const opt = endSel.options[i];
      opt.disabled = (opt.value <= s);
    }
    if (endSel.value <= s) {
      for (let i=0; i<endSel.options.length; i++) {
        if (!endSel.options[i].disabled) { endSel.value = endSel.options[i].value; break; }
      }
    }
  }
  startSel.addEventListener('change', refreshEndOptions);
  refreshEndOptions();
})();
</script>

<?php if (!empty($_GET['success'])): ?>
  <!-- Popup แจ้งแก้ไขสำเร็จ -->
  <div class="popup-overlay" id="successModal">
    <div class="popup-card">
      <div class="popup-title">✅ แก้ไขสำเร็จ</div>
      <div style="font-size:16px;margin-bottom:14px">บันทึกข้อมูลการจองเรียบร้อยแล้ว</div>
      <div style="display:flex;gap:8px;justify-content:center">
        <button class="popup-btn ok"  onclick="location.href='admin.php?edited=1'">ตกลง</button>
        <button class="popup-btn stay" onclick="closeSuccess()">อยู่หน้านี้</button>
      </div>
    </div>
  </div>
  <script>
    function closeSuccess(){
      const m = document.getElementById('successModal');
      if (m) m.style.display = 'none';
      const url = new URL(location.href);
      url.searchParams.delete('success');
      history.replaceState({}, '', url);
    }
    // ปิดด้วย ESC / คลิกพื้นหลัง
    document.addEventListener('keydown', e => { if(e.key==='Escape') closeSuccess(); });
    document.addEventListener('click', e => {
      const ov = document.getElementById('successModal');
      if (ov && e.target === ov) closeSuccess();
    });
  </script>
<?php endif; ?>

</body>
</html>