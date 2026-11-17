'use strict';
// JS dùng chung cho khu vực quản trị: menu mobile, hộp thoại xác nhận, mở/đóng dialog.

document.querySelector('.mobile-menu')?.addEventListener('click', function () {
  const open = document.querySelector('.sidebar').classList.toggle('open');
  this.setAttribute('aria-expanded', String(open));
});
document.addEventListener('click', event => {
  if (window.innerWidth <= 760 && !event.target.closest('.sidebar,.mobile-menu')) {
    document.querySelector('.sidebar')?.classList.remove('open');
    document.querySelector('.mobile-menu')?.setAttribute('aria-expanded', 'false');
  }
});

// Hộp thoại xác nhận cho form có data-confirm="..."
const confirmDialog = document.createElement('dialog');
confirmDialog.innerHTML = '<h2>Xác nhận thao tác</h2><p class="confirm-message"></p><div class="dialog-actions"><button class="secondary" type="button" data-cancel>Hủy</button><button class="danger" type="button" data-ok>Xác nhận</button></div>';
document.body.append(confirmDialog);
let pendingForm = null;
document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
  event.preventDefault();
  pendingForm = form;
  confirmDialog.querySelector('.confirm-message').textContent = form.dataset.confirm;
  confirmDialog.showModal();
}));
confirmDialog.querySelector('[data-cancel]').addEventListener('click', () => confirmDialog.close());
confirmDialog.querySelector('[data-ok]').addEventListener('click', () => {
  if (pendingForm) { confirmDialog.close(); pendingForm.submit(); }
});

// Nút data-dialog-open="id-dialog" mở dialog; data-fill='{"name":"giá trị"}' điền sẵn vào ô có name tương ứng.
document.querySelectorAll('[data-dialog-open]').forEach(button => button.addEventListener('click', () => {
  const dialog = document.getElementById(button.dataset.dialogOpen);
  if (!dialog) return;
  dialog.querySelector('form')?.reset();
  if (button.dataset.fill) {
    Object.entries(JSON.parse(button.dataset.fill)).forEach(([name, value]) => {
      const field = dialog.querySelector('[name="' + name + '"]');
      if (field) field.value = value ?? '';
    });
  }
  const subject = dialog.querySelector('.dialog-subject');
  if (subject) subject.textContent = button.dataset.title ? 'Tài khoản: ' + button.dataset.title : '';
  dialog.showModal();
}));
document.querySelectorAll('[data-dialog-close]').forEach(button => button.addEventListener('click', () => button.closest('dialog').close()));
