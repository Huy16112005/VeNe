'use strict';
(() => {
  let nextId = 0;
  const labels = { TenSuKien: 'tên sự kiện', MaLoaiSuKien: 'loại sự kiện', ThoiGianBatDau: 'thời gian bắt đầu', ThoiGianKetThuc: 'thời gian kết thúc', SoVeToiDa: 'số người tối đa', DiaDiemToChuc: 'địa điểm tổ chức', free_quantity: 'số lượng vé phát hành', TenLoaiVe: 'tên loại vé', GiaVe: 'giá vé', SoLuongVe: 'số lượng vé' };
  function clearField(field) {
    field.removeAttribute('aria-invalid');
    const errorId = field.dataset.errorId;
    if (errorId) {
      document.getElementById(errorId)?.remove();
      const ids = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(id => id && id !== errorId);
      if (ids.length) field.setAttribute('aria-describedby', ids.join(' ')); else field.removeAttribute('aria-describedby');
      delete field.dataset.errorId;
    }
  }
  function setError(field, message) {
    field.setAttribute('aria-invalid', 'true');
    let error = field.dataset.errorId && document.getElementById(field.dataset.errorId);
    if (!error) {
      error = document.createElement('span'); error.id = 'field-error-' + (++nextId); error.className = 'field-error'; error.setAttribute('aria-live', 'polite');
      field.dataset.errorId = error.id;
      const ids = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
      field.setAttribute('aria-describedby', [...ids, error.id].join(' '));
      field.insertAdjacentElement('afterend', error);
    }
    if (error.textContent !== message) error.textContent = message;
  }
  function validateField(field) {
    if (!field.willValidate) { clearField(field); return true; }
    const label = labels[field.dataset.name || field.name] || 'thông tin này';
    let message = '';
    if (field.validity.badInput) message = 'Vui lòng nhập giá trị hợp lệ.';
    else if (field.validity.valueMissing || (field.required && !field.value.trim())) message = 'Vui lòng ' + (field.tagName === 'SELECT' || field.type === 'datetime-local' ? 'chọn ' : 'nhập ') + label + '.';
    else if (field.validity.customError) message = field.validationMessage;
    else if (field.validity.rangeUnderflow) message = 'Giá trị phải lớn hơn hoặc bằng ' + field.min + '.';
    else if (field.validity.rangeOverflow) message = 'Giá trị không được vượt quá ' + field.max + '.';
    else if (field.validity.stepMismatch) message = field.step === '0.01' ? 'Chỉ nhập tối đa 2 chữ số thập phân.' : 'Vui lòng nhập số nguyên hợp lệ.';
    else if (field.validity.tooLong) message = 'Chỉ nhập tối đa ' + field.maxLength + ' ký tự.';
    else if (field.validity.typeMismatch || field.validity.patternMismatch) message = 'Thông tin chưa đúng định dạng.';
    if (message) setError(field, message); else clearField(field);
    return !message;
  }
  function focusField(field) { field.focus({ preventScroll: true }); field.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
  function validate(form) {
    let first;
    form.querySelectorAll('input,select,textarea').forEach(field => { if (!validateField(field) && !first) first = field; });
    if (first) focusField(first);
    return !first;
  }
  window.VeneFormValidation = { validateField, clearField, setError, validate, focusField };
  document.querySelectorAll('form').forEach(form => {
    if (!form.querySelector('[required]')) return;
    form.noValidate = true; form.dataset.validation = 'true';
    form.addEventListener('submit', event => { if (!validate(form)) event.preventDefault(); });
  });
  document.addEventListener('focusout', event => {
    const field = event.target;
    if (!field.matches('input,select,textarea') || !field.closest('form[data-validation]')) return;
    field.dataset.touched = 'true'; validateField(field);
  });
  for (const name of ['input', 'change']) document.addEventListener(name, event => {
    const field = event.target;
    if (field.matches('input,select,textarea') && field.closest('form[data-validation]') && (field.dataset.touched || field.getAttribute('aria-invalid') === 'true')) validateField(field);
  });
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-server-errors]').forEach(form => {
      const errors = JSON.parse(form.dataset.serverErrors || '{}'); let first;
      for (const [name, message] of Object.entries(errors)) {
        const field = [...form.querySelectorAll('input,select,textarea')].find(control => control.name === name || control.dataset.name === name);
        if (field && !field.disabled) { setError(field, message); if (!first && !field.readOnly) first = field; }
      }
      if (first) focusField(first);
    });
  });
})();
