<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/core/ParticipantService.php';
require_once __DIR__ . '/../../app/core/OrganizerRequestService.php';

$person = ntgPerson();
$error = '';
// Chỉ chính NTG đã gửi yêu cầu mới được mở trạng thái từ chuông thông báo.
$viewedRequest = null;
if ($person && isset($_GET['yeucau']) && (int)$_GET['yeucau'] > 0) {
    try {
        $stmt = db()->prepare(
            "SELECT y.MaYeuCau, y.TenBanToChuc, y.TrangThai, y.TaoLuc
             FROM yeucau_btc y
             JOIN thongbao_ntg t ON t.MaYeuCau=y.MaYeuCau
             WHERE y.MaYeuCau=? AND t.MaNguoiThamGia=? AND t.Loai='YEU_CAU_BTC'
             LIMIT 1"
        );
        $stmt->execute([(int)$_GET['yeucau'], (int)$person['MaNguoiThamGia']]);
        $viewedRequest = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $ex) {
        error_log('VéNè organizer request status: ' . $ex->getMessage());
    }
}
$sent = isset($_GET['sent']) && !empty($_SESSION['vene_btc_request_sent']);
if ($sent) unset($_SESSION['vene_btc_request_sent']);
$values = [
    'organizer_name' => '', 'contact_name' => (string)($person['TenNguoiThamGia'] ?? ''),
    'email' => (string)($person['Email'] ?? ''),
    'phone' => (string)($person['SoDienThoai'] ?? ''),
    'proof_url' => '', 'description' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach ($values as $field => $_) $values[$field] = trim((string)($_POST[$field] ?? ''));
    try {
        verify_csrf();
        if (($_POST['website_confirm'] ?? '') !== '') {
            throw new DomainException('Không thể xử lý yêu cầu này.');
        }
        if (empty($_POST['privacy_agree'])) {
            throw new DomainException('Vui lòng đồng ý cho Quản trị viên sử dụng thông tin liên hệ để xác minh.');
        }
        if (time() < (int)($_SESSION['vene_btc_request_wait_until'] ?? 0)) {
            throw new DomainException('Bạn vừa gửi một yêu cầu. Vui lòng không gửi liên tiếp.');
        }
        (new OrganizerRequestService(db()))->submit(
            $values, $person ? (int)$person['MaNguoiThamGia'] : 0
        );
        $_SESSION['vene_btc_request_wait_until'] = time() + 90;
        $_SESSION['vene_btc_request_sent'] = true;
        redirect('ntg/dang-ky-ban-to-chuc.php?sent=1');
    } catch (DomainException $ex) {
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        error_log('VéNè organizer application: ' . $ex->getMessage());
        $error = 'Chưa thể tiếp nhận yêu cầu lúc này. Vui lòng thử lại hoặc liên hệ Quản trị viên.';
    }
}

