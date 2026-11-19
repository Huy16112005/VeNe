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
