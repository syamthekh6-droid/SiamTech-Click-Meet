<?php
session_start();
require_once 'connect.php';
// ต้องล็อกอิน
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$me_id = (int)$_SESSION['user_id'];

/* ปี/เดือนปัจจุบัน */
$year  = isset($_GET['y']) ? max(1970, (int)$_GET['y']) : (int)date('Y');
$month = isset($_GET['m']) ? max(1, min(12, (int)$_GET['m'])) : (int)date('n');

$firstDayOfMonth = strtotime(sprintf('%04d-%02d-01', $year, $month));
$daysInMonth     = (int)date('t', $firstDayOfMonth);
/* เปลี่ยนเป็น N: 1=Mon..7=Sun เพื่อให้สัปดาห์เริ่มวันจันทร์ */
$startWeekday    = (int)date('N', $firstDayOfMonth); // 1=Mon..7=Sun

$prevY = $year; $prevM = $month - 1; if ($prevM < 1) { $prevM = 12; $prevY--; }
$nextY = $year; $nextM = $month + 1; if ($nextM > 12){ $nextM = 1;  $nextY++; }

$thai_months = [
  1=>"มกราคม",2=>"กุมภาพันธ์",3=>"มีนาคม",4=>"เมษายน",5=>"พฤษภาคม",6=>"มิถุนายน",
  7=>"กรกฎาคม",8=>"สิงหาคม",9=>"กันยายน",10=>"ตุลาคม",11=>"พฤศจิกายน",12=>"ธันวาคม"
];

/* ดึง bookings เดือนนี้ที่ทับช่วง 08:00-16:00 (ไว้เช็คสล็อต 08..15) เฉพาะที่อนุมัติแล้ว */
$start_date = sprintf('%04d-%02d-01', $year, $month);
$end_date   = sprintf('%04d-%02d-%02d', $year, $month, $daysInMonth);

