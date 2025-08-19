<?php
// print_booking.php (Thai font + uniform font size + wrap + debug + split day/month/year + split start/end time + equipment)
// ใช้ THSarabunNew และ "ฟอนต์เท่ากันทั้งเอกสาร" โดยปิดการย่อตัวอักษรอัตโนมัติ (no autoshrink)

session_start();
require __DIR__ . '/connect.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: status.php?msg=notfound'); exit; }

/* ===== ตรวจสิทธิ์แอดมิน เพื่ออนุญาตพิมพ์ใบจองของผู้ใช้อื่น ===== */
$is_admin = 0;
$__u = $conn->prepare("SELECT is_admin FROM users WHERE id=? LIMIT 1");
$__u->bind_param("i", $_SESSION['user_id']);
$__u->execute();
$__r = $__u->get_result()->fetch_assoc();
$is_admin = isset($__r['is_admin']) ? (int)$__r['is_admin'] : 0;

/* ดึงรายการ:
   - แอดมิน: ดูใบจองใครก็ได้ที่ 'approved'
   - ผู้ใช้ทั่วไป: ดูได้เฉพาะของตัวเองที่ 'approved'
*/
if ($is_admin === 1) {
  $sql = "SELECT id, user_id, room_name, booker_name, department, phone, topic,
                 date, start_time, end_time, participants, equipment, status
          FROM bookings
          WHERE id = ? AND status = 'approved'
          LIMIT 1";
  $stmt = $conn->prepare($sql);
  if (!$stmt) { die('DB error: '.$conn->error); }
  $stmt->bind_param('i', $id);
} else {
  $sql = "SELECT id, user_id, room_name, booker_name, department, phone, topic,
                 date, start_time, end_time, participants, equipment, status
          FROM bookings
          WHERE id = ? AND user_id = ? AND status = 'approved'
          LIMIT 1";
  $stmt = $conn->prepare($sql);
  if (!$stmt) { die('DB error: '.$conn->error); }
  $stmt->bind_param('ii', $id, $_SESSION['user_id']);
}
$stmt->execute();
$bk = $stmt->get_result()->fetch_assoc();
if (!$bk) { header('Location: status.php?msg=notfound'); exit; }