$ntgTitle = 'Đăng ký tổ chức sự kiện';
$ntgActive = 'dang-ky-btc';
require __DIR__ . '/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-organizer-request-page">
  <div class="ntg-organizer-request-heading">
    <span class="ntg-organizer-request-eyebrow">DÀNH CHO BAN TỔ CHỨC</span>
    <h1>Đăng ký tổ chức sự kiện trên VéNè</h1>
    <p>Bạn muốn đăng sự kiện và phát hành vé? Gửi thông tin đơn vị để Quản trị viên liên hệ xác minh trước khi cấp tài khoản Ban tổ chức.</p>
  </div>

  <div class="ntg-organizer-request-layout">
    <section class="ntg-organizer-request-card">
      <?php if ($viewedRequest): ?>
        <?php
          $requestStatus = match ($viewedRequest['TrangThai']) {
              'DA_CAP' => 'Đã cấp tài khoản BTC',
              'TU_CHOI' => 'Yêu cầu chưa được chấp thuận',
              'DANG_XU_LY' => 'Đang được xác minh',
              default => 'Đã gửi yêu cầu · Chờ xác minh'
          };
        ?>
        <div class="ntg-organizer-request-success" role="status">
          <strong><?= e($requestStatus) ?></strong>
          <p><b>Đơn vị:</b> <?= e($viewedRequest['TenBanToChuc']) ?></p>
          <p><b>Ngày gửi:</b> <?= e(date('d/m/Y H:i', strtotime($viewedRequest['TaoLuc']))) ?></p>
          <p><?= $viewedRequest['TrangThai'] === 'DA_CAP'
              ? 'Quản trị viên đã phê duyệt. Thông tin đăng nhập BTC được gửi đến email đăng ký.'
              : ($viewedRequest['TrangThai'] === 'TU_CHOI'
                  ? 'Yêu cầu chưa được chấp thuận. Bạn có thể liên hệ Quản trị viên để biết thêm thông tin.'
                  : 'Quản trị viên sẽ liên hệ qua email hoặc số điện thoại để xác minh trước khi cấp tài khoản.') ?></p>
          <a href="<?= e(url('ntg/kham-pha-su-kien.php')) ?>">Về trang khám phá</a>
        </div>
      <?php elseif ($sent): ?>
        <div class="ntg-organizer-request-success" role="status">
          <strong>Đã tiếp nhận yêu cầu!</strong>
          <p>Thông tin của bạn đã được ghi nhận. Quản trị viên sẽ xem xét và liên hệ qua email hoặc số điện thoại bạn cung cấp để xác minh. Chỉ sau khi được chấp thuận, tài khoản Ban tổ chức mới được tạo và gửi thông tin đăng nhập qua email.</p>
          <a href="<?= e(url('ntg/kham-pha-su-kien.php')) ?>">Về trang khám phá</a>
        </div>
      <?php else: ?>
        <h2>Thông tin đăng ký</h2>
        <?php if ($error): ?><div class="ntg-organizer-request-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="ntg-organizer-request-form">
          <?= csrf_field() ?>
          <div class="ntg-organizer-request-fields">
            <label>Tên đơn vị / Ban tổ chức <span>*</span>
              <input name="organizer_name" maxlength="150" required
                     value="<?= e($values['organizer_name']) ?>" placeholder="Tên nhóm, đơn vị hoặc tổ chức">
            </label>
            <label>Người đại diện liên hệ <span>*</span>
              <input name="contact_name" maxlength="150" autocomplete="name" required
                     value="<?= e($values['contact_name']) ?>" placeholder="Họ và tên người phụ trách">
            </label>
            <label>Email liên hệ <span>*</span>
              <input type="email" name="email" maxlength="150" autocomplete="email" required
                     value="<?= e($values['email']) ?>" placeholder="Email nhận thông tin tài khoản">
            </label>
            <label>Số điện thoại <span>*</span>
              <input type="tel" name="phone" inputmode="numeric" autocomplete="tel-national"
                     minlength="10" maxlength="10" pattern="0[0-9]{9}" required
                     value="<?= e($values['phone']) ?>" title="Nhập đúng 10 chữ số, bắt đầu bằng 0."
                     placeholder="0xxxxxxxxx">
            </label>
            <label class="ntg-organizer-request-wide">Website / Fanpage của đơn vị (nếu có)
              <input type="url" name="proof_url" maxlength="255" value="<?= e($values['proof_url']) ?>"
                     placeholder="https://...">
            </label>
            <label class="ntg-organizer-request-wide">Giới thiệu đơn vị và sự kiện dự kiến <span>*</span>
              <textarea name="description" rows="5" minlength="15" maxlength="1000" required
                        placeholder="Giới thiệu ngắn về đơn vị, loại sự kiện muốn tổ chức và thông tin giúp xác minh..."><?= e($values['description']) ?></textarea>
            </label>
          </div>
          <label class="ntg-organizer-request-consent">
            <input type="checkbox" name="privacy_agree" value="1" required>
            <span>Tôi đồng ý để Quản trị viên sử dụng các thông tin trên nhằm liên hệ và xác minh yêu cầu cấp tài khoản Ban tổ chức.</span>
          </label>
          <div class="ntg-organizer-request-honeypot" aria-hidden="true">
            <label>Để trống trường này <input name="website_confirm" tabindex="-1" autocomplete="off"></label>
          </div>
          <div class="ntg-organizer-request-submit">
            <button type="submit" class="ntg-primary-button">Gửi yêu cầu xác minh</button>
          </div>
        </form>
      <?php endif; ?>
    </section>

    <aside class="ntg-organizer-request-guide">
      <h2>Quy trình cấp tài khoản</h2>
      <ol>
        <li><span>1</span><div><strong>Gửi thông tin</strong><p>Điền thông tin đơn vị và người liên hệ vào biểu mẫu.</p></div></li>
        <li><span>2</span><div><strong>Xác minh Ban tổ chức</strong><p>Quản trị viên liên hệ để kiểm tra thông tin đơn vị và việc tổ chức sự kiện.</p></div></li>
        <li><span>3</span><div><strong>Nhận tài khoản BTC</strong><p>Nếu được chấp thuận, tên đăng nhập và mật khẩu tạm thời được gửi về email liên hệ.</p></div></li>
        <li><span>4</span><div><strong>Đăng sự kiện</strong><p>Đăng nhập với tài khoản BTC để tạo và quản lý sự kiện trên VéNè.</p></div></li>
      </ol>
      <div class="ntg-organizer-request-note"><strong>Lưu ý</strong><p>Gửi biểu mẫu không đồng nghĩa với việc được cấp tài khoản ngay. Chỉ Quản trị viên mới có quyền duyệt và cấp tài khoản BTC.</p></div>
    </aside>
  </div>
</div>
<script>
(() => {
  const phone = document.querySelector('.ntg-organizer-request-form input[name="phone"]');
  if (!phone) return;
  phone.addEventListener('input', () => {
    phone.value = phone.value.replace(/[^0-9]/g, '').slice(0, 10);
  });
})();
</script>
<?php require __DIR__ . '/../../app/views/partials/ntg/footer.php'; ?>
