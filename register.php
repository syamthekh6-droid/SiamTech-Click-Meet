<?php
session_start();
require_once 'connect.php'; // ต้องมี $conn (mysqli)

$error = $success = "";
$register_ok = false; // ใช้บอกฝั่งหน้าเว็บให้โชว์ป๊อปอัพ & redirect

/** เช็กว่าตาราง/คอลัมน์มีอยู่ไหม (รองรับ schema ต่างกัน) */
function has_column(mysqli $conn, string $table, string $column): bool {
    $sql = "SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1";
    $st = $conn->prepare($sql);
    $st->bind_param("ss", $table, $column);
    $st->execute();
    return (bool)$st->get_result()->fetch_row();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $teacher_id = trim($_POST['teacher_id'] ?? "");
    $password = $_POST['password'] ?? "";
    $confirm_password = $_POST['confirm_password'] ?? "";

    // --- ตรวจความถูกต้องพื้นฐาน ---
    if ($teacher_id === "" || $password === "" || $confirm_password === "") {
        $error = "กรุณากรอกข้อมูลให้ครบทุกช่อง";
    } elseif (mb_strlen($teacher_id, 'UTF-8') > 10) {
        $error = "รหัสอาจารย์ต้องไม่เกิน 10 ตัวอักษร";
    } elseif ($password !== $confirm_password) {
        $error = "รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน";
    } else {
        // เช็ค username ซ้ำ
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $teacher_id);
        $stmt->execute();
        $stmt->store_result();
        $exists = ($stmt->num_rows > 0);
        $stmt->close();

        if ($exists) {
            $error = "รหัสอาจารย์นี้ถูกใช้แล้ว";
        } else {
            // เตรียมแฮชรหัสผ่าน
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            // เขียนลงคอลัมน์ที่มีอยู่: ใช้ password_hash ถ้ามี, ไม่งั้นใช้ password
            $use_pw_hash_col = has_column($conn, 'users', 'password_hash');

            if ($use_pw_hash_col) {
                $stmt = $conn->prepare("INSERT INTO users (username, password_hash, is_admin) VALUES (?, ?, 0)");
            } else {
                $stmt = $conn->prepare("INSERT INTO users (username, password, is_admin) VALUES (?, ?, 0)");
            }
            $stmt->bind_param("ss", $teacher_id, $hashed);

            if ($stmt->execute()) {
                $success = "สมัครสมาชิกสำเร็จ";
                $register_ok = true;
                // เคลียร์ค่า POST เพื่อกันฟอร์มค้างค่าเวลารีเฟรช
                $_POST = [];
            } else {
                $error = "เกิดข้อผิดพลาดในการบันทึกข้อมูล";
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>สมัครสมาชิกอาจารย์</title>

<!-- ฟอนต์ไทยอ่านง่าย -->
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
:root{
  --primary:#9B0000;      /* แดงหลัก */
  --primary-600:#7c0000;  /* โฮเวอร์/กด */
  --bg:#f7f7f7;
  --surface:#ffffff;
  --text:#1f2937;
  --muted:#64748b;
}
*{box-sizing:border-box}
body{
  min-height:100vh; margin:0;
  display:flex; align-items:center; justify-content:center;
  background: var(--bg);
  font-family:"Sarabun","Noto Sans Thai",system-ui,sans-serif;
  color:var(--text);
}
.auth-wrap{width:100%;max-width:460px;padding:24px;}
.auth-card{
  background:var(--surface);
  border-radius:18px;
  padding:28px;
  box-shadow:0 18px 40px rgba(155,0,0,.12);
  border:1px solid #eee;
  position:relative;
}
.auth-card::before{
  content:""; position:absolute; left:0; right:0; top:0; height:6px; border-radius:18px 18px 0 0;
  background:linear-gradient(90deg, #c01818, var(--primary));
}
.auth-title{ text-align:center; margin:6px 0 18px 0; font-weight:700; font-size:22px; color:var(--primary); }
.form-label{ font-weight:600; color:#374151; }
.form-control{
  border-radius:12px; padding:11px 12px; border:1px solid #e5e7eb; background:#fff;
}
.form-control:focus{
  border-color:var(--primary); box-shadow:0 0 0 .2rem rgba(155,0,0,.15); outline:0;
}
.alert{ border-radius:12px; }
.alert-danger{ border:1px solid #f3c2c2; }
.alert-success{ border:1px solid #d5e7d8; }
.btn-primary{
  --bs-btn-bg:var(--primary);
  --bs-btn-border-color:var(--primary);
  --bs-btn-hover-bg:var(--primary-600);
  --bs-btn-hover-border-color:var(--primary-600);
  --bs-btn-focus-shadow-rgb:155,0,0;
  border-radius:12px; padding:11px 14px; font-weight:700;
  box-shadow:0 6px 16px rgba(155,0,0,.18);
}
.btn-primary:hover{ box-shadow:0 8px 20px rgba(124,0,0,.22); }
.auth-footer{ text-align:center; margin-top:14px; color:var(--muted); }
.auth-footer a{ color:var(--primary); font-weight:700; text-decoration:none; }
.auth-footer a:hover{ text-decoration:underline; }

/* Modal กลางจอ */
.modal-overlay{
  position:fixed; inset:0; background:rgba(0,0,0,.45);
  display:none; align-items:center; justify-content:center; z-index:9999;
}
.modal-card{
  width:min(420px,92vw); background:#fff; border-radius:16px; padding:22px 22px 18px;
  box-shadow:0 20px 40px rgba(0,0,0,.25); text-align:center; border:1px solid #eee;
}
.modal-icon{
  width:64px; height:64px; margin:0 auto 10px; border-radius:50%;
  display:grid; place-items:center; background:#eaf5ee; color:#1e9c5b;
}
.modal-title{ font-size:20px; font-weight:800; color:#14532d; margin:6px 0 6px; }
.modal-text{ color:#334155; margin-bottom:14px; }
.modal-actions{ display:flex; gap:10px; justify-content:center; }
.modal-btn{
  border:none; border-radius:10px; padding:10px 14px; font-weight:700; cursor:pointer;
  background:var(--primary); color:#fff;
}
.modal-btn:hover{ background:var(--primary-600); }
</style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <h1 class="auth-title">สมัครสมาชิกอาจารย์</h1>

    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($success && !$error): ?>
      <!-- เก็บไว้เผื่อ debug แต่จะโชว์ modal แทน -->
      <div class="alert alert-success d-none" role="alert"><?= $success ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <div class="mb-3">
        <label for="teacher_id" class="form-label">รหัสอาจารย์</label>
        <!-- จำกัดความยาวฝั่งฟอร์ม -->
        <input type="text"
               class="form-control"
               id="teacher_id"
               name="teacher_id"
               maxlength="10"
               value="<?php echo htmlspecialchars($_POST['teacher_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
               required>
      </div>

      <div class="mb-3">
        <label for="password" class="form-label">รหัสผ่าน</label>
        <input type="password" class="form-control" id="password" name="password" required>
      </div>

      <div class="mb-2">
        <label for="confirm_password" class="form-label">ยืนยันรหัสผ่าน</label>
        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
      </div>

      <button type="submit" class="btn btn-primary w-100 mt-2">สมัครสมาชิก</button>
    </form>

    <div class="auth-footer">
      มีบัญชีแล้ว? <a href="login.php">เข้าสู่ระบบ</a>
    </div>
  </div>
</div>

<!-- Success Modal -->
<div id="regModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="regTitle" aria-describedby="regText">
  <div class="modal-card">
    <div class="modal-icon">
      <!-- ไอคอนติ๊กถูก -->
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none">
        <path d="M20 7L9 18l-5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    </div>
    <div id="regTitle" class="modal-title">สมัครสมาชิกสำเร็จ</div>
    <div id="regText" class="modal-text">กำลังพาไปหน้าเข้าสู่ระบบ…</div>
    <div class="modal-actions">
      <a class="modal-btn" href="login.php">ไปหน้าเข้าสู่ระบบทันที</a>
    </div>
  </div>
</div>

<script>
(function(){
  const REGISTER_OK = <?php echo $register_ok ? 'true' : 'false'; ?>;
  if (!REGISTER_OK) return;

  const modal = document.getElementById('regModal');
  modal.style.display = 'flex';

  // ป้องกันส่งฟอร์มซ้ำเมื่อรีเฟรช (ล้างพารามิเตอร์ POST จาก URL/ประวัติ)
  if (window.history && window.history.replaceState) {
    window.history.replaceState({}, document.title, location.pathname);
  }

  // เด้งไปหน้าเข้าสู่ระบบอัตโนมัติหลัง 2 วินาที
  setTimeout(function(){
    window.location.href = 'login.php';
  }, 2000);

  // ปิดด้วย ESC ก็ไปหน้า login
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape') window.location.href = 'login.php';
  });
})();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>