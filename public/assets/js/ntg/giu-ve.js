(() => {
  'use strict';
  const display = document.getElementById('vene-hold-countdown');
  if (!display) return;
  const deadline = Number(display.dataset.deadline);
  if (!Number.isFinite(deadline) || deadline <= 0) return;
  let refreshed = false;
  const update = () => {
    const seconds = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
    display.textContent = String(Math.floor(seconds / 60)).padStart(2, '0')
      + ':' + String(seconds % 60).padStart(2, '0');
    if (seconds === 0 && !refreshed) {
      refreshed = true;
      // The server confirms gateway cancellation; the browser never frees stock.
      document.querySelectorAll('form[action*="pay-sandbox.sepay.vn"] button, form[data-sepay-checkout] button')
        .forEach((button) => { button.disabled = true; });
      window.location.reload();
    }
  };
  update();
  setInterval(update, 1000);
})();
