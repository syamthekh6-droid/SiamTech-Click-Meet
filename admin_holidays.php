<?php
session_start();
require_once 'connect.php';

// ---- ตรวจสิทธิ์ล็อกอิน/แอดมิน ----
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$me_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("SELECT is_admin, COALESCE(name, username) AS display_name FROM users WHERE id=?");
$stmt->bind_param("i", $me_id);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();
if (!$me || (int)$me['is_admin'] !== 1) { http_response_code(403); echo "Forbidden"; exit; }
$me_name = $me['display_name'] ?? '';

$msg = ""; // สำหรับแจ้ง error กรอกฟอร์มไม่ครบ/DB error

// เพิ่มวันหยุด
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '') === 'create') {
    $holiday_date  = $_POST['holiday_date'] ?? '';
    $name          = trim($_POST['name'] ?? '');
    $is_recurring  = !empty($_POST['is_recurring']) ? 1 : 0;

    if ($holiday_date === '' || $name === '') {
        $msg = "กรุณากรอกวันที่และชื่อวันหยุด";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO holidays (holiday_date, name, is_recurring)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE name = VALUES(name), is_recurring = VALUES(is_recurring)
        ");
        if (!$stmt) {
            $msg = "เกิดข้อผิดพลาด: ".$conn->error;
        } else {
            $stmt->bind_param("ssi", $holiday_date, $name, $is_recurring);
            if ($stmt->execute()) {
                // สำเร็จ -> เด้งกลับพร้อม popup
                header("Location: admin_holidays.php?msg=added");
                exit;
            } else {
                $msg = "บันทึกไม่สำเร็จ: ".$stmt->error;
            }
            $stmt->close();
        }
    }
}

// ลบวันหยุด
if (isset($_GET['del'])) {
    $id = (int)$_GET['del'];
    $del = $conn->prepare("DELETE FROM holidays WHERE id=?");
    if ($del) {
        $del->bind_param("i", $id);
        if ($del->execute() && $del->affected_rows > 0) {
            header("Location: admin_holidays.php?msg=deleted");
            exit;
        } else {
            // ลบไม่สำเร็จหรือไม่พบรายการ -> ยังอยู่หน้าเดิม แล้วโชว์ alert ปกติ
            $msg = "ลบไม่สำเร็จ หรือไม่พบรายการ";
        }
        $del->close();
    } else {
        $msg = "เกิดข้อผิดพลาด: ".$conn->error;
    }
}

// โหลดรายการวันหยุด
$res = $conn->query("
    SELECT id, holiday_date, name, is_recurring
    FROM holidays
    ORDER BY MONTH(holiday_date), DAY(holiday_date), holiday_date
");

// รับข้อความ popup จาก ?msg=
$popupKey = $_GET['msg'] ?? '';
$popupMessages = [
    'added'   => 'เพิ่มวันหยุดเรียบร้อยแล้ว',
    'deleted' => 'ลบวันหยุดเรียบร้อยแล้ว',
];
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>จัดการวันหยุด</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  .admin-menu{display:flex;gap:12px;align-items:center;padding:10px 14px;background:#222;color:#fff;margin-bottom:14px;border-radius:10px}
  .admin-menu a{color:#fff;text-decoration:none;padding:6px 10px;border-radius:8px}
  .admin-menu a:hover{background:rgba(255,255,255,.12)}

  /* Popup กลางจอ */
  .popup-overlay{
    position:fixed; inset:0; background:rgba(0,0,0,.45);
    display:flex; align-items:center; justify-content:center;
    z-index:9999; backdrop-filter:saturate(120%) blur(1px);
    animation: fadeIn .15s ease-out both;
  }
  @keyframes fadeIn{ from{opacity:0} to{opacity:1} }

  .popup-content{
    width:min(460px,92vw);
    background:#fff; border-radius:14px; padding:20px 22px;
    box-shadow:0 10px 30px rgba(0,0,0,.25);
    text-align:center; transform:translateY(-6px);
    animation: pop .18s ease-out both;
  }
  @keyframes pop{ from{transform:translateY(-10px); opacity:.9} to{transform:translateY(0); opacity:1} }

  .popup-title{ font-weight:800; font-size:20px; margin-bottom:8px; color:#222; }
  .popup-text{ font-size:16px; margin-bottom:14px; }
  .popup-btn{
    border:none; border-radius:8px; padding:8px 18px; cursor:pointer;
    background:#0f9d58; color:#fff; font-weight:700; font-size:14px;
  }
  .popup-btn:hover{ filter:brightness(.95); }
</style>
</head>
<body class="bg-light">

<div class="admin-menu">
  <strong>Admin</strong>
  <a href="admin.php">การจอง</a>
  <a href="admin_calendar.php">ปฎิทิน</a>
  <a href="admin_holidays.php">วันหยุด</a>
  <a href="admin_users.php">ผู้ใช้</a>
  <span style="margin-left:auto"></span>
  <a href="login.php">ออกจากระบบ</a>
</div>

<div class="container py-4" style="max-width:900px">
  <h3 class="mb-3">จัดการวันหยุด</h3>

  <?php if($msg): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <div class="card mb-4">
    <div class="card-body">
      <form method="post" class="row g-3">
        <input type="hidden" name="action" value="create">
        <div class="col-md-3">
          <label class="form-label">วันที่</label>
          <input type="date" class="form-control" name="holiday_date" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">ชื่อวันหยุด</label>
          <input type="text" class="form-control" name="name" placeholder="เช่น วันปีใหม่" required>
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="is_recurring" name="is_recurring">
            <label class="form-check-label" for="is_recurring">วนทุกปี</label>
          </div>
        </div>
        <div class="col-md-1 d-flex align-items-end">
          <button class="btn btn-primary w-100">เพิ่ม</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-body table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>วันที่</th><th>ชื่อวันหยุด</th><th>วนทุกปี</th><th class="text-end">จัดการ</th></tr></thead>
        <tbody>
          <?php while($row=$res->fetch_assoc()): ?>
          <tr>
            <td><?= (int)$row['id'] ?></td>
            <td><?= htmlspecialchars($row['holiday_date']) ?></td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= $row['is_recurring'] ? 'ใช่' : 'ไม่' ?></td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-danger"
                 href="?del=<?= (int)$row['id'] ?>"
                 onclick="return confirm('ลบวันหยุดนี้?')">ลบ</a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if (isset($popupMessages[$popupKey])): ?>
  <!-- Popup กลางจอ -->
  <div id="popup" class="popup-overlay" role="dialog" aria-modal="true">
    <div class="popup-content">
      <div class="popup-title">แจ้งเตือน</div>
      <div class="popup-text"><?= htmlspecialchars($popupMessages[$popupKey]) ?></div>
      <button type="button" class="popup-btn" onclick="closePopup()">ตกลง</button>
    </div>
  </div>
  <script>
    function closePopup(){
      const el = document.getElementById('popup');
      if (el) el.style.display = 'none';
      // ล้าง ?msg= ออกจาก URL
      const url = new URL(window.location);
      url.searchParams.delete('msg');
      history.replaceState({}, '', url);
    }
    // ปิดด้วย ESC / คลิกพื้นหลัง
    document.addEventListener('keydown', e => { if(e.key === 'Escape') closePopup(); });
    document.addEventListener('click', e => {
      const overlay = document.getElementById('popup');
      if (overlay && e.target === overlay) closePopup();
    });
    // ถ้าอยากให้ปิดเองอัตโนมัติหลัง 2 วินาที ให้ปลดคอมเมนต์
    // setTimeout(closePopup, 2000);
  </script>
<?php endif; ?>

</body>
</html>