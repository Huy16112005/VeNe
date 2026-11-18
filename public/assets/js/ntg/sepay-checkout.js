// Start SePay from the existing VéNè screen: no intermediate white page.
// The server signs the checkout only after an explicit, CSRF-protected click.
(() => {
  'use strict';
  const form = document.querySelector('form[data-sepay-checkout]');
  if (!form || !window.fetch || !window.FormData) return;

  const button = form.querySelector('button[type="submit"]');
  const status = document.getElementById('vene-sepay-ajax-status');
  if (!button) return;
  const buttonLabel = button.textContent;
  let submitting = false;

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (submitting) return;
    submitting = true;
    button.disabled = true;
    button.textContent = 'Đang chuyển đến SePay…';
    if (status) status.textContent = '';

    try {
      // The form contains <input name="action">, which can shadow
      // HTMLFormElement.action in Safari. Read the actual attribute.
      const endpoint = form.getAttribute('action');
      if (!endpoint) throw new Error('Không tìm thấy địa chỉ xử lý thanh toán.');
      const response = await fetch(endpoint, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      });
      const contentType = response.headers.get('content-type') || '';
      if (!contentType.toLowerCase().includes('application/json')) {
        // A redirect, login page or PHP error is HTML, not signed checkout data.
        throw new Error('Máy chủ chưa trả dữ liệu thanh toán hợp lệ. Vui lòng tải lại trang.');
      }
      const data = await response.json();
      if (!response.ok || data?.success !== true
          || !data.fields || typeof data.fields !== 'object'
          || Array.isArray(data.fields)) {
        throw new Error(data?.error || 'Không thể kết nối với cổng thanh toán.');
      }

      // Keep the current VéNè UI visible until navigation to SePay begins.
      const gatewayForm = document.createElement('form');
      gatewayForm.method = 'POST';
      gatewayForm.action = 'https://pay-sandbox.sepay.vn/v1/checkout/init';
      gatewayForm.hidden = true;
      for (const [name, value] of Object.entries(data.fields)) {
        const field = document.createElement('input');
        field.type = 'hidden';
        field.name = name;
        field.value = String(value);
        gatewayForm.appendChild(field);
      }
      document.body.appendChild(gatewayForm);
      gatewayForm.submit();
    } catch (error) {
      submitting = false;
      button.disabled = false;
      button.textContent = buttonLabel;
      if (status) {
        const message = error instanceof Error ? error.message : '';
        status.textContent = message.startsWith('Đ') || message.startsWith('K') || message.startsWith('M')
          ? message : 'Không thể mở thanh toán. Vui lòng tải lại trang và thử lại.';
      }
    }
  });
})();
