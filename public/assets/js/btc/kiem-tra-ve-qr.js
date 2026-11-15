'use strict';
(() => {
  const root = document.querySelector('#checkin-root'); if (!root) return;
  const select = document.querySelector('#checkin-event'), form = document.querySelector('#checkin-form');
  const code = document.querySelector('#ticket-code'), submit = document.querySelector('#checkin-submit');
  const video = document.querySelector('#qr-video'), canvas = document.querySelector('#qr-canvas');
  const start = document.querySelector('#camera-start'), stop = document.querySelector('#camera-stop');
  const info = document.querySelector('#ticket-info'), result = document.querySelector('#checkin-result'), status = document.querySelector('#camera-status');
  let stream = null, timer = null, busy = false, paused = false, starting = false, generation = 0;
  const showMessage = (message, ok = false) => { result.textContent = message; result.className = 'notice ' + (ok ? 'success' : 'error'); };
  function stopCamera() {
    generation++; starting = false; clearTimeout(timer); timer = null;
    stream?.getTracks().forEach(track => track.stop()); stream = null; video.srcObject = null; video.hidden = true;
    document.querySelector('#camera-placeholder').hidden = false; start.hidden = false; start.disabled = !select.value; stop.hidden = true;
    start.textContent = 'Bật camera'; status.textContent = 'Camera đã tắt.';
  }
  function updateControls() { const disabled = !select.value || busy; select.disabled = busy; submit.disabled = disabled; code.disabled = disabled; start.disabled = disabled || starting; }
  function renderTicket(data) {
    info.replaceChildren();
    if (!data.ticket) { const p = document.createElement('p'); p.textContent = 'Không tìm thấy thông tin vé hợp lệ.'; info.append(p); return; }
    const dl = document.createElement('dl');
    const rows = [['Mã vé', data.ticket.code], ['Người tham gia', data.ticket.name], ['Sự kiện', data.ticket.event], ['Loại vé', data.ticket.type], ['Trạng thái', data.checked ? '✓ Đã check-in' : 'Chưa check-in']];
    if (data.ticket.time) { const [date, time] = data.ticket.time.split(' '); rows.push(['Thời gian check-in', date.split('-').reverse().join('/') + ' ' + time]); }
    rows.forEach(([label, value]) => { const dt = document.createElement('dt'), dd = document.createElement('dd'); dt.textContent = label; dd.textContent = value; if (label === 'Trạng thái') dd.className = 'badge ' + (data.checked ? 'success' : 'warning'); dl.append(dt, dd); });
    info.append(dl);
  }
  async function checkin(value) {
    if (busy || !select.value) return;
    busy = true; paused = true; updateControls(); clearTimeout(timer);
    try {
      const body = new URLSearchParams({ event: select.value, code: value, csrf: document.querySelector('meta[name=csrf-token]').content });
      const response = await fetch(root.dataset.endpoint, { method: 'POST', body, headers: { Accept: 'application/json' } });
      const data = await response.json(); showMessage(data.message, data.ok); renderTicket(data);
    } catch { showMessage('Mất kết nối. Vui lòng kiểm tra mạng rồi thử lại cùng mã vé.'); info.replaceChildren(); }
    finally { busy = false; updateControls(); if (stream) { start.hidden = false; start.textContent = 'Quét vé tiếp theo'; } }
  }
  async function scan() {
    if (!stream || paused || busy) return;
    if (video.readyState >= 2 && video.videoWidth) {
      const ratio = Math.min(1, 800 / video.videoWidth);
      canvas.width = Math.round(video.videoWidth * ratio); canvas.height = Math.round(video.videoHeight * ratio);
      const context = canvas.getContext('2d', { willReadFrequently: true }); context.drawImage(video, 0, 0, canvas.width, canvas.height);
      const pixels = context.getImageData(0, 0, canvas.width, canvas.height);
      const qr = window.jsQR?.(pixels.data, pixels.width, pixels.height, { inversionAttempts: 'attemptBoth' });
      if (qr?.data) { code.value = qr.data; await checkin(qr.data); return; }
    }
    timer = setTimeout(scan, 200);
  }
  form.addEventListener('submit', event => { event.preventDefault(); checkin(code.value.trim()); });
  select.addEventListener('change', () => { stopCamera(); code.value = ''; info.replaceChildren(); result.textContent = select.value ? 'Sẵn sàng check-in. Quét mã QR hoặc nhập mã vé.' : 'Chọn sự kiện trước khi bắt đầu check-in.'; result.className = 'notice info'; updateControls(); });
  start.addEventListener('click', async () => {
    if (!select.value || busy || starting) return;
    if (stream) { paused = false; start.hidden = true; status.textContent = 'Đang quét…'; scan(); return; }
    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) { showMessage('Trình duyệt không hỗ trợ camera tại địa chỉ này. Mở bằng HTTPS/localhost hoặc nhập mã vé.'); return; }
    if (!window.jsQR) { showMessage('Không tải được bộ đọc QR. Hãy tải lại trang hoặc nhập mã vé.'); return; }
    starting = true; const request = ++generation; updateControls();
    try {
      const acquired = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 } }, audio: false });
      if (request !== generation) { acquired.getTracks().forEach(track => track.stop()); return; }
      stream = acquired; video.srcObject = stream; video.hidden = false; await video.play();
      document.querySelector('#camera-placeholder').hidden = true; start.hidden = true; stop.hidden = false; paused = false; status.textContent = 'Đang quét…'; scan();
    } catch (error) { stopCamera(); showMessage(error.name === 'NotAllowedError' ? 'Quyền camera bị từ chối. Cho phép camera trong trình duyệt hoặc nhập mã vé.' : 'Không mở được camera. Kiểm tra thiết bị hoặc nhập mã vé.'); }
    finally { starting = false; updateControls(); }
  });
  stop.addEventListener('click', stopCamera); window.addEventListener('pagehide', stopCamera);
  document.addEventListener('visibilitychange', () => { if (document.hidden) stopCamera(); });
  updateControls();
})();
