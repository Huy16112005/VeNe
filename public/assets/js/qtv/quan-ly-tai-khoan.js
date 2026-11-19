'use strict';
// Form tạo tài khoản: chỉ Ban tổ chức mới cần tên/email/số điện thoại.
const roleSelect = document.getElementById('create-role');
if (roleSelect) {
  const organizerFields = document.querySelectorAll('[data-organizer-only]');
  const sync = () => {
    const isOrganizer = roleSelect.value === 'BAN_TO_CHUC';
    organizerFields.forEach(label => {
      label.hidden = !isOrganizer;
      const input = label.querySelector('input');
      if (input && input.name !== 'phone') input.required = isOrganizer;
    });
  };
  roleSelect.addEventListener('change', sync);
  sync();
}


// Mở form tạo tài khoản khi bấm nút góc phải, mặc định chỉ hiển thị danh sách.
const createToggle = document.getElementById('account-create-toggle');
const createPanel = document.getElementById('account-create-panel');
if (createToggle && createPanel) {
  createToggle.addEventListener('click', () => {
    const willOpen = createPanel.hidden;
    createPanel.hidden = !willOpen;
    createToggle.setAttribute('aria-expanded', String(willOpen));
    if (willOpen) {
      createPanel.querySelector('select, input')?.focus({ preventScroll: true });
      createPanel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }
  });
}


// Kiểm tra định dạng mật khẩu Quản trị viên ngay khi nhập, khớp quy tắc PHP.
const adminResetForm = document.getElementById('reset-admin-password-form');
if (adminResetForm) {
  const passwordInput = document.getElementById('reset-admin-password-input');
  const feedback = document.getElementById('reset-admin-password-help');
  const submit = document.getElementById('reset-admin-password-submit');
  const hint = 'Ít nhất 8 ký tự, gồm cả chữ và số.';

  const validatePassword = () => {
    const value = passwordInput.value;
    let message = hint;
    let state = 'neutral';

    if (value.length > 0) {
      if (value.length < 8) {
        message = 'Mật khẩu phải có ít nhất 8 ký tự.';
        state = 'invalid';
      } else if (value.length > 72) {
        message = 'Mật khẩu tối đa 72 ký tự.';
        state = 'invalid';
      } else if (!/[A-Za-z]/.test(value) || !/[0-9]/.test(value)) {
        message = 'Mật khẩu phải gồm cả chữ và số.';
        state = 'invalid';
      } else {
        message = 'Định dạng mật khẩu hợp lệ.';
        state = 'valid';
      }
    }

    feedback.textContent = message;
    feedback.dataset.state = state;
    if (state === 'neutral') passwordInput.removeAttribute('aria-invalid');
    else passwordInput.setAttribute('aria-invalid', String(state === 'invalid'));
    submit.disabled = state !== 'valid';
    return state === 'valid';
  };

  passwordInput.addEventListener('input', validatePassword);
  passwordInput.addEventListener('change', validatePassword);
  // Safari/Password AutoFill có thể điền mật khẩu mà không phát sự kiện input.
  passwordInput.addEventListener('focus', validatePassword);
  window.addEventListener('pageshow', validatePassword);
  adminResetForm.addEventListener('reset', () => queueMicrotask(validatePassword));
  adminResetForm.addEventListener('submit', event => {
    if (!validatePassword()) {
      event.preventDefault();
      passwordInput.focus();
    }
  });
  validatePassword();
}
