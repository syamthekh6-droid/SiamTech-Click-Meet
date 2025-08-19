<?php
// create_admin.php — รันครั้งเดียวแล้วลบทิ้ง
require_once 'connect.php'; // ต้องนิยาม $conn (mysqli)

// ===== ปรับได้ตามต้องการ =====
$username      = 'admin';        // ถ้าอยากใช้ภาษาไทยให้ใส่ 'แอดมิน'
$display_name  = 'ผู้ดูแลระบบ';
$password_plain= 'Aa9604232';
$force_change  = 0;              // 1 = บังคับเปลี่ยนรหัสทันทีเมื่อเข้าสู่ระบบครั้งแรก
// ==============================

function has_column(mysqli $conn, string $table, string $column): bool {
  $sql = "SELECT 1 FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1";
  $st = $conn->prepare($sql);
  $st->bind_param("ss", $table, $column);
  $st->execute();
  return (bool)$st->get_result()->fetch_row();
}

function stmt_bind(mysqli_stmt $stmt, string $types, array &$params) {
  $refs = [];
  $refs[] = &$types;
  foreach ($params as $k => $v) { $refs[] = &$params[$k]; }
  return call_user_func_array([$stmt, 'bind_param'], $refs);
}

$has_pw_hash = has_column($conn, 'users', 'password_hash');
$has_pw_plain= has_column($conn, 'users', 'password'); // เผื่อ schema เก่า
$has_name    = has_column($conn, 'users', 'name');
$has_mcp     = has_column($conn, 'users', 'must_change_password');

if (!$has_pw_hash && !$has_pw_plain) {
  http_response_code(500);
  exit("❌ ไม่พบคอลัมน์เก็บรหัสผ่าน (password_hash หรือ password) ในตาราง users");
}

$hash = password_hash($password_plain, PASSWORD_DEFAULT);

// มี user นี้อยู่หรือยัง?
$chk = $conn->prepare("SELECT id FROM users WHERE username=?");
$chk->bind_param("s", $username);
$chk->execute();
$chk->bind_result($uid);
$exists = $chk->fetch();
$chk->close();

if ($exists) {
  // อัปเดตผู้ใช้เดิมให้เป็นแอดมิน + ตั้งรหัสใหม่
  // 1) is_admin
  $st = $conn->prepare("UPDATE users SET is_admin=1 WHERE id=?");
  $st->bind_param("i", $uid);
  $st->execute();
  $st->close();

  // 2) password
  if ($has_pw_hash) {
    $st = $conn->prepare("UPDATE users SET password_hash=? WHERE id=?");
    $st->bind_param("si", $hash, $uid);
  } else { // ใช้คอลัมน์ password (จะเก็บเป็น hash เช่นกัน)
    $st = $conn->prepare("UPDATE users SET password=? WHERE id=?");
    $st->bind_param("si", $hash, $uid);
  }
  $st->execute();
  $st->close();

  // 3) name (ถ้ามี)
  if ($has_name) {
    $st = $conn->prepare("UPDATE users SET name=? WHERE id=?");
    $st->bind_param("si", $display_name, $uid);
    $st->execute();
    $st->close();
  }

  // 4) must_change_password (ถ้ามี)
  if ($has_mcp) {
    $st = $conn->prepare("UPDATE users SET must_change_password=? WHERE id=?");
    $st->bind_param("ii", $force_change, $uid);
    $st->execute();
    $st->close();
  }

  echo "✅ อัปเดตผู้ใช้เดิมให้เป็นแอดมินแล้ว: {$username} (ID: {$uid})<br>รหัสผ่านใหม่พร้อมใช้งาน";
} else {
  // สร้างผู้ใช้ใหม่
  $cols = ['username','is_admin'];
  $vals = ['?','?'];
  $types= 'si';
  $args = [$username, 1];

  if ($has_pw_hash) { $cols[]='password_hash'; $vals[]='?'; $types.='s'; $args[]=$hash; }
  else               { $cols[]='password';      $vals[]='?'; $types.='s'; $args[]=$hash; }

  if ($has_name) { $cols[]='name'; $vals[]='?'; $types.='s'; $args[]=$display_name; }
  if ($has_mcp)  { $cols[]='must_change_password'; $vals[]='?'; $types.='i'; $args[]=$force_change; }

  $sql = "INSERT INTO users (".implode(',', $cols).") VALUES (".implode(',', $vals).")";
  $st  = $conn->prepare($sql);
  stmt_bind($st, $types, $args);
  if ($st->execute()) {
    echo "✅ สร้างแอดมินสำเร็จ: {$username} (ID: ".$st->insert_id.")";
  } else {
    http_response_code(500);
    echo "❌ สร้างผู้ใช้ล้มเหลว: ".$conn->error;
  }
  $st->close();
}

echo "<br><br>⚠️ เพื่อความปลอดภัย ให้ลบไฟล์ create_admin.php ทิ้งทันทีหลังใช้งาน";