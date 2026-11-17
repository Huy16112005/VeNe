<?php
require_once __DIR__ . '/../../app/core/bootstrap.php';
require_once __DIR__ . '/../../app/core/EventImageUpload.php';
$svc=service(); $id=isset($_GET['id'])?(int)$_GET['id']:null;
$event=$id?$svc->event($id):['TenSuKien'=>'','MaLoaiSuKien'=>'','ThoiGianBatDau'=>'','ThoiGianKetThuc'=>'','SoVeToiDa'=>'','DiaDiemToChuc'=>'','NoiDungMoTa'=>'','CoMienPhi'=>'1'];
$descriptionGuide = "Giới thiệu sự kiện:\n[Tóm tắt ngắn gọn về sự kiện: nội dung chính, điểm đặc sắc và lý do người tham gia không nên bỏ lỡ]\n\nChi tiết sự kiện:\n- Chương trình chính: [Liệt kê những hoạt động nổi bật và lịch trình nếu có]\n- Khách mời: [Thông tin về nghệ sĩ, diễn giả hoặc khách mời]\n- Trải nghiệm đặc biệt: [Workshop, khu trải nghiệm hoặc ưu đãi nếu có]\n\nĐiều khoản và điều kiện:\n[Điều kiện tham gia và các lưu ý dành cho người mua vé]";
if (!$id && ($_SERVER['REQUEST_METHOD']??'GET')!=='POST') $event['NoiDungMoTa']=$descriptionGuide;
$published=$id && (int)$event['DaDang']===1;
$editTypes=$id ? $svc->ticketTypes($id) : [];
$draftFreeQty=$id && $editTypes ? (int)$editTypes[0]['SoLuongVe'] : '';
$originalEvent=$event;$now=new DateTimeImmutable();$window=OrganizerService::startWindow($now);
$timeLocked=$id && (new DateTimeImmutable($originalEvent['ThoiGianBatDau'])<=$now || (int)$originalEvent['TrangThaiSuKien']>0);
$error='';$fieldErrors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $upload = new EventImageUpload();
    try {
        verify_csrf();
        $images = $upload->process($_FILES);
        if (empty($images['poster']) && (!$id || empty($originalEvent['AnhSuKien']))) {
            throw new DomainException('Vui lòng tải ảnh poster sự kiện.');
        }
        if (empty($images['seatmap']) && (!$id || empty($originalEvent['AnhSoDoChonNgoi']))) {
            throw new DomainException('Vui lòng tải ảnh sơ đồ chỗ ngồi.');
        }
        $saved = $svc->saveEvent($_POST, $id, $images);
        flash($id?'Đã cập nhật sự kiện.':'Đã tạo sự kiện. Sự kiện đang chờ đăng tải và chưa công khai.');
        redirect('btc/danh-sach-su-kien.php');
    } catch (DomainException $ex) {
        $upload->cleanup();
        $error=$ex->getMessage();
        $fieldErrors=$ex instanceof FormValidationException?$ex->errors():[];
        $event=array_merge($event,$_POST);
    } catch (Throwable $ex) {
        $upload->cleanup();
        throw $ex;
    }
}
$categories=$svc->categories();
page_start($id?'Chỉnh sửa sự kiện':'Thêm sự kiện mới','events');
?>
<section class="panel page-heading"><div><h1><?= $id?'Chỉnh sửa sự kiện':'Thêm sự kiện mới' ?></h1><p><?= $id?'Cập nhật thông tin và lịch tổ chức.':'Hoàn thiện thông tin, lưu bản nháp rồi đăng tải khi sẵn sàng.' ?></p></div><a class="button outline" href="<?= e(url('btc/danh-sach-su-kien.php')) ?>">Quay lại</a></section>
<?php if ($error): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if (!$categories): ?><div class="notice error">Chưa có loại sự kiện. Cần thêm danh mục vào bảng loaisukien trước khi tạo sự kiện.</div><?php endif; ?>
<form class="panel event-form" method="post" enctype="multipart/form-data" id="event-form" data-server-now="<?= $now->getTimestamp()*1000 ?>" data-time-locked="<?= $timeLocked?'1':'0' ?>" data-server-errors="<?= e(json_encode($fieldErrors,JSON_UNESCAPED_UNICODE)) ?>"><?= csrf_field() ?><h2 class="section-title">THÔNG TIN SỰ KIỆN</h2>
<div class="form-grid">
<label class="full">Ảnh poster sự kiện * (JPG, PNG hoặc WebP; tối đa 5 MB)
<input type="file" name="poster" accept="image/jpeg,image/png,image/webp" <?= empty($originalEvent['AnhSuKien']) ? 'required' : '' ?>>
<span class="field-help">Poster hiển thị trên thẻ sự kiện và trang chi tiết. Bỏ trống để giữ ảnh cũ khi chỉnh sửa.</span>
<?php if($id && !empty($event['AnhSuKien'])): ?><span class="field-help">Ảnh poster hiện tại: <?= e(basename($event['AnhSuKien'])) ?></span><?php endif; ?>
</label>
<label class="full">Ảnh sơ đồ chỗ ngồi * (JPG, PNG hoặc WebP; tối đa 5 MB)
<input type="file" name="seatmap" accept="image/jpeg,image/png,image/webp" <?= empty($originalEvent['AnhSoDoChonNgoi']) ? 'required' : '' ?>>
<span class="field-help">Hiển thị trong chi tiết sự kiện để NTG tham khảo khu vực vé. Bỏ trống để giữ ảnh cũ.</span>
<?php if($id && !empty($event['AnhSoDoChonNgoi'])): ?><span class="field-help">Ảnh sơ đồ hiện tại: <?= e(basename($event['AnhSoDoChonNgoi'])) ?></span><?php endif; ?>
</label>
</div><div class="form-grid">
<label>Tên sự kiện *<input name="TenSuKien" required maxlength="200" value="<?= e($event['TenSuKien']) ?>" placeholder="Nhập tên sự kiện"></label>
<label>Loại sự kiện *<select name="MaLoaiSuKien" required><option value="">Chọn loại sự kiện</option><?php foreach($categories as $c): ?><option value="<?= (int)$c['MaLoaiSuKien'] ?>" <?= (string)$event['MaLoaiSuKien']===(string)$c['MaLoaiSuKien']?'selected':'' ?>><?= e($c['TenLoaiSuKien']) ?></option><?php endforeach; ?></select></label>
<?php foreach(['ThoiGianBatDau'=>'Thời gian bắt đầu','ThoiGianKetThuc'=>'Thời gian kết thúc'] as $key=>$label): $dateValue=$timeLocked?$originalEvent[$key]:$event[$key]; ?><label><?= $label ?> *<input type="datetime-local" name="<?= $key ?>" required value="<?= e($dateValue?date('Y-m-d\TH:i',strtotime($dateValue)):'') ?>" <?= $timeLocked?'readonly':'' ?> <?php if($key==='ThoiGianBatDau' && !$timeLocked): ?>min="<?= $window['min']->format('Y-m-d\TH:i') ?>" max="<?= $window['max']->format('Y-m-d\TH:i') ?>"<?php endif; ?>><span class="field-help"><?= $timeLocked?'Sự kiện đã/đang diễn ra, không thay đổi lịch.':($key==='ThoiGianBatDau'?'Chọn từ '.$window['min']->format('d/m/Y').' đến '.$window['max']->format('d/m/Y').' (3–180 ngày).':'Phải lớn hơn thời gian bắt đầu.') ?> Giờ Việt Nam (UTC+7).</span></label><?php endforeach; ?>
<label>Số người tối đa *<input type="number" name="SoVeToiDa" min="1" max="1000000" required value="<?= e($event['SoVeToiDa']) ?>" placeholder="Nhập số lượng tối đa"></label>
<label>Địa điểm tổ chức *<input name="DiaDiemToChuc" required maxlength="255" value="<?= e($event['DiaDiemToChuc']) ?>" placeholder="Địa chỉ, tên địa điểm..."></label>
<label class="full">Thông tin sự kiện *<textarea name="NoiDungMoTa" maxlength="30000" rows="13" required placeholder="Nhập thông tin sự kiện..."><?= e($event['NoiDungMoTa']) ?></textarea></label>
<fieldset class="full"><legend>Hình thức vé *</legend><div class="radio-row"><label><input type="radio" name="CoMienPhi" value="1" <?= (int)$event['CoMienPhi']===1?'checked':'' ?> <?= $published?'disabled':'' ?>> Miễn phí</label><label><input type="radio" name="CoMienPhi" value="0" <?= (int)$event['CoMienPhi']===0?'checked':'' ?> <?= $published?'disabled':'' ?>> Có phí</label></div><?php if($published): ?><input type="hidden" name="CoMienPhi" value="<?= (int)$event['CoMienPhi'] ?>"><?php endif; ?></fieldset></div>
<?php if (!$published): ?>
<section id="free-section" class="ticket-editor"><h3>Vé miễn phí</h3><label>Số lượng vé phát hành *<input type="number" name="free_quantity" min="1" max="1000000" value="<?= e($_POST['free_quantity']??$draftFreeQty) ?>" placeholder="Nhập số lượng vé phát hành"></label></section>
<section id="paid-section"><div id="ticket-editors">
<?php $types=$_POST['types']??($id && $editTypes ? $editTypes : [['TenLoaiVe'=>'','GiaVe'=>'','SoLuongVe'=>'','MoTa'=>'']]); foreach($types as $i=>$type): ?>
<article class="ticket-editor"><input type="hidden" data-name="MaLoaiVe" name="types[<?= (int)$i ?>][MaLoaiVe]" value="<?= e($type['MaLoaiVe']??'') ?>"><div class="ticket-top"><h3>Thiết lập loại vé <span class="ticket-number"><?= (int)$i+1 ?></span></h3><button class="small danger remove-type" type="button" aria-label="Xóa loại vé">×</button></div><div class="form-grid"><label class="full">Tên loại vé *<input data-name="TenLoaiVe" name="types[<?= (int)$i ?>][TenLoaiVe]" maxlength="100" value="<?= e($type['TenLoaiVe']??'') ?>" placeholder="Ví dụ: Tiêu chuẩn, VIP"></label><label>Giá vé (VNĐ) *<input data-name="GiaVe" type="number" step="0.01" min="0.01" max="9999999999.99" name="types[<?= (int)$i ?>][GiaVe]" value="<?= e($type['GiaVe']??'') ?>" placeholder="Nhập giá vé"></label><label>Số lượng vé *<input data-name="SoLuongVe" type="number" min="1" max="1000000" name="types[<?= (int)$i ?>][SoLuongVe]" value="<?= e($type['SoLuongVe']??'') ?>" placeholder="Nhập số lượng"></label><label class="full">Mô tả loại vé *<textarea data-name="MoTa" name="types[<?= (int)$i ?>][MoTa]" maxlength="10000" rows="2"><?= e($type['MoTa']??'') ?></textarea></label></div></article>
<?php endforeach; ?></div><button class="secondary" type="button" id="add-type">＋ Thêm loại vé</button><p class="hint">Tổng số lượng các loại vé không được vượt quá số người tối đa.</p></section>
<?php else: ?>
<section class="panel"><h2 class="section-title">CÁC LOẠI VÉ (ĐÃ KHÓA)</h2>
<p class="hint">Sự kiện đã công khai. Không thể thêm, sửa hoặc xóa loại vé.</p>
<div class="table-wrap"><table><thead><tr><th>Loại vé</th><th>Giá</th><th>Số lượng</th><th>Đã phát hành</th></tr></thead><tbody>
<?php foreach($editTypes as $type): ?><tr><td><?=e($type['TenLoaiVe'])?></td><td><?=money($type['GiaVe'])?></td><td><?=(int)$type['SoLuongVe']?></td><td><?=(int)$type['DaPhatHanh']?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php endif; ?>
<div class="form-actions"><a class="button secondary" href="<?= e(url('btc/danh-sach-su-kien.php')) ?>">Hủy</a><button type="submit" <?= !$categories?'disabled':'' ?>><?= $id?'Lưu thay đổi':'Lưu sự kiện' ?></button></div></form>
<script src="<?= e(url('assets/js/btc/them-su-kien.js')) ?>" defer></script><?php page_end(); ?>
