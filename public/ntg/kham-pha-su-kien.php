<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/core/ParticipantService.php';

$ntgTitle = 'Khám phá sự kiện';
$ntgActive = 'kham-pha';
$featuredEvents = [];
$upcomingEvents = [];
$freeEvents = [];
$error = null;

try {
    $pdo = db();
    // Trang Khám phá: tuyển chọn một vài sự kiện thật; trang Sự kiện có bộ lọc đầy đủ.
    $query = 'SELECT s.MaSuKien, s.TenSuKien, s.ThoiGianBatDau,
                     s.DiaDiemToChuc, s.AnhSuKien, s.CoMienPhi, l.TenLoaiSuKien,
                     (SELECT MIN(v.GiaVe) FROM loaive v WHERE v.MaSuKien=s.MaSuKien) AS GiaThapNhat
              FROM sukien s
              JOIN loaisukien l ON l.MaLoaiSuKien=s.MaLoaiSuKien
              WHERE s.DaDang=1 AND s.ThoiGianBatDau>=NOW()
              ORDER BY s.ThoiGianBatDau ASC, s.MaSuKien DESC LIMIT 6';
    $items = $pdo->query($query)->fetchAll();
    // Không lặp lại các sự kiện giữa nhóm nổi bật và nhóm sắp diễn ra.
    $featuredEvents = array_slice($items, 0, 3);
    $upcomingEvents = array_slice($items, 3, 3);

    // Ưu tiên các sự kiện miễn phí chưa hiển thị trong hai nhóm phía trên.
    $shownIds = array_map('intval', array_column($items, 'MaSuKien'));
    $freeQuery = 'SELECT s.MaSuKien, s.TenSuKien, s.ThoiGianBatDau,
                         s.DiaDiemToChuc, s.AnhSuKien, s.CoMienPhi, l.TenLoaiSuKien,
                         (SELECT MIN(v.GiaVe) FROM loaive v WHERE v.MaSuKien=s.MaSuKien) AS GiaThapNhat
                  FROM sukien s
                  JOIN loaisukien l ON l.MaLoaiSuKien=s.MaLoaiSuKien
                  WHERE s.DaDang=1 AND s.CoMienPhi=1 AND s.ThoiGianBatDau>=NOW()';
    if ($shownIds) {
        $freeQuery .= ' AND s.MaSuKien NOT IN (' . implode(',', $shownIds) . ')';
    }
    $freeQuery .= ' ORDER BY s.ThoiGianBatDau ASC, s.MaSuKien DESC LIMIT 3';
    $freeEvents = $pdo->query($freeQuery)->fetchAll();
    // Với dữ liệu mẫu ít sự kiện, vẫn hiển thị được nhóm miễn phí nếu có.
    if (!$freeEvents) {
        $freeEvents = array_slice(array_values(array_filter(
            $items,
            static fn(array $event): bool => (int)$event['CoMienPhi'] === 1
        )), 0, 3);
    }
} catch (PDOException $exception) {
    error_log('NTG discovery query failed: ' . $exception->getMessage());
    $error = 'Không thể tải sự kiện lúc này. Vui lòng thử lại sau.';
}

require __DIR__ . '/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-container ntg-explore-page">
  <section class="ntg-hero" aria-labelledby="hero-title">
    <div class="ntg-hero-content">
      <span class="ntg-hero-eyebrow">Khám phá sự kiện</span>
      <h1 id="hero-title">Thêm trải nghiệm, thêm <em>cảm xúc</em></h1>
      <p>Cùng VéNè khám phá những sự kiện hấp dẫn, từ âm nhạc, nghệ thuật đến thể thao, giải trí và nhiều hơn thế!</p>
      <a class="ntg-hero-button" href="<?= e(url('ntg/su-kien.php')) ?>">Khám phá sự kiện <span aria-hidden="true">→</span></a>
    </div>
    <div class="ntg-hero-art" aria-hidden="true"><span>V</span></div>
  </section>

  <section id="danh-sach" class="ntg-listing ntg-explore-section" aria-labelledby="featured-heading">
    <div class="ntg-section-head">
      <h2 id="featured-heading">SỰ KIỆN NỔI BẬT</h2>
      <a class="ntg-clear" href="<?=e(url('ntg/su-kien.php'))?>">Xem tất cả →</a>
    </div>
    <?php if($error!==null):?>
      <div class="ntg-empty" role="alert"><h3>Không thể tải dữ liệu</h3><p><?=e($error)?></p></div>
    <?php elseif(!$featuredEvents):?>
      <div class="ntg-empty">
        <h3>Chưa có sự kiện sắp diễn ra</h3>
        <p>Sự kiện mới sẽ xuất hiện tại đây khi được Ban tổ chức công khai.</p>
      </div>
    <?php else:?>
      <div class="ntg-catalog-grid ntg-explore-grid">
        <?php foreach($featuredEvents as $event):?>
          <?php require __DIR__ . '/../../app/views/partials/ntg/event-card.php'; ?>
        <?php endforeach;?>
      </div>
    <?php endif;?>
  </section>

  <?php if($error===null && $upcomingEvents):?>
    <section class="ntg-listing ntg-explore-section" aria-labelledby="upcoming-heading">
      <div class="ntg-section-head">
        <h2 id="upcoming-heading">SẮP DIỄN RA</h2>
        <a class="ntg-clear" href="<?=e(url('ntg/su-kien.php?sap_xep=soon'))?>">Xem tất cả →</a>
      </div>
      <div class="ntg-catalog-grid ntg-explore-grid">
        <?php foreach($upcomingEvents as $event):?>
          <?php require __DIR__ . '/../../app/views/partials/ntg/event-card.php'; ?>
        <?php endforeach;?>
      </div>
    </section>
  <?php endif;?>

  <?php if($error===null && $freeEvents):?>
    <section class="ntg-listing ntg-explore-section" aria-labelledby="free-heading">
      <div class="ntg-section-head">
        <h2 id="free-heading">SỰ KIỆN MIỄN PHÍ</h2>
        <a class="ntg-clear" href="<?=e(url('ntg/su-kien.php?gia=free'))?>">Xem tất cả →</a>
      </div>
      <div class="ntg-catalog-grid ntg-explore-grid">
        <?php foreach($freeEvents as $event):?>
          <?php require __DIR__ . '/../../app/views/partials/ntg/event-card.php'; ?>
        <?php endforeach;?>
      </div>
    </section>
  <?php endif;?>

  <?php if($error===null && $featuredEvents):?>
    <div class="ntg-explore-more">
      <a href="<?=e(url('ntg/su-kien.php'))?>">Xem tất cả sự kiện <span aria-hidden="true">→</span></a>
    </div>
  <?php endif;?>
</div>
<?php require __DIR__ . '/../../app/views/partials/ntg/footer.php'; ?>
