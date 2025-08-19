/* holidays.js */
(function (w, d) {
  const HOLIDAY_API = 'holidays_api.php';
  const cache = new Map(); // key: 'YYYY-MM' -> [{date:'YYYY-MM-DD', ...}, ...]

  function pad(n){ return n.toString().padStart(2,'0'); }
  function keyYM(y,m){ return `${y}-${pad(m)}`; }

  function parseISO(iso){
    if (typeof iso !== 'string') return null;
    const m = iso.match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (!m) return null;
    const y = +m[1], mon = +m[2], d = +m[3];
    if (mon < 1 || mon > 12 || d < 1 || d > 31) return null;
    return { y, mon, d };
  }

  async function fetchHolidays(year, month){
    const key = keyYM(year, month);
    if (cache.has(key)) return cache.get(key);
    try{
      const r = await fetch(`${HOLIDAY_API}?year=${year}&month=${month}`, { credentials:'same-origin' });
      if(!r.ok) throw new Error('HTTP '+r.status);
      const data = await r.json();
      cache.set(key, Array.isArray(data) ? data : []);
      return cache.get(key);
    }catch(e){
      console.warn('Holiday API error:', e);
      cache.set(key, []);
      return [];
    }
  }

  // ---- ใหม่: เช็กวันหยุดแบบ sync จากแคช (เร็ว) ----
  function isHoliday(iso){
    const parts = parseISO(iso);
    if (!parts) return false;
    const key = keyYM(parts.y, parts.mon);
    const list = cache.get(key);
    if (!Array.isArray(list)) {
      // ยังไม่มีข้อมูลเดือนนี้ในแคช -> ลอง preload ในพื้นหลัง
      // หมายเหตุ: เราไม่ await เพื่อคงพฤติกรรม sync
      fetchHolidays(parts.y, parts.mon).catch(()=>{});
      return false;
    }
    return list.some(h => h && h.date === iso);
  }

  // ---- ใหม่: เช็กวันหยุดแบบ async (ดึงจาก API ให้ครบก่อน) ----
  async function isHolidayAsync(iso){
    const parts = parseISO(iso);
    if (!parts) return false;
    const list = await fetchHolidays(parts.y, parts.mon);
    return Array.isArray(list) && list.some(h => h && h.date === iso);
  }

  function toDateObj(iso){
    const p = parseISO(iso);
    if (!p) return null;
    const dt = new Date(p.y, p.mon-1, p.d);
    return isNaN(dt) ? null : dt;
  }

  function clearCalendarMarks(cellSelector='td[data-date]', classes=['day-holiday','day-disabled']){
    d.querySelectorAll(cellSelector).forEach(td=>{
      classes.forEach(c=>td.classList.remove(c));
      td.style.pointerEvents = '';
      td.style.opacity = '';
      const a = td.querySelector('a');
      if(a && !a.getAttribute('href')) a.style.cursor = '';
      td.onclick = null;
      const slots = td.querySelector('.slots');
      if (slots) slots.style.display = ''; // เผื่อเคยซ่อนตอนเป็นวันหยุด
    });
  }

  function initBookingGuard(dateSelector='input[name="date"]', submitSelector='button[type="submit"]', options={}){
    const dateInput = d.querySelector(dateSelector);
    const submitBtn = d.querySelector(submitSelector);
    if(!dateInput || !submitBtn) return;

    const alertOnBlock = (options.alertOnBlock === true); // เปลี่ยน default เป็น false เพื่อไม่ชนกับ popup ฝั่งหน้า

    let t=null;

    async function checkDate(){
      const iso = dateInput.value;
      if(!iso){ submitBtn.disabled=false; return; }
      const dt = toDateObj(iso);
      if(!dt){ submitBtn.disabled=false; return; }

      // ใช้ isHolidayAsync เพื่อให้ผลถูกต้องแม้ยังไม่เคยโหลดเดือนนี้
      const blocked = await isHolidayAsync(iso);
      submitBtn.disabled = blocked;
      if(blocked && alertOnBlock) alert('วันที่ที่เลือกเป็นวันหยุด จองไม่ได้');
    }

    dateInput.addEventListener('change', ()=>{
      clearTimeout(t); t = setTimeout(checkDate, 200);
    });

    // เรียกครั้งแรก
    checkDate();
  }

  async function markCalendar(year, month, cellSelector='td[data-date]', options={}){
    const classHoliday = options.classHoliday || 'day-holiday';
    const classDisabled = options.classDisabled || 'day-disabled';
    const removeHref = options.removeHref !== false;

    const hols = await fetchHolidays(year, month);
    const set = new Set(hols.map(h=>h.date));

    d.querySelectorAll(cellSelector).forEach(td=>{
      const iso = td.getAttribute('data-date');
      if(!iso) return;
      if(set.has(iso)){
        td.classList.add(classHoliday, classDisabled);
        td.style.pointerEvents='none';
        td.style.opacity = td.style.opacity || '0.6';
        td.onclick = null;

        // ซ่อนรายการเวลา ให้เหลือแค่ป้าย "วันหยุด"
        const slots = td.querySelector('.slots');
        if (slots) slots.style.display = 'none';

        if(removeHref){
          const a = td.querySelector('a[href]');
          if(a){ a.removeAttribute('href'); a.style.cursor='not-allowed'; }
        }
      }
    });
  }

  w.Holidays = {
    fetchHolidays,
    isHoliday,          // ใหม่ (sync)
    isHolidayAsync,     // ใหม่ (async)
    initBookingGuard,
    markCalendar,
    clearCalendarMarks
  };
})(window, document);