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


// Kiểm tra mật khẩu hiện tại, định dạng mật khẩu mới và xác nhận ngay khi nhập.
const adminResetForm = document.getElementById('reset-admin-password-form');
if (adminResetForm) {
  const currentPassword = document.getElementById('reset-admin-current-password');
  const passwordInput = document.getElementById('reset-admin-password-input');
  const confirmPassword = document.getElementById('reset-admin-confirm-password');
  const feedback = document.getElementById('reset-admin-password-help');
  const confirmFeedback = document.getElementById('reset-admin-confirm-help');
  const submit = document.getElementById('reset-admin-password-submit');
  const hint = 'Ít nhất 8 ký tự, gồm cả chữ và số.';
  const confirmHint = 'Nhập lại mật khẩu mới để xác nhận.';

  const setFieldState = (field, messageNode, message, state) => {
    messageNode.textContent = message;
    messageNode.dataset.state = state;
    if (state === 'neutral') field.removeAttribute('aria-invalid');
    else field.setAttribute('aria-invalid', String(state === 'invalid'));
  };

  const validatePassword = () => {
    const old = currentPassword.value;
    const value = passwordInput.value;
    const confirmation = confirmPassword.value;
    let message = hint;
    let state = 'neutral';

    if (value.length > 0) {
      if (value.length < 8) {
        message = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
        state = 'invalid';
      } else if (value.length > 72) {
        message = 'Mật khẩu mới tối đa 72 ký tự.';
        state = 'invalid';
      } else if (!/[A-Za-z]/.test(value) || !/[0-9]/.test(value)) {
        message = 'Mật khẩu mới phải gồm cả chữ và số.';
        state = 'invalid';
      } else if (old && value === old) {
        message = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
        state = 'invalid';
      } else {
        message = 'Định dạng mật khẩu hợp lệ.';
        state = 'valid';
      }
    }
    setFieldState(passwordInput, feedback, message, state);

    let confirmState = 'neutral';
    let confirmMessage = confirmHint;
    if (confirmation.length > 0) {
      if (confirmation !== value) {
        confirmState = 'invalid';
        confirmMessage = 'Mật khẩu nhập lại chưa khớp.';
      } else {
        confirmState = 'valid';
        confirmMessage = 'Mật khẩu nhập lại đã khớp.';
      }
    }
    setFieldState(confirmPassword, confirmFeedback, confirmMessage, confirmState);
    const valid = old.length > 0 && state === 'valid' && confirmState === 'valid';
    submit.disabled = !valid;
    return valid;
  };

  [currentPassword, passwordInput, confirmPassword].forEach(field => {
    field.addEventListener('input', validatePassword);
    field.addEventListener('change', validatePassword);
    field.addEventListener('focus', validatePassword);
  });
  window.addEventListener('pageshow', validatePassword);
  adminResetForm.addEventListener('reset', () => queueMicrotask(validatePassword));
  adminResetForm.addEventListener('submit', event => {
    if (!validatePassword()) {
      event.preventDefault();
      const firstInvalid = [currentPassword, passwordInput, confirmPassword]
        .find(field => !field.value || field.getAttribute('aria-invalid') === 'true');
      (firstInvalid || currentPassword).focus();
    }
  });
  validatePassword();
}