/* helper */
function split_thai_date($ymd){
  if (!$ymd) return ['d'=>'','m_word'=>'','m_num'=>'','y'=>''];
  [$y,$m,$d] = explode('-', $ymd);
  $thMonths = ['มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน',
               'กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
  $mi = max(1,min(12,(int)$m)) - 1;
  return [
    'd'      => (string)(int)$d,
    'm_word' => $thMonths[$mi],
    'm_num'  => str_pad((string)(int)$m,2,'0',STR_PAD_LEFT),
    'y'      => (string)((int)$y + 543),
  ];
}
function hm($t){ return substr((string)$t,0,5); }

$dateParts = split_thai_date($bk['date']);
$timeStart = hm($bk['start_time']);
$timeEnd   = hm($bk['end_time']);

/* FPDI + tFPDF */
require __DIR__ . '/vendor/autoload.php';
use setasign\Fpdi\Tfpdf\Fpdi;
$pdf = new Fpdi('P','mm');

/* Template */
$tplCandidates = [
  __DIR__ . '/templates/1.pdf',
  __DIR__ . '/1.pdf',
  __DIR__ . '/template/1.pdf',
];
$template = null;
foreach ($tplCandidates as $c) { if (is_file($c)) { $template = $c; break; } }
if (!$template) { die('ไม่พบไฟล์เทมเพลต 1.pdf — กรุณาวางไว้ใน /templates หรือโฟลเดอร์เดียวกับไฟล์นี้'); }

$pageCount = $pdf->setSourceFile($template);
$tplId     = $pdf->importPage(1);
$size      = $pdf->getTemplateSize($tplId);
$pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
$pdf->useTemplate($tplId);

/* ---------- ฟอนต์ไทย: THSarabunNew (แก้ path ซ้ำ) ---------- */
$fontFamily    = 'THSarabunNew';
$BASE_FONTSIZE = isset($_GET['fsize']) ? (float)$_GET['fsize'] : 15; // ฟอนต์เดียวทั้งเอกสาร (ค่าเริ่มต้น 15)
$MIN_FONTSIZE  = $BASE_FONTSIZE; // ปิด autoshrink ให้ขนาดคงที่

// โฟลเดอร์ฟอนต์ของ tFPDF
if (!defined('FPDF_FONTPATH')) {
  define('FPDF_FONTPATH', __DIR__ . '/vendor/setasign/tfpdf/font/unifont/');
}

// หาไฟล์จากหลายตำแหน่งที่เป็นไปได้
$find = [
  __DIR__ . '/vendor/setasign/tfpdf/font/unifont/THSarabunNew.ttf',
  __DIR__ . '/vendor/setasign/tfpdf/font/unifont/fonts/THSarabunNew.ttf',
  __DIR__ . '/THSarabunNew.ttf',
  __DIR__ . '/fonts/THSarabunNew.ttf',
];
$src = null;
foreach ($find as $p) { if (is_file($p)) { $src = $p; break; } }
if (!$src) {
  die('ไม่พบไฟล์ THSarabunNew.ttf — วางไว้โฟลเดอร์เดียวกับไฟล์นี้, /fonts หรือ vendor/setasign/tfpdf/font/unifont/');
}

// ให้แน่ใจว่าไฟล์อยู่ในโฟลเดอร์ฟอนต์ของ tFPDF และเรียกด้วย "ชื่อไฟล์" เท่านั้น
$dest = rtrim(FPDF_FONTPATH, "/\\") . DIRECTORY_SEPARATOR . 'THSarabunNew.ttf';
if (!is_file($dest)) { @copy($src, $dest); }

$pdf->AddFont($fontFamily,  '',  'THSarabunNew.ttf', true);
$pdf->AddFont($fontFamily,  'B', 'THSarabunNew.ttf', true);
$pdf->AddFont($fontFamily,  'I', 'THSarabunNew.ttf', true);
$pdf->AddFont($fontFamily,  'BI','THSarabunNew.ttf', true);

$pdf->SetFont($fontFamily, '', $BASE_FONTSIZE);
$pdf->SetTextColor(0,0,0);

/* ---------- ตัวเลือกขนาดฟอนต์ (ทำให้เท่ากันทั้งหมด) ---------- */
$f_room  = $BASE_FONTSIZE;   // เฉพาะ "ห้อง" ใช้เท่ากัน
$f_topic = $BASE_FONTSIZE;   // หัวข้อประชุม ใช้เท่ากัน
$f_equip = $BASE_FONTSIZE;   // อุปกรณ์ ใช้เท่ากัน

/* Debug / tuning */
define('DBG', isset($_GET['dbg']));
$OX = isset($_GET['ox']) ? (float)$_GET['ox'] : 0.0;
$OY = isset($_GET['oy']) ? (float)$_GET['oy'] : 0.0;
$MON_TEXT = (isset($_GET['mon']) && strtolower($_GET['mon'])==='num') ? 'num' : 'word';

/* ปรับสูง-ต่ำเฉพาะช่อง "ห้อง" */
$DY_ROOM = isset($_GET['dy_room']) ? (float)$_GET['dy_room'] : 1;  // +ลง, -ขึ้น (มม.)
$BH_ROOM = isset($_GET['bh_room']) ? (float)$_GET['bh_room'] : 5;  // ความสูงกล่องบรรทัด

function drawGrid($pdf, $fontFamily, $step=10){
  if (!DBG) return;
  $pdf->SetDrawColor(210,210,210);
  for ($x=0; $x<=$pdf->GetPageWidth(); $x+=$step) { $pdf->Line($x,0,$x,$pdf->GetPageHeight()); }
  for ($y=0; $y<=$pdf->GetPageHeight(); $y+=$step) { $pdf->Line(0,$y,$pdf->GetPageWidth(),$y); }
  $pdf->SetFont($fontFamily,'',8);
  for ($x=0; $x<=$pdf->GetPageWidth(); $x+=$step) { $pdf->SetXY($x+1,1); $pdf->Write(0,(string)$x); }
  for ($y=0; $y<=$pdf->GetPageHeight(); $y+=$step) { $pdf->SetXY(1,$y+3); $pdf->Write(0,(string)$y); }
}
drawGrid($pdf, $fontFamily);

/* === อุปกรณ์: โหมด & ตัวเลือก === */
$EQ_MODE  = 'inline';
$EQ_WRAP  = 'nowrap'; // บังคับบรรทัดเดียว
$EQ_SORT  = isset($_GET['eqsort']) && $_GET['eqsort'] == '1';

/* แยกรายการอุปกรณ์ */
function parse_equipment_items($raw){
  $txt = trim((string)$raw);
  if ($txt === '') return [];
  $txt = preg_replace('/^\s*[-*•●·\x{2022}]?\s*/u', '', $txt);
  $txt = preg_replace('/[\r\n]+\s*[-*•●·\x{2022}]?\s*/u', "\n", $txt);
  $parts = preg_split('/[\r\n,;|、，]+/u', $txt, -1, PREG_SPLIT_NO_EMPTY);
  if (count($parts) <= 1 && mb_strpos($txt, ' และ ') !== false) {
    $parts = preg_split('/\s+และ\s+/u', $txt, -1, PREG_SPLIT_NO_EMPTY);
  }
  $out = [];
  foreach ($parts as $p){
    $t = trim($p, " \t\n\r\0\x0B-•●·");
    if ($t !== '') $out[] = $t;
  }
  return $out;
}
function build_equipment_text(array $items, $mode='inline'){
  if (!$items) return '';
  switch ($mode) {
    case 'list':     return '• ' . implode("\n• ", $items);
    case 'numbered':
      $lines = [];
      foreach ($items as $i => $it) { $lines[] = ($i+1).') '.$it; }
      return implode("\n", $lines);
    case 'inline':
    default:         return implode(', ', $items);
  }
}

/* inline: เวอร์ชันไม่ย่อขนาดฟอนต์ (คง BASE_FONTSIZE เสมอ) */
function write_inline_items($pdf, $fontFamily, $x, $yTop, $w, array $items,
  $lineH = 5, $sep = ', ', $baseFont = null, $minFont = 8) {

  if (!$items) return;
  $base = ($baseFont === null) ? $GLOBALS['BASE_FONTSIZE'] : (float)$baseFont; // คงขนาดเดิม
  $pdf->SetFont($fontFamily,'',$base);

  if (DBG) { dbg_rect($pdf,$x,$yTop,$w,$lineH*3,[0,120,255]); }
  $right = $x + $w;
  $cx = $x; $cy = $yTop; $atLineStart = true;

  foreach ($items as $i => $it) {
    $text = $atLineStart ? $it : $sep . $it;
    $tw   = $pdf->GetStringWidth($text);
    if ($cx + $tw > $right && !$atLineStart) {
      // ขึ้นบรรทัดใหม่โดยไม่ลดขนาดฟอนต์
      $cx = $x; $cy += $lineH; $text = $it; $tw = $pdf->GetStringWidth($text);
    }
    $pdf->SetXY($cx,$cy);
    $pdf->Cell($tw, $lineH, $text, 0, 0, 'L');
    $cx += $tw;
    $atLineStart = false;
  }
  $pdf->SetFont($fontFamily,'', $GLOBALS['BASE_FONTSIZE']);
}

/* พิกัด (มม.) */
$pos = [
  'booker_name'  => [38,  68, 70],
  'department'   => [130, 69, 70],
  'phone'        => [150, 75, 45],
  'topic'        => [55,  95, 110],
  'date_d'       => [55,  88, 12],
  'date_m'       => [275, 88, 28],
  'date_y'       => [158, 88, 18],
  'time_s'       => [105, 102, 24],
  'time_e'       => [160, 102, 24],
  'room'         => [61,  81, 70],
  'participants' => [55,  102, 45],
  'equipment'    => [23,  114, 110],
];

/* override พิกัดผ่าน ?pos=key:x,y,w;... */
if (!empty($_GET['pos'])) {
  $pairs = explode(';', $_GET['pos']);
  foreach ($pairs as $p) {
    if (strpos($p, ':') === false) continue;
    [$k,$vals] = explode(':',$p,2);
    $arr = array_map('trim', explode(',', $vals));
    if (count($arr) >= 2 && isset($pos[$k])) {
      $x = (float)$arr[0]; $y = (float)$arr[1];
      $w = isset($arr[2]) ? (float)$arr[2] : $pos[$k][2];
      $pos[$k] = [$x,$y,$w];
    }
  }
}

/* utils */
function dbg_rect($pdf,$x,$y,$w,$h,$rgb=[255,0,0]){
  if (!DBG) return;
  [$r,$g,$b] = $rgb;
  $pdf->SetDrawColor($r,$g,$b);
  $pdf->Rect($x,$y,$w,$h);
  $pdf->SetDrawColor(0,0,0);
}
/* รองรับ yShift (เลื่อนขึ้นลง) และปิด autoshrink โดยกำหนด minSize = baseSize */
function fit_text_cell($pdf,$fontFamily,$baseSize,$minSize,$x,$yCenter,$w,$text,$align='L',$boxH=6,$yShift=0){
  $size = $baseSize; // ไม่ลดขนาด (minSize เท่ากับ baseSize อยู่แล้ว)
  $pdf->SetFont($fontFamily,'',$size);
  // ไม่ทำ loop ลดขนาดอีก เพื่อให้เท่ากันทั้งเอกสาร
  $top = $yCenter - ($boxH/2) + $yShift;
  dbg_rect($pdf,$x,$top,$w,$boxH,[255,0,0]);
  $pdf->SetXY($x,$top);
  $pdf->Cell($w,$boxH,$text,0,0,$align);
}
function print_wrap($pdf,$x,$yTop,$w,$text,$lineH=5){
  dbg_rect($pdf,$x,$yTop,$w,$lineH*3,[0,120,255]);
  $pdf->SetXY($x,$yTop);
  $pdf->MultiCell($w,$lineH,$text,0,'L');
}

/* ขยับทั้งหน้า */
foreach ($pos as $k => $triple) {
  [$x,$y,$w] = $triple;
  $pos[$k] = [$x + $OX, $y + $OY, $w];
}

/* ---------- พิมพ์ข้อมูล (ใช้ขนาดฟอนต์เท่ากันทั้งหมด) ---------- */
[$x,$y,$w] = $pos['booker_name'];  fit_text_cell($pdf,$fontFamily,$BASE_FONTSIZE,$MIN_FONTSIZE,$x,$y,$w,(string)$bk['booker_name']);
[$x,$y,$w] = $pos['department'];   fit_text_cell($pdf,$fontFamily,$BASE_FONTSIZE,$MIN_FONTSIZE,$x,$y,$w,(string)$bk['department']);
[$x,$y,$w] = $pos['phone'];        fit_text_cell($pdf,$fontFamily,$BASE_FONTSIZE,$MIN_FONTSIZE,$x,$y,$w,(string)$bk['phone']);

/* หัวข้อประชุม (wrap ด้วยฟอนต์ขนาดเดียว) */
[$x,$y,$w] = $pos['topic'];
$pdf->SetFont($fontFamily,'', $f_topic);
print_wrap($pdf,$x,$y-3,$w,(string)$bk['topic'],6);
$pdf->SetFont($fontFamily,'', $BASE_FONTSIZE);

/* วัน/เดือน/ปี */
[$x,$y,$w] = $pos['date_d']; fit_text_cell($pdf,$fontFamily,$BASE_FONTSIZE,$MIN_FONTSIZE,$x,$y,$w,$dateParts['d'],'C');
$monthText = ($MON_TEXT==='num') ? $dateParts['m_num'] : $dateParts['m_word'];
[$x,$y,$w] = $pos['date_m']; fit_text_cell($pdf,$fontFamily,$BASE_FONTSIZE,$MIN_FONTSIZE,$x,$y,$w,$monthText,'C');
[$x,$y,$w] = $pos['date_y']; fit_text_cell($pdf,$fontFamily,$BASE_FONTSIZE,$MIN_FONTSIZE,$x,$y,$w,$dateParts['y'],'C');

/* เวลาเริ่ม / เวลาสิ้นสุด */
[$x,$y,$w] = $pos['time_s']; fit_text_cell($pdf,$fontFamily,$BASE_FONTSIZE,$MIN_FONTSIZE,$x,$y,$w,$timeStart,'C');
[$x,$y,$w] = $pos['time_e']; fit_text_cell($pdf,$fontFamily,$BASE_FONTSIZE,$MIN_FONTSIZE,$x,$y,$w,$timeEnd,'C');

/* ห้อง / จำนวนผู้เข้าร่วม */
[$x,$y,$w] = $pos['room'];
$roomName = (string)$bk['room_name'];
$NBSP = "\xC2\xA0";
$roomName = preg_replace('/(?<=\p{Thai})\s*(?=\d)/u', $NBSP, $roomName);
$roomName = preg_replace('/(?<=\d)\s*(?=\p{Thai})/u', $NBSP, $roomName);
fit_text_cell($pdf,$fontFamily,$f_room,$MIN_FONTSIZE,$x,$y,$w,$roomName,'L',$BH_ROOM,$DY_ROOM);

[$x,$y,$w] = $pos['participants'];
fit_text_cell($pdf,$fontFamily,$BASE_FONTSIZE,$MIN_FONTSIZE,$x,$y,$w,(string)$bk['participants']);

/* อุปกรณ์ที่ต้องการ */
[$x,$y,$w] = $pos['equipment'];
$items = parse_equipment_items($bk['equipment'] ?? '');
if ($EQ_SORT && $items) { sort($items, SORT_NATURAL | SORT_FLAG_CASE); }
$equipText = build_equipment_text($items, 'inline'); // "รายการ1, รายการ2, ..."
fit_text_cell($pdf, $fontFamily, $f_equip, $f_equip, $x, $y, $w, $equipText, 'L', 6);

/* Output — ล้าง output buffer */
$filename = 'Booking-'.$bk['id'].'.pdf';
while (ob_get_level()) { ob_end_clean(); }
$pdf->Output('I', $filename);
exit;