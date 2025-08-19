<?php
/* submit_booking.php — เวอร์ชันสะอาด + validate แน่นขึ้น + redirect/popup */
session_start();
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) {
  header('Location: login.php'); exit;
}

/* ===== helper: redirect พร้อมข้อความ (รองรับกรณี header ถูกส่งไปแล้ว) ===== */
function go_msg(string $code){
  $url = 'booking.php?msg=' . urlencode($code);
  if (!headers_sent()) { header("Location: $url"); exit; }
  echo "<script>location.href=" . json_encode($url) . ";</script>";
  exit;
}

/* ===== helpers validate ===== */
function valid_date_iso(string $s): bool {
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) return false;
  [$y,$m,$d] = array_map('intval', explode('-', $s));
  return checkdate($m, $d, $y);
}
function valid_time_hm(string $s): bool {
  return (bool)preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $s);
}
function time_to_seconds_hm(string $s): int {
  [$h,$m] = array_map('intval', explode(':', $s));
  return $h*3600 + $m*60;
}

/* ===== รับค่าจากฟอร์ม ===== */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { go_msg('error'); }

$user_id      = (int)$_SESSION['user_id'];
$room_name    = trim($_POST['room_name']   ?? 'ห้องประชุมชั้น 4');
$date         = trim($_POST['date']        ?? '');
$start_time   = trim($_POST['start_time']  ?? '');
$end_time     = trim($_POST['end_time']    ?? '');
$booker_name  = trim($_POST['booker_name'] ?? '');
$department   = trim($_POST['department']  ?? '');
$phone        = trim($_POST['phone']       ?? '');
$topic        = trim($_POST['topic']       ?? '');
$participants = (int)($_POST['participants'] ?? 0);
$equipment    = trim($_POST['equipment']   ?? '');

/* ===== ตรวจความถูกต้องขั้นต้น ===== */
if ($date === '' || $start_time === '' || $end_time === '' ||
    $booker_name === '' || $department === '' || $phone === '' || $topic === '') {
  go_msg('error');
}

/* รูปแบบวันที่/เวลา */
if (!valid_date_iso($date) || !valid_time_hm($start_time) || !valid_time_hm($end_time)) {
  go_msg('error');
}

/* เวลาเริ่มต้องก่อนเวลาสิ้นสุด (เทียบเป็นวินาที) */
$st_sec = time_to_seconds_hm($start_time);
$en_sec = time_to_seconds_hm($end_time);
if ($en_sec <= $st_sec) { go_msg('error'); }

/* จำกัดจำนวนผู้เข้าร่วม 1–260 คน */
if ($participants < 1 || $participants > 260) {
  go_msg('too_many'); // booking.php มีข้อความ too_many แล้ว
}

/* แปลงเวลาเป็น HH:MM:SS เผื่อคอลัมน์เป็น TIME */
$st_full = $start_time . ':00';
$en_full = $end_time   . ':00';

/* ===== 1) กันวันหยุด (วันนั้น/วนทุกปี) ===== */
$chk = $conn->prepare("
  SELECT 1 FROM holidays 
  WHERE holiday_date = ?
     OR (is_recurring = 1 AND MONTH(holiday_date) = MONTH(?) AND DAY(holiday_date) = DAY(?))
  LIMIT 1
");
if (!$chk) { go_msg('error'); }
$chk->bind_param("sss", $date, $date, $date);
$chk->execute();
$chk->store_result();
if ($chk->num_rows > 0) { $chk->close(); go_msg('holiday'); }
$chk->close();

/* ===== 2) กันชนเวลาที่ 'approved' ในวัน/ห้องเดียวกัน =====
   overlap: NOT (existing.end <= new.start OR existing.start >= new.end)
   หมายเหตุ: ใส่ backtick รอบ `date` กันชนชื่อคอลัมน์
*/
$conf = $conn->prepare("
  SELECT 1
  FROM bookings
  WHERE room_name = ?
    AND `date` = ?
    AND status = 'approved'
    AND NOT (end_time <= ? OR start_time >= ?)
  LIMIT 1
");
if (!$conf) { go_msg('error'); }
$conf->bind_param("ssss", $room_name, $date, $st_full, $en_full);
$conf->execute();
$conf->store_result();
if ($conf->num_rows > 0) { $conf->close(); go_msg('conflict'); }
$conf->close();

/* ===== 3) บันทึกข้อมูล (เริ่มด้วย pending) ===== */
$sql = "INSERT INTO bookings
(user_id, room_name, `date`, start_time, end_time, booker_name, department, phone, topic, participants, equipment, status)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";

$stmt = $conn->prepare($sql);
if (!$stmt) { go_msg('error'); }

$stmt->bind_param(
  "issssssssis",
  $user_id,
  $room_name,
  $date,
  $st_full,
  $en_full,
  $booker_name,
  $department,
  $phone,
  $topic,
  $participants,
  $equipment
);

$ok = $stmt->execute();
$stmt->close();
$conn->close();

if ($ok) go_msg('success');
go_msg('error');