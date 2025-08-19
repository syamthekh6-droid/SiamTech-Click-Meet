<?php
require_once 'connect.php';
header('Content-Type: application/json; charset=utf-8');

$y = isset($_GET['year']) ? max(1970, (int)$_GET['year']) : (int)date('Y');
$m = isset($_GET['month']) ? max(1, min(12, (int)$_GET['month'])) : (int)date('n');

$start = sprintf('%04d-%02d-01', $y, $m);
$end   = date('Y-m-t', strtotime($start));

$sql = "SELECT holiday_date, name, is_recurring
        FROM holidays
        WHERE (holiday_date BETWEEN ? AND ?)
           OR (is_recurring = 1 AND MONTH(holiday_date) = ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssi", $start, $end, $m);
$stmt->execute();
$res = $stmt->get_result();

$byDate = [];
while ($r = $res->fetch_assoc()) {
    $src = $r['holiday_date'];
    if ((int)$r['is_recurring'] === 1) {
        $mm = (int)date('m', strtotime($src));
        $dd = (int)date('d', strtotime($src));
        $d  = sprintf('%04d-%02d-%02d', $y, $mm, $dd);
    } else {
        $d = $src;
    }
    $byDate[$d] = ['date'=>$d, 'name'=>$r['name']];
}

echo json_encode(array_values($byDate), JSON_UNESCAPED_UNICODE);
