<?php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
  header('Location: login.php'); exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
if ($action === 'delete_holiday') {
  $id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
  if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM holidays WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header('Location: admin_holidays.php?msg=deleted'); exit;
  }
  header('Location: admin_holidays.php?msg=invalid'); exit;
}

// กรณี action ไม่ตรง
header('Location: admin_holidays.php'); exit;