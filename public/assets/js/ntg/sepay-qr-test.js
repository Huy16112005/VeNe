// Embedded SePay QR (Test Mode or Live): monitor owner-scoped local payment status.
// The browser NEVER confirms payment. Only the verified server webhook can.
(() => {
  'use strict';
  const panel = document.getElementById('vene-qr-payment');
  const message = document.getElementById('vene-qr-wait');
  if (!panel || !message) return;

  const statusUrl = panel.getAttribute('data-status-url');
  const successUrl = panel.getAttribute('data-success-url');
  if (!statusUrl || !successUrl) return;
  let done = false;

  async function refresh() {
    if (done || document.hidden) return;
    try {
      const response = await fetch(statusUrl, {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Accept': 'application/json' }
      });
      if (!response.ok || !(response.headers.get('content-type') || '').includes('application/json')) {
        throw new Error('Status unavailable');
      }
      const result = await response.json();
      switch (result.state) {
        case 'paid':
          done = true;
          message.textContent = 'Thanh toán đã được xác nhận. Đang mở vé điện tử…';
          window.location.assign(successUrl);
          break;
        case 'canceled':
          done = true;
          message.textContent = 'Đơn đã hủy. Vé được trả lại kho.';
          window.location.reload();
          break;
        case 'expired':
          done = true;
          message.textContent = 'Hết hạn giữ vé. Đơn đang được xử lý.';
          window.location.reload();
          break;
        case 'waiting':
          message.textContent = 'Đang chờ xác nhận thanh toán…';
          break;
        default:
          message.textContent = 'Đang kiểm tra trạng thái đơn…';
      }
    } catch (_) {
      // A temporary status/network error must never imply payment success.
      message.textContent = 'Chưa kiểm tra được thanh toán. Hệ thống sẽ thử lại.';
    }
  }
  document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
  refresh();
  const interval = window.setInterval(() => {
    if (done) { window.clearInterval(interval); return; }
    refresh();
  }, 4000);
})();
