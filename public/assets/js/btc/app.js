'use strict';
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
// A named confirmation dialog keeps the event and deletion rule visible.
const dialog = document.createElement('dialog');
dialog.innerHTML = '<h2>Xác nhận thao tác</h2><p class="dialog-message"></p><div class="dialog-actions"><button class="secondary" type="button" data-cancel>Hủy</button><button class="danger" type="button" data-confirm>Xác nhận</button></div>';
document.body.append(dialog);
let pendingForm;
document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
  event.preventDefault(); pendingForm = form;
  dialog.querySelector('.dialog-message').textContent = form.dataset.confirm;
  dialog.showModal();
}));
dialog.querySelector('[data-cancel]').addEventListener('click', () => dialog.close());
dialog.querySelector('[data-confirm]').addEventListener('click', () => { if (pendingForm) { dialog.close(); pendingForm.submit(); } });
