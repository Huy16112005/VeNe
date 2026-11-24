<?php
require_once __DIR__ . '/../../app/core/QtvTranBridge.php';
$admin = require_login(ROLE_ADMIN);
$svc = new AdminService(db(), (int)$admin['MaTaiKhoan']);

$createError = '';
$old = ['role' => ROLE_ORGANIZER, 'name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        verify_csrf();
        if ($action === 'create') {
            foreach ($old as $key => $_) $old[$key] = trim((string)($_POST[$key] ?? ''));
            $created = $svc->createAccount($old);
            flash('Đã tạo tài khoản ' . $created['username'] . '. Máy chủ email đã tiếp nhận thông tin đăng nhập gửi tới ' . $created['email'] . '.');
        } elseif ($action === 'reset_admin_password') {
            $newPassword = (string)($_POST['password'] ?? '');
            if ($newPassword !== (string)($_POST['confirm_password'] ?? '')) {
                throw new DomainException('Nhập lại mật khẩu mới không khớp.');
            }
            $svc->resetPassword(
                (int)($_POST['id'] ?? 0),
                (string)($_POST['current_password'] ?? ''),
                $newPassword
            );
            flash('Đã đổi mật khẩu Quản trị viên.');
        } elseif ($action === 'delete') {
            $svc->deleteAccount((int)($_POST['id'] ?? 0));
            flash('Đã xóa tài khoản.');
        } else {
            throw new DomainException('Thao tác không hợp lệ.');
        }
    } catch (DomainException $ex) {
        if ($action === 'create') $createError = $ex->getMessage(); // giữ lại dữ liệu đã nhập
        else flash($ex->getMessage(), 'error');
    }
    if (!$createError) redirect('qtv/quan-ly-tai-khoan.php');
}

$filters = ['q' => $_GET['q'] ?? '', 'role' => $_GET['role'] ?? ''];
$accounts = $svc->accounts($filters);
$roleBadge = [ROLE_ADMIN => 'purple', ROLE_ORGANIZER => 'warning', ROLE_ATTENDEE => 'success'];
qtv_page_start('Quản lý tài khoản', 'accounts', ['assets/css/qtv/quan-ly-tai-khoan.css']);
?>
<section class="panel page-heading account-page-heading">
  <div><h1>Quản lý tài khoản</h1></div>
  <button type="button" class="account-create-toggle" id="account-create-toggle" aria-controls="account-create-panel" aria-expanded="<?= $createError ? 'true' : 'false' ?>">＋ Thêm tài khoản</button>
</section>

<section class="panel create-panel" id="account-create-panel" <?= $createError ? '' : 'hidden' ?>>
  <h2 class="section-title">THÊM TÀI KHOẢN</h2>
  <?php if ($createError): ?><p class="notice error" role="alert"><?= e($createError) ?></p><?php endif; ?>
  <form method="post" class="form-grid" id="create-account-form">
    <?= csrf_field() ?><input type="hidden" name="action" value="create">
    <label>Vai trò
      <select name="role" id="create-role">
        <option value="<?= ROLE_ORGANIZER ?>" <?= $old['role'] === ROLE_ORGANIZER ? 'selected' : '' ?>>Ban tổ chức</option>
        <option value="<?= ROLE_ADMIN ?>" <?= $old['role'] === ROLE_ADMIN ? 'selected' : '' ?>>Quản trị viên</option>
      </select>
    </label>
    <label data-organizer-only>Tên ban tổ chức<input name="name" maxlength="150" value="<?= e($old['name']) ?>"></label>
    <label>Email nhận thông tin đăng nhập *<input type="email" name="email" maxlength="150" required autocomplete="email" value="<?= e($old['email']) ?>"><span class="field-help">Tên đăng nhập và mật khẩu tạm thời sẽ được tự động tạo và gửi tới email này.</span></label>
    <label data-organizer-only>Số điện thoại
      <input type="tel" name="phone" id="create-account-phone" inputmode="numeric" autocomplete="tel-national"
             minlength="10" maxlength="10" pattern="0[0-9]{9}" title="Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng 0."
             aria-describedby="create-account-phone-help" value="<?= e($old['phone']) ?>">
      <span id="create-account-phone-help" class="field-help account-phone-help" aria-live="polite">Nếu nhập, số điện thoại phải có đúng 10 chữ số và bắt đầu bằng 0.</span>
    </label>
    <div class="form-actions full"><button>Tạo tài khoản và gửi email</button></div>
  </form>
</section>

