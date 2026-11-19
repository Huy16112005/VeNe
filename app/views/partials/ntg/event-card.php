<?php
/** Thẻ sự kiện dùng chung cho Khám phá và Sự kiện. */
$id = (int)$event['MaSuKien'];
$detail = url('ntg/chi-tiet-su-kien.php?id=' . $id);
$image = ntgImageUrl($event['AnhSuKien'] ?? null);
$free = (int)$event['CoMienPhi'] === 1;
$amount = $event['GiaThapNhat'] ?? null;
$priceLabel = $free ? 'Miễn phí' : ($amount === null ? 'Đang cập nhật giá vé' : 'Từ ' . ntgMoney((float)$amount));
$venue = trim((string)($event['DiaDiemToChuc'] ?? ''));
$venueParts = preg_split('/[,，]/u', $venue);
$cityLabel = trim((string)end($venueParts));
if ($cityLabel === '') $cityLabel = 'Đang cập nhật địa điểm';
?>
<a class="ntg-event-card ntg-catalog-card" href="<?=e($detail)?>" aria-label="<?=e('Xem chi tiết '.$event['TenSuKien'])?>">
  <div class="ntg-card-image <?=$image ? 'has-image' : ''?>">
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
      <?=e($cityLabel)?>
    </p>
    <div class="ntg-catalog-card-bottom">
      <strong><?=e($priceLabel)?></strong>
      <span>Xem chi tiết <span aria-hidden="true">→</span></span>
    </div>
  </div>
</a>
