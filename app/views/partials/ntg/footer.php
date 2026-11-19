</main>
<footer class="ntg-footer">
  <div class="ntg-footer-inner">
    <div class="ntg-footer-main">
      <div class="ntg-footer-about">
        <a class="ntg-footer-logo" href="<?= e(url('ntg/kham-pha-su-kien.php')) ?>">VéNè</a>
        <p>Khám phá những sự kiện thú vị, đặt vé và nhận mã QR nhanh chóng ngay trên VéNè.</p>
      </div>
      <nav class="ntg-footer-links" aria-label="Liên kết cuối trang">
        <h2>Khám phá</h2>
        <a href="<?= e(url('ntg/kham-pha-su-kien.php')) ?>">Trang chủ</a>
        <a href="<?= e(url('ntg/su-kien.php')) ?>">Danh sách sự kiện</a>
        <a href="<?= e(url('ntg/lich-su-dat-ve.php')) ?>">Lịch sử đặt vé</a>
      </nav>
      <div class="ntg-footer-organizer">
        <span class="ntg-footer-organizer-label">DÀNH CHO BAN TỔ CHỨC</span>
        <h2>Bạn muốn đăng sự kiện?</h2>
        <p>Gửi thông tin đơn vị để Quản trị viên liên hệ xác minh và cấp tài khoản Ban tổ chức trước khi đăng sự kiện.</p>
        <a class="ntg-footer-organizer-button" href="<?= e(url('ntg/dang-ky-ban-to-chuc.php')) ?>">
          Liên hệ đăng ký Ban tổ chức <span aria-hidden="true">→</span>
        </a>
      </div>
    </div>
    <div class="ntg-footer-bottom">
      <span>© <?= date('Y') ?> VéNè</span>
      <span>Tài khoản Ban tổ chức được cấp sau khi QTV xác minh.</span>
    </div>
  </div>
</footer>
</body>
</html>