<form class="panel filters" method="get">
  <label class="search"><span>Tìm kiếm</span><input name="q" value="<?= e($filters['q']) ?>" placeholder="Tên đăng nhập, họ tên hoặc email..."></label>
  <label><span>Vai trò</span>
    <select name="role"><option value="">Tất cả vai trò</option>
    <?php foreach ([ROLE_ADMIN, ROLE_ORGANIZER, ROLE_ATTENDEE] as $r): ?><option value="<?= $r ?>" <?= $filters['role'] === $r ? 'selected' : '' ?>><?= e(role_label($r)) ?></option><?php endforeach; ?></select>
  </label>
  <button>Lọc</button><a class="button outline" href="<?= e(url('qtv/quan-ly-tai-khoan.php')) ?>">Đặt lại</a>
</form>

<section class="panel">
  <h2 class="section-title">DANH SÁCH TÀI KHOẢN <span class="count"><?= count($accounts) ?> tài khoản</span></h2>
  <?php if (!$accounts): ?><div class="empty"><strong>Không có tài khoản phù hợp</strong>Thử thay đổi từ khóa hoặc bộ lọc.</div>
  <?php else: ?>
  <div class="table-wrap"><table><thead><tr><th>Tài khoản</th><th>Họ tên</th><th>Liên hệ</th><th>Vai trò</th><th>Thao tác</th></tr></thead><tbody>
  <?php foreach ($accounts as $acc): $id = (int)$acc['MaTaiKhoan']; $self = $id === (int)$admin['MaTaiKhoan']; ?>
    <tr>
      <td><span class="event-name"><?= e($acc['TenDangNhap']) ?></span><?php if ($self): ?><small>(Bạn)</small><?php endif; ?></td>
      <td><?= e($acc['HoTen'] ?: '—') ?></td>
      <td><?= e($acc['Email'] ?: '—') ?><small><?= e($acc['SoDienThoai'] ?: '') ?></small></td>
      <td><span class="badge <?= $roleBadge[$acc['VaiTro']] ?? 'neutral' ?>"><?= e(role_label($acc['VaiTro'])) ?></span></td>
      <td><div class="actions">
        <?php if ($acc['VaiTro'] === ROLE_ADMIN): ?>
          <button type="button" class="small outline" data-dialog-open="reset-admin-password" data-fill="<?= e(json_encode(['id' => $id], JSON_UNESCAPED_UNICODE)) ?>" data-title="<?= e($acc['TenDangNhap']) ?>">Đổi mật khẩu</button>
        <?php endif; ?>
        <form method="post" data-confirm="<?= e('Xóa tài khoản “' . $acc['TenDangNhap'] . '”? Hành động này không thể hoàn tác.') ?>">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $id ?>">
          <button class="small danger" <?= $self ? 'disabled' : '' ?> title="<?= $self ? 'Không thể xóa tài khoản đang đăng nhập' : 'Xóa tài khoản' ?>">Xóa</button>
        </form>
      </div></td>
    </tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</section>
<p class="hint">Không thể xóa ban tổ chức đã tạo sự kiện, người tham gia đã đăng ký vé, hoặc quản trị viên cuối cùng.</p>

<dialog id="reset-admin-password" aria-labelledby="reset-admin-password-title">
  <h2 id="reset-admin-password-title">Đổi mật khẩu Quản trị viên</h2>
  <p class="hint dialog-subject"></p>
  <form method="post" id="reset-admin-password-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="reset_admin_password">
    <input type="hidden" name="id" value="0">
    <label>Mật khẩu hiện tại *
      <input type="password" name="current_password" id="reset-admin-current-password"
             required autocomplete="current-password" maxlength="72">
    </label>
    <label>Mật khẩu mới *
      <input type="password" name="password" id="reset-admin-password-input"
             required minlength="8" maxlength="72" pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,72}" autocomplete="new-password"
             title="Mật khẩu từ 8 đến 72 ký tự và phải gồm cả chữ và số."
             aria-describedby="reset-admin-password-help">
      <span id="reset-admin-password-help" class="field-help admin-password-help" aria-live="polite">Ít nhất 8 ký tự, gồm cả chữ và số.</span>
    </label>
    <label>Nhập lại mật khẩu mới *
      <input type="password" name="confirm_password" id="reset-admin-confirm-password"
             required minlength="8" maxlength="72" autocomplete="new-password"
             aria-describedby="reset-admin-confirm-help">
      <span id="reset-admin-confirm-help" class="field-help admin-password-help" aria-live="polite">Nhập lại mật khẩu mới để xác nhận.</span>
    </label>
    <div class="dialog-actions">
      <button type="button" class="secondary" data-dialog-close>Hủy</button>
      <button type="submit" id="reset-admin-password-submit">Xác nhận</button>
    </div>
  </form>
</dialog>
<script src="<?= e(url('assets/js/qtv/quan-ly-tai-khoan.js')) ?>?v=<?= (int)filemtime(__DIR__ . '/../assets/js/qtv/quan-ly-tai-khoan.js') ?>" defer></script>
<?php qtv_page_end(); ?>
