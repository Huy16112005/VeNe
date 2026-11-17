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