$q = $conn->prepare("
  SELECT DATE(date) AS d,
         TRIM(TIME(start_time)) AS s,
         TRIM(TIME(end_time))   AS e
  FROM bookings
  WHERE date BETWEEN ? AND ?
    AND status = 'approved'
    AND NOT (TIME(end_time) <= '08:00:00' OR TIME(start_time) >= '16:00:00')
");
$q->bind_param("ss", $start_date, $end_date);
$q->execute();
$rs = $q->get_result();

$bookingsByDate = []; // 'YYYY-MM-DD' => [ [s,e], ... ]
while ($r = $rs->fetch_assoc()) {
  $s = rtrim($r['s'] ?? '');
  $e = rtrim($r['e'] ?? '');
  if (strlen($s) === 5) $s .= ':00';
  if (strlen($e) === 5) $e .= ':00';
  $iso = $r['d'];
  $bookingsByDate[$iso][] = [$s, $e];
}
$q->close();

/* -------- ฟังก์ชันเวลาแบบ “นาที” + เช็คทับช่วง (ปลายรวม) -------- */
function t2min(string $t): int {
  $t = trim($t);
  if ($t === '') return 0;
  $p = explode(':', $t);
  $H = (int)($p[0] ?? 0);
  $M = (int)($p[1] ?? 0);
  return $H*60 + $M;
}

/* สล็อต [H:00, H+1:00) เป็น "ทับ" ถ้า end >= slotStart และ start < slotEnd
   => จอง 08:00–10:00 ทำให้ 08, 09, 10 ขึ้น "เต็ม" */
function slotBooked(array $list, int $H): bool {
  $slotStart = $H * 60;
  $slotEnd   = ($H + 1) * 60;
  foreach ($list as [$s,$e]) {
    $sMin = t2min($s);
    $eMin = t2min($e);
    if ($eMin >= $slotStart && $sMin < $slotEnd) return true;
  }
  return false;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<link rel="stylesheet" href="style.css?v=5">
<meta charset="UTF-8">
<title>ปฏิทินการจอง</title>

<style>
  :root{ --brand:#990000; }
  body{font-family: system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f7f7f7;margin:0}
  .calendar-container{ max-width:1000px; margin:0 auto; }
  .calendar-title{ text-align:center; margin:10px 0 16px; font-weight:700; font-size:22px; }
  .calendar-controls{ display:flex; gap:8px; justify-content:center; align-items:center; margin-bottom:16px; }
  .calendar-controls a, .calendar-controls button{ background-color:var(--brand); color:#fff; border:none; padding:8px 12px; border-radius:8px; cursor:pointer; text-decoration:none; }
  .calendar-controls select{ padding:6px 8px; border-radius:8px; border:1px solid #aaa; }
  .legend{ text-align:center; margin-bottom:10px; }
  .badge{ display:inline-block; padding:4px 8px; border-radius:999px; font-size:12px; color:#fff; margin:0 4px; }
  .badge-available{ background:#1e7e34; } .badge-full{ background:#b30000; } .badge-holiday{ background:#6c757d; }

  .calendar{ width:70%; margin:0 auto 40px; border-collapse:collapse; background:#fff; box-shadow:0 8px 24px rgba(0,0,0,.08); border-radius:12px; overflow:hidden; }
  .calendar th, .calendar td{ border:1px solid #e6e6e6; padding:12px; width:14.285%; height:160px; vertical-align:top; position:relative; }
  .calendar thead th{ background:#fafafa; text-align:center; font-weight:700; }
  /* วันที่ให้เด่น มุมซ้ายบน */
  .calendar td .date{
    position:absolute; top:6px; left:8px; background:#fff; color:#222;
    border-radius:8px; padding:2px 6px; font-weight:800; z-index:2; box-shadow:0 1px 2px rgba(0,0,0,.08);
  }
  .out-month{ background:#fcfcfc; color:#aaa; }
  .day-link{ position:absolute; inset:0; padding:10px; z-index:0; text-decoration:none; color:inherit; }
  /* สล็อตเวลา */
  .slots{ margin-top:28px; display:grid; grid-template-columns: 1fr 1fr; gap:4px 8px; font-size:12px; line-height:1.2; position:relative; z-index:1; }
  .slot{ display:flex; justify-content:space-between; align-items:center; padding:2px 6px; border-radius:6px; }
  .slot.free{ background:#eaffea; color:#1e7e34; font-weight:600; }
  .slot.busy{ background:#ffdddd; color:#b30000; font-weight:600; }
  .slot .t{ opacity:.85; font-weight:700; }
  /* วันหยุด -> ซ่อนสล็อต เหลือแค่ป้าย "วันหยุด" */
  .day-holiday .slots{ display:none !important; }
  .day-holiday .day-link{ pointer-events:none; }
  .day-holiday {
  background:#ffecec !important;
  color:#b30000 !important;
  position:relative;
}
.day-holiday::after {
  content:"วันหยุด";
  position:absolute;
  top:50%;
  left:50%;
  transform:translate(-50%, -50%);
  font-size:16px;           /* ขนาดใหญ่ขึ้น */
  font-weight:bold;
  background:#b30000;
  color:#fff;
  padding:10px 20px;         /* เพิ่ม padding ให้ดูเต็ม */
  border-radius:999px;
  box-shadow:0 2px 6px rgba(0,0,0,0.15);
}
  .day-disabled{ pointer-events:none; opacity:.6; }
  @media (max-width:900px){ .calendar{ width:100%; } .calendar th,.calendar td{ height:auto; } .slots{ grid-template-columns:1fr; } }
  .admin-menu{display:flex;gap:12px;align-items:center;padding:10px 14px;background:#222;color:#fff;margin-bottom:14px;border-radius:10px}
  .admin-menu a{color:#fff;text-decoration:none;padding:6px 10px;border-radius:8px}
  .admin-menu a:hover{background:rgba(255,255,255,.12)}
  .btn-delete {
    display: inline-block;
    background-color: #dc3545;
    color: white;
    padding: 6px 14px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: bold;
    font-size: 14px;
    transition: background-color 0.3s ease;
}
.btn-delete:hover {
    background-color: #b02a37;
}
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
<body>
<div class="calendar-container">

  <div class="calendar-title">
    ปฏิทินการจอง — <?= htmlspecialchars($thai_months[$month]) ?> <?= $year+543 ?>
  </div>

  <div class="calendar-controls">
    <a href="?y=<?= $prevY ?>&m=<?= $prevM ?>">&laquo; เดือนก่อนหน้า</a>
    <form method="get" style="display:flex;gap:8px;align-items:center;">
      <select name="m" onchange="this.form.submit()">
        <?php for($m=1;$m<=12;$m++): ?>
          <option value="<?= $m ?>" <?= $m===$month?'selected':'' ?>><?= $thai_months[$m] ?></option>
        <?php endfor; ?>
      </select>
      <select name="y" onchange="this.form.submit()">
        <?php for($y=$year-2;$y<=$year+2;$y++): ?>
          <option value="<?= $y ?>" <?= $y===$year?'selected':'' ?>><?= $y+543 ?></option>
        <?php endfor; ?>
      </select>
      <noscript><button type="submit">ไป</button></noscript>
    </form>
    <a href="?y=<?= $nextY ?>&m=<?= $nextM ?>">เดือนถัดไป &raquo;</a>
  </div>

  <table class="calendar">
    <thead>
      <!-- เรียงหัวตาราง: จันทร์ → อาทิตย์ -->
      <tr>
        <th>วันจันทร์</th>
        <th>วันอังคาร</th>
        <th>วันพุธ</th>
        <th>วันพฤหัสบดี</th>
        <th>วันศุกร์</th>
        <th>วันเสาร์</th>
        <th>วันอาทิตย์</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $day = 1; $printed = 0;
      echo "<tr>";
      /* เติมช่องว่างก่อนวันแรก: i = 1..startWeekday-1 (เพราะ 1=Mon) */
      for ($i=1; $i<$startWeekday; $i++) { echo '<td class="out-month"></td>'; $printed++; }

      while ($day <= $daysInMonth) {
        if ($printed > 0 && $printed % 7 == 0) echo "</tr>\n<tr>";

        $iso = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $todayBookings = $bookingsByDate[$iso] ?? [];

        echo '<td data-date="'.$iso.'">';
        echo   '<a class="day-link" href="booking.php?date='.$iso.'">';
        echo     '<span class="date">'.$day.'</span>';
        echo   '</a>';

        // สล็อต 08..15
        echo '<div class="slots">';
        for ($H=8; $H<=15; $H++) {
          $isBusy = slotBooked($todayBookings, $H);
          $label  = $isBusy ? 'เต็ม' : 'ว่าง';
          $cls    = $isBusy ? 'busy' : 'free';
          echo '<div class="slot '.$cls.'"><span class="t">'.sprintf('%02d:00', $H).'</span><span>'.$label.'</span></div>';
        }
        echo '</div>';

        echo '</td>';

        $day++; $printed++;
      }

      while ($printed % 7 != 0) { echo '<td class="out-month"></td>'; $printed++; }
      echo "</tr>";
      ?>
    </tbody>
  </table>
</div>

<script>
  const currentYear  = <?= (int)$year ?>;
  const currentMonth = <?= (int)$month ?>;
</script>
<script src="holidays.js"></script>
<script>
  // ไฮไลต์วันหยุด + ปิดคลิก และซ่อนสล็อตของวันหยุด
  Holidays.markCalendar(currentYear, currentMonth, 'td[data-date]');
</script>
</body>
</html>