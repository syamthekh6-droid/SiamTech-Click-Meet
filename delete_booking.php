<?php
// delete_booking.php
session_start();
require_once 'connect.php';

// ต้องล็อกอิน
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$me_id = (int)$_SESSION['user_id'];

$user_id  = (int)$_SESSION['user_id'];
$is_admin = !empty($_SESSION['is_admin']) ? 1 : 0;

// รับค่า id และหน้าที่จะย้อนกลับ
$id   = isset($_GET['id'])   ? (int)$_GET['id']   : 0;
$from = isset($_GET['from']) ? basename($_GET['from']) : 'status.php'; // ป้องกัน path แปลก

if ($id <= 0) {
  header("Location: {$from}?msg=invalid"); exit;
}

// ถ้าเป็นแอดมิน ลบได้ทุกแถว
if ($is_admin) {
  $sql  = "DELETE FROM bookings WHERE id = ? LIMIT 1";
  $stmt = $conn->prepare($sql);
  if (!$stmt) { header("Location: {$from}?msg=errprep"); exit; }
  $stmt->bind_param("i", $id);

// ถ้าเป็นผู้ใช้ธรรมดา ลบได้เฉพาะรายการของตัวเอง
} else {
  $sql  = "DELETE FROM bookings WHERE id = ? AND user_id = ? LIMIT 1";
  $stmt = $conn->prepare($sql);
  if (!$stmt) { header("Location: {$from}?msg=errprep"); exit; }
  $stmt->bind_param("ii", $id, $user_id);
}

if (!$stmt->execute()) {
  $stmt->close();
  header("Location: {$from}?msg=error"); exit;
}

$affected = $stmt->affected_rows;
$stmt->close();

// ถ้าลบไม่เจอแถว อาจเพราะไม่ใช่ของตัวเองหรือ id ไม่มีอยู่
if ($affected < 1) {
  header("Location: {$from}?msg=notfound"); exit;
}

header("Location: {$from}?msg=deleted"); 
exit;