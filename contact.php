<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>ติดต่อเรา</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body {
      font-family: 'Sarabun', sans-serif;
      background-color: #ffffffff;
      margin: 0;
    }
    .container {
      max-width: 900px;
      margin: 40px auto;
      padding: 30px;
      background-color: white;
      border-radius: 12px;
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
    }
    h2 {
      text-align: center;
      color: #990000;
      margin-bottom: 30px;
    }
    .info {
      font-size: 16px;
      line-height: 1.8;
      margin-bottom: 30px;
    }
    .map {
      text-align: center;
    }
    iframe {
      width: 100%;
      height: 400px;
      border: none;
      border-radius: 10px;
    }
  </style>
</head>
<body>

<div class="topbar">
    <h1>📍 SIAMTECH</h1>
    <div class="welcome">
      ยินดีต้อนรับ | <a href="login.php" style="color: white;">ออกจากระบบ</a>
    </div>
  </div>

<div class="navbar">
    <a href="index.php">หน้าแรก</a>
    <a href="booking.php">จองห้องประชุม</a>
    <a href="calendar.php">ปฏิทิน</a>
    <a href="status.php">สถานะการจอง</a>
    <a href="contact.php">ติดต่อเรา</a>
  </div>

<div class="container">
  <h2>ติดต่อเรา</h2>
  <div class="info">
    <p><strong>สถานที่:</strong> วิทยาลัยเทคโนโลยีสยาม (สยามเทค)</p>
    <p><strong>ที่อยู่:</strong> 46 ถนนเจริญนคร แขวงบางลำภูล่าง เขตคลองสาน กรุงเทพฯ 10600</p>
    <p><strong>โทร:</strong> 02-123-4567</p>
    <p><strong>อีเมล:</strong> info@siamtech.ac.th</p>
  </div>
  <div class="map">
    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d247863.8355438048!2d100.23405708707388!3d13.906572431368996!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x30e299a574dd9883%3A0x857949872babed92!2z4Lin4Li04LiX4Lii4Liy4Lil4Lix4Lii4LmA4LiX4LiE4LmC4LiZ4LmC4Lil4Lii4Li14Liq4Lii4Liy4LihKOC4quC4ouC4suC4oeC5gOC4l-C4hCkg4Lib4Lin4LiKLi3guJvguKfguKou!5e0!3m2!1sth!2sth!4v1753790977984!5m2!1sth!2sth" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
  </div>
</div>

</body>
</html>