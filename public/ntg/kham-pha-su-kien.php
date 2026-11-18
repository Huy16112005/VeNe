<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/core/ParticipantService.php';

$ntgTitle = 'Khám phá sự kiện';
$ntgActive = 'kham-pha';
$q = trim((string)($_GET['q'] ?? ''));
$category = filter_var($_GET['loai'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$category = $category === false ? null : $category;
if (mb_strlen($q, 'UTF-8') > 100) $q = mb_substr($q, 0, 100, 'UTF-8');

$categories = [];
$events = [];
$error = null;
try {
    // Chỉ lấy sự kiện BTC đã công khai, chưa kết thúc. Không giả lập dữ liệu.
    $pdo = db();
    $categories = $pdo->query('SELECT MaLoaiSuKien, TenLoaiSuKien FROM loaisukien ORDER BY TenLoaiSuKien')->fetchAll();

    $sql = 'SELECT s.MaSuKien, s.TenSuKien, s.NoiDungMoTa, s.ThoiGianBatDau,
                   s.ThoiGianKetThuc, s.DiaDiemToChuc, s.AnhSuKien,
                   s.CoMienPhi, l.TenLoaiSuKien,
                   (SELECT MIN(v.GiaVe) FROM loaive v WHERE v.MaSuKien = s.MaSuKien) AS GiaThapNhat,
                   (SELECT MAX(v.GiaVe) FROM loaive v WHERE v.MaSuKien = s.MaSuKien) AS GiaCaoNhat
            FROM sukien s
            JOIN loaisukien l ON l.MaLoaiSuKien = s.MaLoaiSuKien
            WHERE s.DaDang = 1 AND s.ThoiGianKetThuc >= NOW()';
    $params = [];
    if ($q !== '') {
        $sql .= ' AND (s.TenSuKien LIKE :name OR s.DiaDiemToChuc LIKE :place OR s.NoiDungMoTa LIKE :description)';
        $like = '%' . $q . '%';
        $params['name'] = $like;
        $params['place'] = $like;
        $params['description'] = $like;
    }
    if ($category !== null) {
        $sql .= ' AND s.MaLoaiSuKien = :category';
        $params['category'] = $category;
    }
    $sql .= ' ORDER BY s.ThoiGianBatDau ASC, s.MaSuKien DESC LIMIT 60';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $events = $stmt->fetchAll();
} catch (PDOException $exception) {
    error_log('NTG discovery query failed: ' . $exception->getMessage());
    $error = 'Không thể tải sự kiện lúc này. Vui lòng thử lại sau.';
}

/** Tóm tắt địa điểm trên thẻ; trang chi tiết vẫn dùng địa chỉ đầy đủ. */
function ntgCityLabel(?string $venue): string {
    $venue = trim((string)$venue);
    if ($venue === '') return 'Đang cập nhật địa điểm';
    $parts = preg_split('/[,，]/u', $venue);
    $city = trim((string)end($parts));
    return $city !== '' ? $city : $venue;
}

function ntgPrice(array $event): string {
    if ((int)$event['CoMienPhi'] === 1) return 'Miễn phí';
    if ($event['GiaThapNhat'] === null) return 'Đang cập nhật giá vé';
    $lowest = (float)$event['GiaThapNhat'];
    $highest = (float)($event['GiaCaoNhat'] ?? $lowest);
    $format = static fn(float $n): string => number_format($n, 0, ',', '.') . 'đ';
    return $lowest === $highest ? $format($lowest) : $format($lowest) . ' - ' . $format($highest);
}
/**
 * Chỉ hiển thị ảnh từ đường dẫn ảnh công khai, không cho phép URL bên ngoài,
 * đường dẫn lên thư mục cha hoặc truy cập file riêng tư.
 */
function ntgPublicImage(?string $path): ?string {
    if (!$path) return null;
    $path = str_replace('\\', '/', trim($path));
    $path = ltrim($path, '/');
    if (str_contains($path, '..') || preg_match('~^(?:https?:|data:|//)~i', $path)) return null;
    if (str_starts_with($path, 'public/')) $path = substr($path, 7);
    if (!str_starts_with($path, 'assets/images/')) return null;
    $full = dirname(__DIR__) . '/' . $path;
    if (!is_file($full)) return null;
    return url($path);
}
require __DIR__ . '/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-container">
  <section class="ntg-hero" aria-labelledby="hero-title">
    <div class="ntg-hero-content">
      <span class="ntg-hero-eyebrow">Khám phá sự kiện</span>
      <h1 id="hero-title">Thêm trải nghiệm, thêm <em>cảm xúc</em></h1>
      <p>Cùng VéNè khám phá những sự kiện hấp dẫn, từ âm nhạc, nghệ thuật đến thể thao, giải trí và nhiều hơn thế!</p>
      <a class="ntg-hero-button" href="#danh-sach">Khám phá ngay <span aria-hidden="true">→</span></a>
    </div>
    <div class="ntg-hero-art" aria-hidden="true"><span>V</span></div>
  </section>

  <form class="ntg-search-panel" method="get" action="<?= e(url('ntg/kham-pha-su-kien.php')) ?>" role="search">
    <label class="ntg-input-wrap">
      <span aria-hidden="true">⌕</span>
      <span class="sr-only">Tìm tên sự kiện hoặc địa điểm</span>
      <input type="search" name="q" maxlength="100" placeholder="Nhập tên sự kiện, nghệ sĩ, địa điểm..." value="<?= e($q) ?>">
    </label>
    <label class="ntg-select-wrap">
      <span aria-hidden="true">☷</span>
      <span class="sr-only">Loại sự kiện</span>
      <select name="loai">
        <option value="">Tất cả loại sự kiện</option>
        <?php foreach ($categories as $type): ?>
          <option value="<?= (int)$type['MaLoaiSuKien'] ?>" <?= (int)$category === (int)$type['MaLoaiSuKien'] ? 'selected' : '' ?>><?= e($type['TenLoaiSuKien']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="ntg-search-button" type="submit"><span aria-hidden="true">⌕</span> Tìm kiếm</button>
  </form>

  <section id="danh-sach" class="ntg-listing" aria-labelledby="event-heading">
    <div class="ntg-section-head">
      <h2 id="event-heading">DANH MỤC SỰ KIỆN</h2>
      <?php if ($q !== '' || $category !== null): ?><a class="ntg-clear" href="<?= e(url('ntg/kham-pha-su-kien.php#danh-sach')) ?>">Xóa bộ lọc</a><?php endif; ?>
    </div>
    <?php if ($error !== null): ?>
      <div class="ntg-empty" role="alert"><h3>Không thể tải dữ liệu</h3><p><?= e($error) ?></p></div>
    <?php elseif (!$events): ?>
      <div class="ntg-empty">
        <h3><?= $q !== '' || $category !== null ? 'Không tìm thấy sự kiện phù hợp' : 'Chưa có sự kiện công khai' ?></h3>
        <p><?= $q !== '' || $category !== null ? 'Thử thay đổi từ khóa hoặc loại sự kiện.' : 'Sự kiện sẽ xuất hiện ở đây sau khi Ban tổ chức đăng công khai.' ?></p>
      </div>
    <?php else: ?>
      <div class="ntg-event-grid">
        <?php foreach ($events as $event):
          $id = (int)$event['MaSuKien'];
          $detail = url('ntg/chi-tiet-su-kien.php?id=' . $id);
          $image = ntgPublicImage($event['AnhSuKien'] ?? null);
          $fromPrice = (int)$event['CoMienPhi'] === 1 ? 'Miễn phí' : ($event['GiaThapNhat'] === null ? 'Đang cập nhật giá' : 'Từ ' . number_format((float)$event['GiaThapNhat'], 0, ',', '.') . 'đ');
        ?>
          <a class="ntg-event-card" href="<?= e($detail) ?>" aria-label="<?= e('Xem chi tiết ' . $event['TenSuKien']) ?>">
            <div class="ntg-card-image <?= $image ? 'has-image' : '' ?>">
              <?php if ($image): ?><img src="<?= e($image) ?>" alt="<?= e($event['TenSuKien']) ?>" loading="lazy"><?php else: ?><span class="ntg-image-fallback">VéNè <small><?= e($event['TenLoaiSuKien']) ?></small></span><?php endif; ?>
            </div>
            <div class="ntg-card-body">
              <h3><?= e($event['TenSuKien']) ?></h3>
              <p class="ntg-card-price"><?= e($fromPrice) ?></p>
              <p class="ntg-card-meta ntg-card-place-date"><?= e(ntgCityLabel($event['DiaDiemToChuc'] ?? null)) ?> · <?= e(date('d/m/Y', strtotime($event['ThoiGianBatDau']))) ?></p>
             </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../../app/views/partials/ntg/footer.php'; ?>
