<?php
declare(strict_types=1);

/**
 * Chỉ nhận hai ảnh sự kiện do BTC tải lên, lưu dưới thư mục public.
 * Không dùng tên tệp người dùng cung cấp để tránh path traversal/ghi đè.
 */
final class EventImageUpload {
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const FIELDS = ['poster' => 'Ảnh poster', 'seatmap' => 'Ảnh sơ đồ chỗ ngồi'];
    private const MIME_EXT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private array $created = [];

    public function process(array $files): array {
        $paths = ['poster' => null, 'seatmap' => null];
        try {
            foreach (self::FIELDS as $field => $label) {
                if (!isset($files[$field]) || !is_array($files[$field])) continue;
                $file = $files[$field];
                $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
                if ($error === UPLOAD_ERR_NO_FILE) continue;
                if ($error !== UPLOAD_ERR_OK) {
                    throw new DomainException('Tải '.$label.' thất bại. Kiểm tra dung lượng và thử lại.');
                }
                $size = (int)($file['size'] ?? 0);
                $tmp = $file['tmp_name'] ?? '';
                if ($size <= 0 || $size > self::MAX_BYTES || !is_string($tmp) || !is_uploaded_file($tmp)) {
                    throw new DomainException($label.' phải là ảnh hợp lệ, dung lượng tối đa 5 MB.');
                }
                // Xác minh định dạng từ nội dung, không tin đuôi hoặc Content-Type phía trình duyệt.
                $image = @getimagesize($tmp);
                if ($image === false || empty($image[0]) || empty($image[1]) || $image[0] > 10000 || $image[1] > 10000) {
                    throw new DomainException($label.' không phải ảnh hợp lệ hoặc có kích thước quá lớn.');
                }
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
                if (!isset(self::MIME_EXT[$mime])) {
                    throw new DomainException($label.' chỉ nhận JPG, PNG hoặc WebP.');
                }
                $folder = dirname(__DIR__, 2).'/public/assets/images/events';
                if (!is_dir($folder) && !@mkdir($folder, 0755, true) && !is_dir($folder)) {
                    throw new RuntimeException('Không thể tạo thư mục lưu ảnh sự kiện.');
                }
                $filename = $field.'-'.bin2hex(random_bytes(16)).'.'.self::MIME_EXT[$mime];
                $destination = $folder.'/'.$filename;
                if (!move_uploaded_file($tmp, $destination)) {
                    throw new RuntimeException('Không thể lưu ảnh sự kiện.');
                }
                @chmod($destination, 0644);
                $this->created[] = $destination;
                $paths[$field] = 'assets/images/events/'.$filename;
            }
            return $paths;
        } catch (Throwable $e) {
            $this->cleanup();
            throw $e;
        }
    }

    public function cleanup(): void {
        foreach ($this->created as $path) {
            if (is_file($path)) @unlink($path);
        }
        $this->created = [];
    }
}
