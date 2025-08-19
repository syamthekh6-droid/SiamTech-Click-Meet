<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>แดชบอร์ด</title>
  <link rel="stylesheet" href="style.css">
</head>
<body style="background-image: url('bg.jpg');">
  <div class="form-container">
    <h2>ยินดีต้อนรับ <?php echo htmlspecialchars($_SESSION['username']); ?></h2>
    <p>คุณได้เข้าสู่ระบบเรียบร้อยแล้ว</p>
    <a href="logout.php"><button>ออกจากระบบ</button></a>
  </div>
</body>
</html>
