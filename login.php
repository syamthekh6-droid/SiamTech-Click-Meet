<?php
session_start();
require_once 'connect.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    // ดึงข้อมูลจากฐานข้อมูล
    $sql = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $row = $result->fetch_assoc()) {
        $ok = false;

        // 1) ใช้ password_hash เป็นหลัก
        if (!empty($row['password_hash']) && password_verify($password, $row['password_hash'])) {
            $ok = true;

            // อัปเดตเป็นแฮชใหม่หากจำเป็น (กรณีอัลกอริทึม/ค่าเริ่มต้นเปลี่ยน)
            if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $upd = $conn->prepare("UPDATE users SET password_hash=? WHERE id=?");
                $uid = (int)$row['id'];
                $upd->bind_param("si", $newHash, $uid);
                $upd->execute();
            }

        // 2) รองรับ schema เก่า: เก็บรหัสไว้ในคอลัมน์ password (ตัวอักษรล้วน)
        } elseif (isset($row['password']) && $row['password'] !== null && hash_equals((string)$row['password'], $password)) {
            $ok = true;

            // ย้ายไปเก็บเป็น hash แล้วล้างค่ารหัสเดิม
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $conn->prepare("UPDATE users SET password_hash=?, password=NULL WHERE id=?");
            $uid = (int)$row['id'];
            $upd->bind_param("si", $newHash, $uid);
            $upd->execute();
        }

        if ($ok) {
            // ป้องกัน session fixation
            session_regenerate_id(true);

            $_SESSION['user_id']  = (int)$row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['is_admin'] = (int)$row['is_admin'];

            // ถ้ามีคอลัมน์ must_change_password และถูกบังคับให้เปลี่ยน
            if (isset($row['must_change_password']) && (int)$row['must_change_password'] === 1) {
                header("Location: account_password.php?force=1");
                exit();
            }

            // ส่งต่อหน้าตามสิทธิ์
            if ((int)$row['is_admin'] === 1) {
                header("Location: admin.php");
                exit();
            } else {
                header("Location: index.php");
                exit();
            }
        } else {
            $error = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
        }
    } else {
        $error = "ไม่พบชื่อผู้ใช้นี้";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>เข้าสู่ระบบ | ระบบจองห้องประชุม</title>
  <link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">
  <style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Kanit', sans-serif; }
    body {
      background:url('siamtech-bg.jpg') no-repeat center center fixed;
      background-size:cover; display:flex; justify-content:center; align-items:center; height:100vh;
    }
    .login-container {
      background:rgba(255,255,255,0.97); padding:40px; width:400px; border-radius:16px;
      box-shadow:0 10px 30px rgba(0,0,0,.25); backdrop-filter:blur(4px); border-top:6px solid #9B0000;
    }
    .login-container h2 { text-align:center; margin-bottom:25px; color:#9B0000; }
    .form-group { margin-bottom:20px; }
    .form-group label { display:block; margin-bottom:6px; font-weight:bold; color:#333; }
    .form-group input {
      width:100%; padding:12px; border:1px solid #ccc; border-radius:10px; font-size:15px; transition:.3s;
    }
    .form-group input:focus { border-color:#9B0000; outline:none; background-color:#fffbea; }
    .btn-login {
      width:100%; padding:12px; background-color:#9B0000; color:#fff; border:none; border-radius:10px; font-size:16px;
      cursor:pointer; transition:background-color .3s;
    }
    .btn-login:hover { background-color:#7c0000; }
    .footer { margin-top:15px; text-align:center; font-size:14px; }
    .footer a { color:#9B0000; text-decoration:none; font-weight:bold; }
    .footer a:hover { text-decoration:underline; }
    .error {
      background:#fdecea; color:#d93025; border:1px solid #f5c2c7; padding:10px 12px; border-radius:10px; margin-bottom:14px;
    }
  </style>
</head>
<body>

  <div class="login-container">
    <h2>เข้าสู่ระบบ</h2>

    <?php if (!empty($error)): ?>
      <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form action="login.php" method="post" autocomplete="off">
      <div class="form-group">
        <label for="username">ชื่อผู้ใช้</label>
        <input type="text" id="username" name="username" placeholder="ชื่อผู้ใช้ หรือ รหัสอาจารย์" required>
      </div>

      <div class="form-group">
        <label for="password">รหัสผ่าน</label>
        <input type="password" id="password" name="password" placeholder="รหัสผ่าน" required>
      </div>

      <button type="submit" class="btn-login">เข้าสู่ระบบ</button>
    </form>

    <div class="footer">
      ยังไม่มีบัญชี? <a href="register.php">สมัครสมาชิก</a>
    </div>
  </div>

</body>
</html>