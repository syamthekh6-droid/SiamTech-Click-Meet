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
  <title>ระบบจองห้องประชุม SIAMTECH</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body { margin:0; font-family:'Arial', sans-serif; background:#f5f5f5; }
    .main { text-align:center; padding:40px 20px; }
    .main h1 { color:#B22222; }
    .main h2 { color:#8B0000; margin-bottom:20px; }

    /* ===== Carousel ===== */
    .gallery-wrapper {
      position: relative; max-width: 960px; margin: 0 auto 30px;
      display: flex; align-items: center; gap: 10px;
    }
    .gallery-carousel {
      overflow: hidden; width: 100%; border-radius: 12px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.15); background:#fff;
    }
    .gallery-track {
      display: flex; will-change: transform;
      /* transition จะถูกสลับเปิด/ปิดทาง JS ตามสถานการณ์ */
    }
    .gallery-slide { flex: 0 0 auto; width: 320px; padding: 10px; box-sizing: border-box; }
    .gallery-slide img { width: 100%; height: auto; border-radius: 10px; display:block; }

    .nav-btn {
      background-color: rgba(153,0,0,0.9); border: none; color:#fff;
      font-size: 22px; cursor:pointer; padding: 10px 12px; border-radius: 50%;
      line-height:1; user-select:none; transition: transform .15s ease, background-color .2s ease;
    }
    .nav-btn:hover { background-color: rgba(153,0,0,1); transform: scale(1.05); }
    .nav-btn:disabled { opacity:.4; cursor:default; }

    .dots { display:flex; gap:8px; justify-content:center; margin-top:12px; }
    .dot { width:8px; height:8px; border-radius:50%; background:#bbb; cursor:pointer; transition: transform .15s ease, background-color .2s ease; }
    .dot.active { background:#8B0000; transform:scale(1.2); }

    .equipment-info {
      margin-top: 40px; max-width: 800px; margin-left:auto; margin-right:auto;
      background:#fff; padding:30px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.1); text-align:center;
    }
    .equipment-info h2 { color:#8B0000; font-size:24px; }
    .equipment-info ul { line-height:2; font-size:18px; list-style-position:inside; text-align:left; }

    @media (max-width: 1024px){ .gallery-slide { width:300px; } }
    @media (max-width: 768px) { .gallery-slide { width:260px; } }
    @media (max-width: 600px) { .gallery-slide { width:90vw; } }
  </style>
</head>
<body>

  <div class="topbar" style="display:flex;align-items:center;justify-content:space-between;padding:10px 20px;background-color:#990000;color:white;">
    <div style="display:flex;align-items:center;">
      <img src="logo (1).png" alt="SIAMTECH Logo" style="height:50px;margin-right:10px;">
      <h1 style="margin:0;">SIAMTECH</h1>
    </div>
    <div class="welcome">
      ยินดีต้อนรับ | <a href="login.php" style="color: white;">ออกจากระบบ</a>
    </div>
  </div>

  <div class="navbar">
    <a href="index.php">หน้าแรก</a>
    <a href="booking.php">จองห้องประชุม</a>
    <a href="calendar.php">ปฏิทิน</a>
    <a href="status.php">สถานะการจอง</a>
  </div>

  <div class="main">
    <h1>ยินดีต้อนรับสู่ระบบจองห้องประชุม</h1>
    <h2>ภาพรวมห้องประชุม</h2>

    <!-- ===== Carousel Start (Infinite Loop) ===== -->
    <div class="gallery-wrapper">
      <button class="nav-btn" id="prevBtn" aria-label="ก่อนหน้า">&#10094;</button>

      <div class="gallery-carousel">
        <div class="gallery-track" id="galleryTrack">
          <!-- สไลด์ต้นฉบับ -->
       
          <div class="gallery-slide"><img src="IMG_9385.JPG" alt="meeting room"></div>
          <div class="gallery-slide"><img src="IMG_9386.JPG" alt="meeting room"></div>
          <div class="gallery-slide"><img src="IMG_9387.JPG" alt="meeting room"></div>
          <div class="gallery-slide"><img src="IMG_9388.JPG" alt="meeting room"></div>
          <div class="gallery-slide"><img src="IMG_9389.JPG" alt="meeting room"></div>
          <div class="gallery-slide"><img src="IMG_9391.JPG" alt="meeting room"></div>
          <div class="gallery-slide"><img src="IMG_9393.JPG" alt="meeting room"></div>
          <div class="gallery-slide"><img src="IMG_9394.JPG" alt="meeting room"></div>
          <div class="gallery-slide"><img src="IMG_9395.JPG" alt="meeting room"></div>
        </div>
      </div>

      <button class="nav-btn" id="nextBtn" aria-label="ถัดไป">&#10095;</button>
    </div>
    <div class="dots" id="dots"></div>
    <!-- ===== Carousel End ===== -->

    <div class="equipment-info">
      <h2>อุปกรณ์ภายในห้องประชุม</h2>
      <ul>
        <li>ไมค์สาย 1 ตัว</li>
        <li>โปรเจคเตอร์ 1 เครื่อง</li>
        <li>คอมพิวเตอร์ 1 เครื่อง</li>
        <li>ไมค์ลอย 4 ตัว</li>
        <li>ทีวี 3 เครื่อง</li>
        <li>เครื่องเสียง 1 ชุด</li>
      </ul>
    </div>
  </div>

  <script>
    // ===== Infinite Carousel with Clones =====
    const track = document.getElementById('galleryTrack');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const dotsWrap = document.getElementById('dots');

    // เก็บสไลด์ต้นฉบับ
    const originals = Array.from(track.children);
    const N = originals.length;

    // โคลนทั้งหมดไปไว้ "ท้าย" และ "ต้น" เพื่อให้เลื่อนไม่สะดุด
    originals.forEach(sl => track.appendChild(sl.cloneNode(true)));           // append clones (ท้าย)
    originals.slice().reverse().forEach(sl => track.insertBefore(sl.cloneNode(true), track.firstChild)); // prepend clones (ต้น)

    let slides = Array.from(track.children); // ตอนนี้มี 3*N สไลด์
    let slideW = slides[0].getBoundingClientRect().width; // รวม padding ใน .gallery-slide
    let index = N; // เริ่มที่สไลด์แรกของชุด "กลาง" (เลี่ยงรอยต่อ)
    let allowTransition = true;

    function setTransition(on) { track.style.transition = on ? 'transform .4s ease' : 'none'; }
    function updateWidth() { slideW = slides[0].getBoundingClientRect().width; }
    function visibleCount() {
      const wrapperW = track.parentElement.getBoundingClientRect().width;
      return Math.max(1, Math.floor(wrapperW / slideW));
    }

    function render(animate = true) {
      setTransition(animate && allowTransition);
      track.style.transform = `translateX(${-slideW * index}px)`;
    }

    // หลัง transition จบ: ถ้าเลยขอบ ไปย้าย index กลับเข้ากลางแบบไม่แอนิเมต
    track.addEventListener('transitionend', () => {
      allowTransition = true;
      if (index >= N*2) { // เลื่อนไปเกินชุดกลางด้านขวา
        index -= N;
        setTransition(false);
        render(false); // กระโดดกลับโดยไม่กระพริบ
        // บังคับ reflow เล็กน้อย (ส่วนใหญ่ไม่จำเป็น แต่กันเหนียว)
        // void track.offsetWidth;
      } else if (index < N) { // เลยขอบซ้าย
        index += N;
        setTransition(false);
        render(false);
      }
      updateDots();
    });

    function next() { index += 1; render(true); }
    function prev() { index -= 1; render(true); }

    // ปุ่ม
    nextBtn.addEventListener('click', () => { allowTransition = true; next(); pauseAuto(); });
    prevBtn.addEventListener('click', () => { allowTransition = true; prev(); pauseAuto(); });

    // จุด (คิดตามตำแหน่งภายในชุดกลาง 0..N-1)
    function currentLogicalIndex() {
      let pos = (index - N) % N;
      if (pos < 0) pos += N;
      return pos;
    }
    function buildDots() {
      dotsWrap.innerHTML = '';
      for (let i = 0; i < N; i++) {
        const d = document.createElement('div');
        d.className = 'dot';
        d.addEventListener('click', () => {
          // กระโดดไปยังสไลด์ที่ i ของชุดกลาง
          index = N + i;
          allowTransition = true;
          render(true);
          pauseAuto();
        });
        dotsWrap.appendChild(d);
      }
      updateDots();
    }
    function updateDots() {
      const active = currentLogicalIndex();
      Array.from(dotsWrap.children).forEach((d, i) => d.classList.toggle('active', i === active));
    }

    // ลาก/ปัด
    let isDown = false, startX = 0, currentX = 0;
    function onDown(clientX) { isDown = true; startX = clientX; currentX = clientX; setTransition(false); pauseAuto(); }
    function onMove(clientX) {
      if (!isDown) return;
      currentX = clientX;
      const dx = currentX - startX;
      track.style.transform = `translateX(${(-slideW * index) + dx}px)`;
    }
    function onUp() {
      if (!isDown) return;
      const dx = currentX - startX;
      isDown = false;
      allowTransition = true;
      if (Math.abs(dx) > slideW / 4) {
        if (dx < 0) next(); else prev();
      } else {
        render(true);
      }
    }
    track.addEventListener('mousedown', e => onDown(e.clientX));
    window.addEventListener('mousemove', e => onMove(e.clientX));
    window.addEventListener('mouseup', onUp);
    track.addEventListener('touchstart', e => onDown(e.touches[0].clientX), {passive:true});
    track.addEventListener('touchmove',  e => onMove(e.touches[0].clientX),  {passive:true});
    track.addEventListener('touchend', onUp);

    // ออโต้
    let autoTimer = setInterval(() => next(), 4000);
    function pauseAuto() { if (autoTimer) { clearInterval(autoTimer); autoTimer = null; } }

    // รีไซต์ -> คำนวณใหม่และคงตำแหน่งตรรกะเดิม
    window.addEventListener('resize', () => {
      const logical = currentLogicalIndex();
      updateWidth();
      setTransition(false);
      index = N + logical;  // กลับมายึดจุดเดิมในชุดกลาง
      render(false);
      updateDots();
    });

    // เริ่มต้น
    updateWidth();
    setTransition(false);
    render(false);
    buildDots();
    updateDots();
  </script>

</body>
</html>