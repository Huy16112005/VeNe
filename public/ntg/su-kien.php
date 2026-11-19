<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/core/ParticipantService.php';

$ntgTitle = 'Sự kiện';
$ntgActive = 'su-kien';

$q = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($q, 'UTF-8') > 100) {
    $q = mb_substr($q, 0, 100, 'UTF-8');
}
$category = filter_var($_GET['loai'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$category = $category === false ? null : $category;
$city = trim((string)($_GET['dia_diem'] ?? ''));
if (mb_strlen($city, 'UTF-8') > 100) {
    $city = mb_substr($city, 0, 100, 'UTF-8');
}
$period = (string)($_GET['thoi_gian'] ?? 'all');
if (!in_array($period, ['all', 'week', 'month', 'next_month'], true)) $period = 'all';
$price = (string)($_GET['gia'] ?? 'all');
if (!in_array($price, ['all', 'free', 'under500', 'from500'], true)) $price = 'all';
$sort = (string)($_GET['sap_xep'] ?? 'soon');
if (!in_array($sort, ['soon', 'latest', 'price'], true)) $sort = 'soon';
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = $page === false ? 1 : min($page, 10000);
$pageSize = 12;

$categories = [];
$cities = [];
$events = [];
$total = 0;
$error = null;

try {
    $pdo = db();
    $categories = $pdo->query(
        'SELECT MaLoaiSuKien, TenLoaiSuKien FROM loaisukien ORDER BY TenLoaiSuKien'
    )->fetchAll();
    // Tạo bộ lọc địa điểm từ các sự kiện thật đang công khai.
    $cities = $pdo->query(
        "SELECT DISTINCT TRIM(SUBSTRING_INDEX(DiaDiemToChuc, ',', -1)) AS CityName
         FROM sukien
         WHERE DaDang=1 AND ThoiGianKetThuc>=NOW()
           AND DiaDiemToChuc IS NOT NULL AND TRIM(DiaDiemToChuc)<>''
         ORDER BY CityName"
    )->fetchAll(PDO::FETCH_COLUMN);
    if ($city !== '' && !in_array($city, $cities, true)) $city = '';

    $where = ['s.DaDang=1', 's.ThoiGianKetThuc>=NOW()'];
    $params = [];
    if ($q !== '') {
        $where[] = '(s.TenSuKien LIKE :qname OR s.DiaDiemToChuc LIKE :qplace OR s.NoiDungMoTa LIKE :qdesc)';
        $like = '%' . $q . '%';
        $params['qname'] = $like;
        $params['qplace'] = $like;
        $params['qdesc'] = $like;
    }
    if ($category !== null) {
        $where[] = 's.MaLoaiSuKien=:category';
        $params['category'] = $category;
    }
    if ($city !== '') {
        $where[] = "TRIM(SUBSTRING_INDEX(s.DiaDiemToChuc, ',', -1))=:city";
        $params['city'] = $city;
    }
    if ($period === 'week') {
        $where[] = 's.ThoiGianBatDau>=NOW() AND s.ThoiGianBatDau<DATE_ADD(NOW(), INTERVAL 7 DAY)';
    } elseif ($period === 'month') {
        $where[] = 's.ThoiGianBatDau>=NOW() AND s.ThoiGianBatDau<DATE_ADD(NOW(), INTERVAL 30 DAY)';
    } elseif ($period === 'next_month') {
        $where[] = "s.ThoiGianBatDau>=DATE_FORMAT(DATE_ADD(CURRENT_DATE(), INTERVAL 1 MONTH), '%Y-%m-01')
                    AND s.ThoiGianBatDau<DATE_FORMAT(DATE_ADD(CURRENT_DATE(), INTERVAL 2 MONTH), '%Y-%m-01')";
    }
    if ($price === 'free') {
        $where[] = 's.CoMienPhi=1';
    } elseif ($price === 'under500') {
        $where[] = '(s.CoMienPhi=1 OR EXISTS (
            SELECT 1 FROM loaive vl WHERE vl.MaSuKien=s.MaSuKien AND vl.GiaVe<500000
        ))';
    } elseif ($price === 'from500') {
        $where[] = 's.CoMienPhi=0 AND EXISTS (
            SELECT 1 FROM loaive vl WHERE vl.MaSuKien=s.MaSuKien
        ) AND NOT EXISTS (
            SELECT 1 FROM loaive vl WHERE vl.MaSuKien=s.MaSuKien AND vl.GiaVe<500000
        )';
    }

    $whereSql = implode(' AND ', $where);
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM sukien s WHERE ' . $whereSql);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    $maxPage = max(1, (int)ceil($total / $pageSize));
    $page = min($page, $maxPage);
    $offset = ($page - 1) * $pageSize;

    $orderSql = match ($sort) {
        'latest' => 's.ThoiGianBatDau DESC, s.MaSuKien DESC',
        'price' => 'CASE WHEN s.CoMienPhi=1 THEN 0 ELSE COALESCE(
            (SELECT MIN(lp.GiaVe) FROM loaive lp WHERE lp.MaSuKien=s.MaSuKien), 999999999999
        ) END ASC, s.ThoiGianBatDau ASC, s.MaSuKien DESC',
        default => 's.ThoiGianBatDau ASC, s.MaSuKien DESC'
    };

    $sql = 'SELECT s.MaSuKien, s.TenSuKien, s.ThoiGianBatDau,
                   s.DiaDiemToChuc, s.AnhSuKien, s.CoMienPhi,
                   l.TenLoaiSuKien,
                   (SELECT MIN(v.GiaVe) FROM loaive v WHERE v.MaSuKien=s.MaSuKien) AS GiaThapNhat
            FROM sukien s
            JOIN loaisukien l ON l.MaLoaiSuKien=s.MaLoaiSuKien
            WHERE ' . $whereSql . '
            ORDER BY ' . $orderSql . ' LIMIT ' . $pageSize . ' OFFSET ' . (int)$offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $events = $stmt->fetchAll();
} catch (PDOException $exception) {
    error_log('NTG events catalog query failed: ' . $exception->getMessage());
    $error = 'Không thể tải danh sách sự kiện lúc này. Vui lòng thử lại sau.';
}

