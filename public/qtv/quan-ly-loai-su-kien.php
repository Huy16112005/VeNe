<?php
require_once __DIR__ . '/../../app/core/QtvTranBridge.php';
$admin = require_login(ROLE_ADMIN);
$svc = new AdminService(db(), (int)$admin['MaTaiKhoan']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf();
        $action = $_POST['action'] ?? '';
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $svc->saveEventType($id, (string)($_POST['name'] ?? ''), (string)($_POST['description'] ?? ''));
            flash($id ? 'Đã cập nhật loại sự kiện.' : 'Đã thêm loại sự kiện mới.');
        } elseif ($action === 'delete') {
            $svc->deleteEventType((int)($_POST['id'] ?? 0));
            flash('Đã xóa loại sự kiện.');
        } else {
            throw new DomainException('Thao tác không hợp lệ.');
        }
    } catch (DomainException $ex) {
        flash($ex->getMessage(), 'error');
    }
    redirect('qtv/quan-ly-loai-su-kien.php');
}

$types = $svc->eventTypes();
qtv_page_start('Quản lý loại sự kiện', 'types');
?>
<section class="panel page-heading"><div><h1>Quản lý loại sự kiện</h1><p>Phân loại sự kiện để người tham gia dễ tìm kiếm.</p></div></section>

<section class="panel">
  <h2 class="section-title">THÊM LOẠI SỰ KIỆN</h2>
  <form method="post" class="form-grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
    <label>Tên loại sự kiện<input name="name" required maxlength="150" placeholder="VD: Âm nhạc"></label>
    <label>Mô tả <small class="muted">(không bắt buộc)</small><input name="description" maxlength="1000" placeholder="Mô tả ngắn"></label>
    <div class="form-actions full"><button>＋ Thêm loại sự kiện</button></div>
  </form>
</section>

<section class="panel">
  <h2 class="section-title">DANH SÁCH LOẠI SỰ KIỆN <span class="count"><?= count($types) ?> loại</span></h2>
  <?php if (!$types): ?><div class="empty"><strong>Chưa có loại sự kiện nào</strong>Hãy thêm loại đầu tiên ở phía trên.</div>
  <?php else: ?>
  <div class="table-wrap"><table><thead><tr><th>#</th><th>Tên loại</th><th>Mô tả</th><th>Số sự kiện</th><th>Thao tác</th></tr></thead><tbody>
  <?php foreach ($types as $type): $id = (int)$type['MaLoaiSuKien']; $used = (int)$type['SoSuKien']; ?>
    <tr>
      <td><?= $id ?></td>
      <td><span class="event-name"><?= e($type['TenLoaiSuKien']) ?></span></td>
      <td class="muted"><?= e($type['MoTa'] ?: '—') ?></td>
      <td><span class="badge <?= $used ? 'purple' : 'neutral' ?>"><?= $used ?> sự kiện</span></td>
      <td><div class="actions">
        <button type="button" class="small outline" data-dialog-open="edit-type" data-fill="<?= e(json_encode(['id' => $id, 'name' => $type['TenLoaiSuKien'], 'description' => $type['MoTa'] ?? ''], JSON_UNESCAPED_UNICODE)) ?>">Sửa</button>
        <form method="post" data-confirm="<?= e('Xóa loại sự kiện “' . $type['TenLoaiSuKien'] . '”?') ?>">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $id ?>">
          <button class="small danger" <?= $used ? 'disabled' : '' ?> title="<?= $used ? 'Đã có sự kiện thuộc loại này nên không thể xóa' : 'Xóa loại sự kiện' ?>">Xóa</button>
        </form>
      </div></td>
    </tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</section>
<p class="hint">Loại sự kiện đang có sự kiện sử dụng sẽ không thể xóa.</p>

<dialog id="edit-type"><h2>Sửa loại sự kiện</h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
    <label>Tên loại sự kiện<input name="name" required maxlength="150"></label>
    <label>Mô tả<textarea name="description" maxlength="1000"></textarea></label>
    <div class="dialog-actions"><button type="button" class="secondary" data-dialog-close>Hủy</button><button>Lưu thay đổi</button></div>
  </form>
</dialog>
<?php qtv_page_end(); ?>
