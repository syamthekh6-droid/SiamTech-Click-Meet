<?php 
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

/* รองรับทั้งแฟลชจาก session และพารามิเตอร์ ?msg= */
$flash = $_SESSION['flash_msg'] ?? '';
unset($_SESSION['flash_msg']);
$getMsg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>จองห้องประชุม</title>
  <link rel="stylesheet" href="style.css">
 <style>
  :root{
    --brand:#990000; --ink:#1d1d1f; --muted:#6b7280; --line:#e6e6e6;
    --card:#ffffff; --bg:#f3f4f6;

    /* === knobs สำหรับระยะห่าง/ขนาด === */
    --card-w: 980px;
    --card-pad: 90px;
    --gap-col: 70px;
    --gap-row: 20px;
    --label-mb: 10px;
    --input-h: 42px;
    --icon-pad-left: 40px;
  }

  body{
    font-family:'Sarabun',system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;
    background:var(--bg); color:var(--ink); margin:0;
  }
  .topbar{display:flex;align-items:center;justify-content:space-between;
    padding:10px 20px;background-color:var(--brand);color:#fff}
  .topbar img{height:50px;margin-right:10px}

  /* การ์ดฟอร์ม */
  .card{
    width:min(var(--card-w),92vw); margin:39px auto 50px; background:var(--card);
    border:1px solid #eee; border-radius:19px; box-shadow:0 12px 37px rgba(0,0,0,.07);
    padding:var(--card-pad);
  }
  .card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
  .title{font-size:22px;font-weight:800;color:var(--brand);letter-spacing:.2px;margin:0}
  .subtitle{font-size:13px;color:var(--muted)}

  /* เลย์เอาต์ฟิลด์ */
  .grid-2{display:grid;grid-template-columns:1fr 1fr;gap:var(--gap-col)}
  .grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:var(--gap-col)}
  @media (max-width:780px){
    .grid-2,.grid-3{grid-template-columns:1fr; gap:18px}
    .card{padding:24px}
  }

  .field{margin-top:var(--gap-row)}
  label{display:flex;align-items:center;gap:6px;font-weight:700;font-size:14px;
    margin-bottom:var(--label-mb);color:#374151}
  .req{color:var(--brand)}

  /* อินพุตแบบมีไอคอนนำหน้า */
  .input-wrap{position:relative}
  .input-wrap .icon{
    position:absolute; left:10px; top:50%; transform:translateY(-50%); opacity:.75; pointer-events:none;
  }
  .input-wrap input[type="text"],
  .input-wrap input[type="number"],
  .input-wrap textarea,
  .input-wrap select,
  .date-display{
    width:100%; background:#fff; border:1px solid var(--line); border-radius:12px; height:var(--input-h);
    padding:10px 1px 10px var(--icon-pad-left); font-size:15px; outline:none;
    transition:box-shadow .18s ease,border-color .18s ease;
  }
  .input-wrap textarea{
    min-height:140px; height:auto; padding-left:var(--icon-pad-left); line-height:1.45; resize:vertical;
  }
  .input-wrap input:focus,
  .input-wrap select:focus,
  .input-wrap textarea:focus,
  .date-display:focus{border-color:#e1b4b4;box-shadow:0 0 0 4px rgba(153,0,0,.08)}
  .hint{margin-top:8px;font-size:12px;color:var(--muted)}

  .actions{margin-top:calc(var(--gap-row) + 8px)}
  .btn-primary{
    width:100%; padding:14px 18px; border:none; border-radius:12px; background:var(--brand);
    color:#fff; font-weight:800; letter-spacing:.3px; cursor:pointer;
  }
  .btn-primary:hover{filter:brightness(1.05)}
  .btn-primary:active{transform:scale(.99)}

  /* Popup */
  .popup-overlay{position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,.45);
    display:none; align-items:center; justify-content:center; backdrop-filter:saturate(120%) blur(1px)}
  .popup-content{width:min(480px,92vw); background:#fff; border-radius:14px; padding:20px 22px;
    text-align:center; box-shadow:0 10px 30px rgba(0,0,0,.25)}
  .popup-title{font-weight:800; font-size:20px; margin-bottom:8px; color:#222}
  .popup-text{font-size:16px; margin-bottom:14px}
  .popup-btn{border:none; border-radius:8px; padding:8px 18px; cursor:pointer; background:#b30000; color:#fff; font-weight:700; font-size:14px}
  .popup-btn:hover{filter:brightness(.95)}

  /* Datepicker */
  .date-field{ position:relative }
  .date-display{
    cursor:pointer;
    background:#fff url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"><path fill="%23990000" d="M7 10h5v5H7z"/><path fill="%23990000" d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2m0 15H5V9h14z"/></svg>')
    no-repeat right 12px center;
    background-size:18px;
    padding-left:var(--icon-pad-left);
  }
  .datepicker{position:absolute; z-index:1000; left:0; right:0; top:calc(100% + 6px); background:#fff; border:1px solid #ddd; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,.15); padding:10px; overflow:hidden}
  .dp-head{display:flex; align-items:center; justify-content:space-between; padding:6px 4px 10px}
  .dp-title{ font-weight:800; color:#222 }
  .dp-nav{ display:flex; gap:6px }
  .dp-btn{ border:1px solid #e8d2d2; background:#fff; border-radius:8px; padding:6px 10px; cursor:pointer; font-weight:800; color:var(--brand) }
  .dp-btn:hover{ background:#fff5f5; border-color:#e3baba }
  .dp-btn:focus{ outline:2px solid #99000055; outline-offset:2px }
  .dp-grid{ display:grid; grid-template-columns:repeat(7,1fr); gap:4px; padding:4px 0 6px }
  .dp-dow{ text-align:center; font-weight:700; font-size:12px; color:var(--brand); padding:6px 0 }
  .dp-day{ text-align:center; border-radius:10px; padding:8px 0; cursor:pointer; user-select:none; background:#fff; border:1px solid #eee }
  .dp-day:hover{ box-shadow: inset 0 0 0 1px #99000022 }
  .dp-day.blank{ visibility:hidden; pointer-events:none }
  .dp-day.today{ outline:2px solid #99000044 }
  .dp-day.selected{ background:var(--brand); color:#fff; border-color:var(--brand) }
  .dp-day.disabled{ color:#aaa; background:#f7f7f7; cursor:not-allowed; border-color:#eee }
  .dp-day.holiday{ color:#c00000; background:#ffefef; border-color:#ffc9c9 }
</style>
</head>
<body>
  <div class="topbar">
    <div style="display:flex;align-items:center;">
      <img src="logo (1).png" alt="SIAMTECH Logo"><h1 style="margin:0;">SIAMTECH</h1>
    </div>
    <div class="welcome">
      ยินดีต้อนรับ | <a href="login.php" style="color: white;">ออกจากระบบ</a>
    </div>
  </div>

  <div class="navbar">
    <a href="index.php">หน้าแรก</a>
    <a href="booking.php" class="active">จองห้องประชุม</a>
    <a href="calendar.php">ปฏิทิน</a>
    <a href="status.php">สถานะการจอง</a>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="title">จองห้องประชุม</h2>
      <div class="subtitle">กรอกข้อมูลให้ครบถ้วนเพื่อความถูกต้องในการอนุมัติ</div>
    </div>

    <form action="submit_booking.php" method="post" id="bookingForm" novalidate>
      <!-- วันที่ -->
      <div class="field">
        <label for="date_display">วันที่ <span class="req">*</span></label>
        <div class="date-field input-wrap">
          <span class="icon" aria-hidden="true">📅</span>
          <input type="text" id="date_display" class="date-display" placeholder="เลือกวันที่" readonly required>
          <input type="hidden" id="date" name="date">
          <div id="datepicker" class="datepicker" hidden></div>
        </div>
        <div id="holidayHint" class="hint" style="display:none;color:#c00000;font-weight:700;">วันนี้เป็นวันหยุด ไม่สามารถจองได้</div>
      </div>

      <!-- เวลาเริ่ม/สิ้นสุด -->
      <div class="grid-2">
        <div class="field">
          <label for="start_time">เวลาเริ่มต้น <span class="req">*</span></label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true">🕒</span>
            <select id="start_time" name="start_time" required>
              <option value="">--เลือกเวลา--</option>
              <option value="08:00">08:00</option><option value="09:00">09:00</option>
              <option value="10:00">10:00</option><option value="11:00">11:00</option>
              <option value="12:00">12:00</option><option value="13:00">13:00</option>
              <option value="14:00">14:00</option><option value="15:00">15:00</option>
            </select>
          </div>
        </div>
        <div class="field">
          <label for="end_time">เวลาสิ้นสุด <span class="req">*</span></label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true">🕔</span>
            <select id="end_time" name="end_time" required>
              <option value="">--เลือกเวลา--</option>
              <option value="09:00">09:00</option><option value="10:00">10:00</option>
              <option value="11:00">11:00</option><option value="12:00">12:00</option>
              <option value="13:00">13:00</option><option value="14:00">14:00</option>
              <option value="15:00">15:00</option>
            </select>
          </div>
        </div>
      </div>

      <input type="hidden" name="room_name" value="ห้องประชุมชั้น 4">

      <!-- ชื่อ/แผนก/โทร -->
      <div class="grid-3">
        <div class="field">
          <label for="booker_name">ชื่อผู้จอง <span class="req">*</span></label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true">👤</span>
            <input type="text" id="booker_name" name="booker_name"
                   value="<?php echo htmlspecialchars($_SESSION['display_name'] ?? ''); ?>"
                   placeholder="ชื่อ-สกุลผู้จอง" required>
          </div>
        </div>
        <div class="field">
          <label for="department">แผนก <span class="req">*</span></label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true">🏢</span>
            <input type="text" id="department" name="department" placeholder="ชื่อแผนก" required>
          </div>
        </div>
        <div class="field">
          <label for="phone">เบอร์โทร <span class="req">*</span></label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true">📞</span>
            <input type="text" id="phone" name="phone" inputmode="tel" placeholder="0xx-xxx-xxxx" pattern="0[0-9]{2}-[0-9]{3}-[0-9]{4}" required>
          </div>
          <div class="hint">ระบบจะเว้นวรรคให้อัตโนมัติเป็นรูปแบบ 0xx-xxx-xxxx</div>
        </div>
      </div>

      <!-- หัวข้อ/ผู้เข้าร่วม -->
      <div class="grid-2">
        <div class="field">
          <label for="topic">หัวข้อประชุม <span class="req">*</span></label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true">📝</span>
            <input type="text" id="topic" name="topic" placeholder="เช่น ประชุมโครงการ A" required>
          </div>
        </div>
        <div class="field">
          <label for="participants">จำนวนผู้เข้าร่วม <span class="req">*</span></label>
          <div class="input-wrap">
            <span class="icon" aria-hidden="true">👥</span>
            <input type="number" id="participants" name="participants" min="1" max="260" inputmode="numeric" placeholder="1–260" required>
          </div>
          <div class="hint">สูงสุด 260 คน</div>
        </div>
      </div>

      <!-- อุปกรณ์ (บรรทัดเดียว) -->
      <div class="field">
        <label for="equipment">อุปกรณ์ที่ต้องการ</label>
        <div class="input-wrap">
          <span class="icon" aria-hidden="true">🧰</span>
          <input type="text" id="equipment" name="equipment"
                 placeholder="เช่น โปรเจคเตอร์, ไมโครโฟน" maxlength="255">
        </div>
        <div class="hint">พิมพ์บรรทัดเดียว แยกหลายรายการด้วยเครื่องหมายจุลภาค (,)</div>
      </div>

      <div class="actions">
        <button type="submit" class="btn-primary">บันทึกการจอง</button>
      </div>
    </form>
  </div>

  <!-- Popup -->
  <div id="popup" class="popup-overlay" role="dialog" aria-modal="true" aria-labelledby="popup-title">
    <div class="popup-content">
      <div id="popup-title" class="popup-title">แจ้งเตือน</div>
      <div id="popup-text" class="popup-text"></div>
      <button type="button" class="popup-btn" onclick="closePopup()">ตกลง</button>
    </div>
  </div>

  <script src="holidays.js"></script>
  <script>
    // Popup
    function openPopup(text){ document.getElementById('popup-text').textContent = text; document.getElementById('popup').style.display = 'flex'; }
    function closePopup(){ document.getElementById('popup').style.display = 'none'; }

    // Flash & ?msg
    (function(){
      const sessionFlash = <?php echo json_encode($flash); ?>;
      const urlMsg = <?php echo json_encode($getMsg); ?>;
      const key = sessionFlash || urlMsg;
      const messages = {
        success:'จองห้องประชุมเรียบร้อยแล้ว',
        error:'เกิดข้อผิดพลาดในการจอง กรุณาลองใหม่',
        holiday:'วันนี้เป็นวันหยุด ไม่สามารถจองได้',
        conflict:'ช่วงเวลานี้ถูกจองแล้ว',
        too_many:'จำกัดผู้เข้าร่วมไม่เกิน 260 คน'
      };
      if (key && messages[key]) {
        openPopup(messages[key]);
        const url = new URL(location.href);
        if (url.searchParams.has('msg')) { url.searchParams.delete('msg'); history.replaceState({}, '', url); }
      }
    })();

    // ฟอร์แมตเบอร์โทร + ตรวจค่าฝั่ง client
    (function(){
      const MAX = 260;
      const p = document.getElementById('participants');
      const phone = document.getElementById('phone');
      const form = document.getElementById('bookingForm');

      function fmtPhone(v){
        const d = (v||'').replace(/\D/g,'').slice(0,10);
        if (d.length <= 3) return d;
        if (d.length <= 6) return d.slice(0,3)+'-'+d.slice(3);
        return d.slice(0,3)+'-'+d.slice(3,6)+'-'+d.slice(6);
      }
      phone.addEventListener('input', ()=>{ phone.value = fmtPhone(phone.value); });

      p.addEventListener('input', () => p.setCustomValidity( (p.value && +p.value>MAX) ? 'จำนวนผู้เข้าร่วมสูงสุด 260 คน' : '' ));

      function timeOk(){
        const s = document.getElementById('start_time').value || '';
        const e = document.getElementById('end_time').value || '';
        return !s || !e || e > s;
      }

      form.addEventListener('submit', (e) => {
        const val = Number(p.value);
        if (Number.isNaN(val) || val < 1){ e.preventDefault(); openPopup('กรุณากรอกจำนวนผู้เข้าร่วมให้ถูกต้อง'); return; }
        if (val > MAX){ e.preventDefault(); openPopup('จำกัดผู้เข้าร่วมไม่เกิน 260 คน'); return; }
        if (!document.getElementById('date').value){ e.preventDefault(); openPopup('กรุณาเลือกวันที่'); return; }
        if (!timeOk()){ e.preventDefault(); openPopup('เวลาสิ้นสุดต้องมากกว่าเวลาเริ่มต้น'); }
      });
      document.getElementById('end_time').addEventListener('change', ()=>{ if(!timeOk()) openPopup('เวลาสิ้นสุดต้องมากกว่าเวลาเริ่มต้น'); });
    })();

    /* === อุปกรณ์: บรรทัดเดียว — กัน Enter และรวมหลายบรรทัดเป็นคอมมา === */
    (function(){
      const eq = document.getElementById('equipment');
      if (!eq) return;

      function sanitize(v){
        return (v || '')
          .replace(/[\r\n]+/g, ', ')     // แทนขึ้นบรรทัดใหม่เป็นจุลภาค
          .replace(/\s*,\s*/g, ', ')     // จัดช่องว่างรอบคอมมา
          .replace(/(^,\s*|\s*,\s*$)/g, '') // ตัดคอมมาต้น/ท้าย
          .replace(/\s{2,}/g, ' ');      // ลดช่องว่างซ้ำ
      }

      // กันการกด Enter
      eq.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });

      // จัดรูปแบบระหว่างพิมพ์
      eq.addEventListener('input', () => {
        const s = sanitize(eq.value);
        if (eq.value !== s) {
          const end = s.length;
          eq.value = s;
          eq.setSelectionRange(end, end);
        }
      });

      // จัดรูปแบบตอน paste
      eq.addEventListener('paste', e => {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData).getData('text') || '';
        const s = sanitize(text);
        document.execCommand('insertText', false, s);
      });
    })();

    /* ===== Datepicker (วันหยุดคลิกไม่ได้) ===== */
    (function(){
      const elDisp = document.getElementById('date_display');
      const elIso  = document.getElementById('date');
      const panel  = document.getElementById('datepicker');
      const hint   = document.getElementById('holidayHint');
      if (!elDisp || !elIso || !panel) return;

      const thMonths = ['มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
      const thDOW    = ['จ','อ','พ','พฤ','ศ','ส','อา'];

      let view = new Date(), selected = null;
      const pad = n => String(n).padStart(2,'0');
      const iso = d => `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}`;
      const toThai = d => `${d.getDate()} ${thMonths[d.getMonth()]} ${d.getFullYear()+543}`;

      function open(){ panel.hidden = false; document.addEventListener('click', outside, { once:true }); }
      function close(){ panel.hidden = true; }
      function toggle(){ panel.hidden ? open() : close(); }
      function outside(e){ if (!panel.contains(e.target) && e.target !== elDisp) close(); }

      async function render(){
        panel.innerHTML = '';
        const y = view.getFullYear(), m = view.getMonth();
        const hols = (await Holidays.fetchHolidays(y, m+1)) || [];
        const holSet = new Set(hols.map(h => h.date));

        const head = document.createElement('div'); head.className='dp-head';
        const title = document.createElement('div'); title.className='dp-title'; title.textContent = `${thMonths[m]} ${y+543}`;
        const nav = document.createElement('div'); nav.className='dp-nav';
        const prev = document.createElement('button'); prev.type='button'; prev.className='dp-btn'; prev.textContent='◀';
        const next = document.createElement('button'); next.type='button'; next.className='dp-btn'; next.textContent='▶';
        prev.onclick = ()=>{ view = new Date(y, m-1, 1); render(); };
        next.onclick = ()=>{ view = new Date(y, m+1, 1); render(); };
        nav.append(prev,next); head.append(title,nav); panel.append(head);

        const grid = document.createElement('div'); grid.className='dp-grid';
        thDOW.forEach(s=>{ const c=document.createElement('div'); c.className='dp-dow'; c.textContent=s; grid.append(c); });

        const first = new Date(y, m, 1), lastDay = new Date(y, m+1, 0).getDate();
        let startIdx = (first.getDay() + 6) % 7; // เริ่มจันทร์
        for(let i=0;i<startIdx;i++){ const blank=document.createElement('div'); blank.className='dp-day blank'; grid.append(blank); }

        const todayIso = iso(new Date());
        for(let d=1; d<=lastDay; d++){
          const cell = document.createElement('div'); cell.className='dp-day'; cell.textContent=d;
          const cur = new Date(y, m, d), curIso = iso(cur);

          if (curIso === todayIso) cell.classList.add('today');
          if (selected && iso(selected) === curIso) cell.classList.add('selected');

          if (holSet.has(curIso)){
            cell.classList.add('holiday','disabled'); cell.title='วันหยุด';
            cell.onclick = ()=> openPopup('วันนี้เป็นวันหยุด ไม่สามารถจองได้');
          }else{
            cell.onclick = ()=>{
              selected = cur; elIso.value = curIso; elDisp.value = toThai(cur);
              if (hint) hint.style.display='none'; close(); render();
            };
          }
          grid.append(cell);
        }
        panel.append(grid);
      }

      elDisp.addEventListener('click', ()=>{
        toggle();
        if (elIso.value){ const [yy,mm]=elIso.value.split('-').map(Number); view=new Date(yy,mm-1,1); selected=new Date(elIso.value); }
        render();
      });

      if (elIso.value){ const d=new Date(elIso.value); if(!isNaN(d)) elDisp.value=toThai(d); }
    })();
  </script>
</body>
</html>