function ntgCatalogCity(?string $venue): string {
    $venue = trim((string)$venue);
    if ($venue === '') return 'Đang cập nhật địa điểm';
    $parts = preg_split('/[,，]/u', $venue);
    $last = trim((string)end($parts));
    return $last !== '' ? $last : $venue;
}

function ntgCatalogPageUrl(int $pageNumber): string {
    $params = $_GET;
    $params['page'] = $pageNumber;
    return url('ntg/su-kien.php') . '?' . http_build_query($params);
}

$hasFilters = $q !== '' || $category !== null || $city !== '' || $period !== 'all' || $price !== 'all' || $sort !== 'soon';
require __DIR__ . '/../../app/views/partials/ntg/header.php';
?>
<div class="ntg-catalog">
  <header class="ntg-catalog-header">
    <h1>Sự kiện</h1>
  </header>

  <form class="ntg-catalog-filters" method="get" action="<?=e(url('ntg/su-kien.php'))?>" role="search">
    <label class="ntg-catalog-search">
      <span class="ntg-catalog-field-label">Tìm kiếm</span>
      <span class="ntg-catalog-input-shell">
        <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
        <input type="search" name="q" maxlength="100" placeholder="Tên sự kiện, nghệ sĩ, địa điểm..." value="<?=e($q)?>">
      </span>
    </label>
    <label>
      <span class="ntg-catalog-field-label">Danh mục</span>
      <select name="loai">
        <option value="">Tất cả danh mục</option>
        <?php foreach ($categories as $type): ?>
          <option value="<?=(int)$type['MaLoaiSuKien']?>" <?= $category===(int)$type['MaLoaiSuKien']?'selected':''?>><?=e($type['TenLoaiSuKien'])?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>
      <span class="ntg-catalog-field-label">Địa điểm</span>
      <select name="dia_diem">
        <option value="">Toàn quốc</option>
        <?php foreach ($cities as $item): ?>
          <option value="<?=e($item)?>" <?= $city===$item?'selected':''?>><?=e($item)?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>
      <span class="ntg-catalog-field-label">Thời gian</span>
      <select name="thoi_gian">
        <option value="all" <?=$period==='all'?'selected':''?>>Mọi thời gian</option>
        <option value="week" <?=$period==='week'?'selected':''?>>7 ngày tới</option>
        <option value="month" <?=$period==='month'?'selected':''?>>30 ngày tới</option>
        <option value="next_month" <?=$period==='next_month'?'selected':''?>>Tháng sau</option>
      </select>
    </label>
    <label>
      <span class="ntg-catalog-field-label">Giá vé</span>
      <select name="gia">
        <option value="all" <?=$price==='all'?'selected':''?>>Tất cả mức giá</option>
        <option value="free" <?=$price==='free'?'selected':''?>>Miễn phí</option>
        <option value="under500" <?=$price==='under500'?'selected':''?>>Có vé dưới 500.000đ</option>
        <option value="from500" <?=$price==='from500'?'selected':''?>>Từ 500.000đ</option>
      </select>
    </label>
    <div class="ntg-catalog-filter-actions">
      <button type="submit">Tìm sự kiện</button>
      <?php if ($hasFilters): ?><a href="<?=e(url('ntg/su-kien.php'))?>">Xóa lọc</a><?php endif; ?>
    </div>
  </form>

  <section class="ntg-catalog-results" aria-labelledby="catalog-results-title">
    <div class="ntg-catalog-results-header">
      <div class="ntg-catalog-results-label">
        <h2 id="catalog-results-title">Tất cả sự kiện</h2>
        <?php if($error===null):?><span><?=number_format($total,0,',','.')?> sự kiện</span><?php endif;?>
      </div>
      <form method="get" action="<?=e(url('ntg/su-kien.php'))?>" class="ntg-catalog-sort">
        <?php if($q!==''):?><input type="hidden" name="q" value="<?=e($q)?>"><?php endif;?>
        <?php if($category!==null):?><input type="hidden" name="loai" value="<?=$category?>"><?php endif;?>
        <?php if($city!==''):?><input type="hidden" name="dia_diem" value="<?=e($city)?>"><?php endif;?>
        <?php if($period!=='all'):?><input type="hidden" name="thoi_gian" value="<?=e($period)?>"><?php endif;?>
        <?php if($price!=='all'):?><input type="hidden" name="gia" value="<?=e($price)?>"><?php endif;?>
        <label for="ntg-catalog-sort-input">Sắp xếp:</label>
        <select id="ntg-catalog-sort-input" name="sap_xep" onchange="this.form.requestSubmit()">
          <option value="soon" <?=$sort==='soon'?'selected':''?>>Sắp diễn ra</option>
          <option value="latest" <?=$sort==='latest'?'selected':''?>>Thời gian xa nhất</option>
          <option value="price" <?=$sort==='price'?'selected':''?>>Giá tăng dần</option>
        </select>
        <noscript><button type="submit">Áp dụng</button></noscript>
      </form>
    </div>

    <?php if($error!==null):?>
      <div class="ntg-empty" role="alert"><h3>Không thể tải dữ liệu</h3><p><?=e($error)?></p></div>
    <?php elseif(!$events):?>
      <div class="ntg-empty">
        <h3>Không tìm thấy sự kiện phù hợp</h3>
        <p>Hãy thay đổi từ khóa hoặc bộ lọc để tìm sự kiện khác.</p>
        <a class="ntg-catalog-reset" href="<?=e(url('ntg/su-kien.php'))?>">Xem tất cả sự kiện</a>
      </div>
    <?php else:?>
      <div class="ntg-catalog-grid">
        <?php foreach($events as $event):
          $id=(int)$event['MaSuKien'];
          $detail=url('ntg/chi-tiet-su-kien.php?id='.$id);
          $image=ntgImageUrl($event['AnhSuKien']??null);
          $free=(int)$event['CoMienPhi']===1;
          $amount=$event['GiaThapNhat'];
          $priceLabel=$free?'Miễn phí':($amount===null?'Đang cập nhật giá vé':'Từ '.ntgMoney((float)$amount));
        ?>
          <a class="ntg-event-card ntg-catalog-card" href="<?=e($detail)?>" aria-label="<?=e('Xem chi tiết '.$event['TenSuKien'])?>">
            <div class="ntg-card-image <?= $image?'has-image':'' ?>">
              <?php if($image):?>
                <img src="<?=e($image)?>" alt="<?=e($event['TenSuKien'])?>" loading="lazy">
              <?php else:?>
                <span class="ntg-image-fallback">VéNè <small><?=e($event['TenLoaiSuKien'])?></small></span>
              <?php endif;?>
              <span class="ntg-catalog-card-category"><?=e($event['TenLoaiSuKien'])?></span>
            </div>
            <div class="ntg-card-body">
              <h3><?=e($event['TenSuKien'])?></h3>
              <p class="ntg-catalog-card-meta">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/></svg>
                <?=e(date('d/m/Y · H:i',strtotime($event['ThoiGianBatDau'])))?>
              </p>
              <p class="ntg-catalog-card-meta">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                <?=e(ntgCatalogCity($event['DiaDiemToChuc']??null))?>
              </p>
              <div class="ntg-catalog-card-bottom">
                <strong><?=e($priceLabel)?></strong>
                <span>Xem chi tiết <span aria-hidden="true">→</span></span>
              </div>
            </div>
          </a>
        <?php endforeach;?>
      </div>
      <?php if($total>$pageSize):?>
        <nav class="ntg-catalog-pagination" aria-label="Phân trang sự kiện">
          <?php if($page>1):?><a href="<?=e(ntgCatalogPageUrl($page-1))?>">← Trước</a><?php endif;?>
          <span>Trang <?=$page?> / <?=max(1,(int)ceil($total/$pageSize))?></span>
          <?php if($page<$maxPage):?><a href="<?=e(ntgCatalogPageUrl($page+1))?>">Tiếp →</a><?php endif;?>
        </nav>
      <?php endif;?>
    <?php endif;?>
  </section>
</div>
<?php require __DIR__ . '/../../app/views/partials/ntg/footer.php'; ?>
