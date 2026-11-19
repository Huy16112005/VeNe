'use strict';
(() => {
  const form = document.querySelector('#event-form');
  if (!form) return;
  const validation = window.VeneFormValidation;
  const start = form.elements.ThoiGianBatDau, end = form.elements.ThoiGianKetThuc;
  const locked = form.dataset.timeLocked === '1';
  // Safari hiển thị ngày/giờ giả định trong ô datetime-local rỗng.
  // Chỉ ẩn phần chữ khi chưa có giá trị; không đặt ngày mặc định.
  for (const field of [start, end]) {
    const syncEmpty = () => { field.dataset.empty = field.value ? '0' : '1'; };
    field.addEventListener('input', syncEmpty);
    field.addEventListener('change', syncEmpty);
    field.addEventListener('blur', syncEmpty);
    syncEmpty();
  }
  const serverTime = Number(form.dataset.serverNow), loadedAt = performance.now();
  const vietnamOffset = 7 * 60 * 60 * 1000;
  const displayDate = value => value.slice(0, 10).split('-').reverse().join('/');
  function limits() {
    // Use the server clock and UTC+7, independent of browser timezone/clock settings.
    const date = new Date(serverTime + performance.now() - loadedAt + vietnamOffset);
    const today = Date.UTC(date.getUTCFullYear(), date.getUTCMonth(), date.getUTCDate());
    return { min: new Date(today + 3 * 86400000).toISOString().slice(0, 10) + 'T00:00', max: new Date(today + 180 * 86400000).toISOString().slice(0, 10) + 'T23:59' };
  }
  function refreshDates() {
    start.setCustomValidity(''); end.setCustomValidity('');
    if (locked) return;
    const range = limits(); start.min = range.min; start.max = range.max;
    if (start.value && (start.value < range.min || start.value > range.max)) start.setCustomValidity('Ngày tổ chức phải từ ' + displayDate(range.min) + ' đến ' + displayDate(range.max) + ' (cách ngày hiện tại từ 3 đến 180 ngày).');
    end.disabled = !start.value;
    if (start.value) {
      const time = Date.parse(start.value + '+07:00');
      const minimumEnd = new Date(time + 60000 + vietnamOffset);
      if (Number.isFinite(minimumEnd.getTime())) end.min = minimumEnd.toISOString().slice(0, 16); else end.removeAttribute('min');
      if (end.value && end.value <= start.value) end.setCustomValidity('Thời gian kết thúc phải lớn hơn thời gian bắt đầu.');
    } else end.removeAttribute('min');
    for (const field of [start, end]) {
      if (!field.disabled && (field.value || field.dataset.touched || field.getAttribute('aria-invalid') === 'true')) validation?.validateField(field);
      else validation?.clearField(field);
    }
  }
  for (const field of [start, end]) for (const event of ['input', 'change']) field.addEventListener(event, refreshDates);
  form.addEventListener('submit', refreshDates, { capture: true });
  refreshDates();
  if (!locked) setInterval(refreshDates, 60000);
  const free = document.querySelector('#free-section');
  if (!free) return; // Published events show a read-only ticket table.
  const paid = document.querySelector('#paid-section');
  const seatmap = form.querySelector('input[name="seatmap"]');
  const seatmapRequired = form.querySelector('[data-seatmap-required]');
  const editors = document.querySelector('#ticket-editors');
  const prototype = editors.firstElementChild.cloneNode(true);
  function refresh() {
    const isFree = form.elements.CoMienPhi.value === '1';
    if (seatmap) {
      seatmap.required = !isFree && seatmap.dataset.existingSeatmap !== '1';
      if (isFree) validation?.clearField(seatmap);
    }
    if (seatmapRequired) seatmapRequired.hidden = isFree;
    free.hidden = !isFree; paid.hidden = isFree;
    free.querySelectorAll('input').forEach(input => { input.disabled = !isFree; input.required = isFree; if (input.disabled) validation?.clearField(input); });
    editors.querySelectorAll('.ticket-editor').forEach((editor, index) => {
      editor.querySelector('.ticket-number').textContent = index + 1;
      editor.querySelectorAll('[data-name]').forEach(input => {
        input.name = `types[${index}][${input.dataset.name}]`;
        input.disabled = isFree; input.required = !isFree && input.dataset.name !== 'MaLoaiVe' && input.dataset.name !== 'MoTa';
        if (input.disabled) validation?.clearField(input);
      });
      editor.querySelector('.remove-type').hidden = editors.children.length === 1;
    });
  }
  form.querySelectorAll('[name=CoMienPhi]').forEach(input => input.addEventListener('change', refresh));
  document.querySelector('#add-type').addEventListener('click', () => {
    if (editors.children.length >= 30) return;
    const editor = prototype.cloneNode(true);
    editor.querySelectorAll('input,textarea').forEach(input => { input.value = ''; });
    editors.append(editor); refresh(); editor.querySelector('input').focus();
  });
  editors.addEventListener('click', event => {
    if (event.target.closest('.remove-type') && editors.children.length > 1) { event.target.closest('.ticket-editor').remove(); refresh(); }
  });
  refresh();
})();
