<?php
declare(strict_types=1);

/**
 * Công khai: gửi đề nghị tổ chức sự kiện. QTV PHẢI xác minh riêng,
 * rồi mới dùng nghiệp vụ cấp tài khoản BTC hiện có.
 */
final class OrganizerRequestService
{
    public function __construct(private PDO $pdo) {}

    public function submit(array $data, int $participantId = 0): int
    {
        $name = trim((string)preg_replace('/\s+/u', ' ', (string)($data['organizer_name'] ?? '')));
        $contact = trim((string)preg_replace('/\s+/u', ' ', (string)($data['contact_name'] ?? '')));
        $email = trim((string)($data['email'] ?? ''));
        $phone = trim((string)($data['phone'] ?? ''));
        $proof = trim((string)($data['proof_url'] ?? ''));
        $intro = trim((string)($data['description'] ?? ''));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            throw new DomainException('Tên đơn vị/Ban tổ chức phải từ 2 đến 150 ký tự.');
        }
        if (mb_strlen($contact) < 2 || mb_strlen($contact) > 150) {
            throw new DomainException('Vui lòng nhập họ tên người liên hệ (2–150 ký tự).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            throw new DomainException('Email liên hệ không hợp lệ.');
        }
        if (!preg_match('/^0[0-9]{9}$/D', $phone)) {
            throw new DomainException('Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng 0.');
        }
        if ($proof !== '' && (mb_strlen($proof) > 255 || !filter_var($proof, FILTER_VALIDATE_URL)
            || !preg_match('~^https?://~i', $proof))) {
            throw new DomainException('Đường dẫn xác minh phải là liên kết http:// hoặc https:// hợp lệ.');
        }
        if (mb_strlen($intro) < 15 || mb_strlen($intro) > 1000) {
            throw new DomainException('Giới thiệu đơn vị hoặc sự kiện dự kiến phải từ 15 đến 1000 ký tự.');
        }

        $stmt = $this->pdo->prepare('SELECT 1 FROM bantochuc WHERE Email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() !== false) {
            throw new DomainException('Email này đã thuộc một tài khoản Ban tổ chức. Bạn có thể đăng nhập bằng tài khoản đó.');
        }
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM hosodangkybantochuc WHERE Email=? AND TrangThai IN ('CHO_DUYET','DANG_XU_LY') LIMIT 1"
        );
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() !== false) {
            throw new DomainException('Email này đã có yêu cầu đang chờ QTV xác minh. Bạn không cần gửi lại.');
        }

        // Ghi yêu cầu và thông báo NTG trong cùng một giao dịch:
        // không thể hiện "đã gửi" nếu yêu cầu không được lưu thành công.
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO hosodangkybantochuc
                 (TenBanToChuc, NguoiLienHe, Email, SoDienThoai, KenhXacMinh, GioiThieu, TrangThai)
                 VALUES (?, ?, ?, ?, ?, ?, 'CHO_DUYET')"
            );
            $stmt->execute([$name, $contact, $email, $phone, $proof ?: null, $intro]);
            $requestId = (int)$this->pdo->lastInsertId();
            if ($participantId > 0) {
                require_once __DIR__ . '/NotificationService.php';
                veneNotifyOrganizerRequestSubmitted($this->pdo, $participantId, $requestId, $name);
            }
            $this->pdo->commit();
            return $requestId;
        } catch (Throwable $ex) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $ex;
        }
    }

    /** QTV xem các yêu cầu, chưa làm thay đổi quyền tài khoản. */
    public function requests(): array
    {
        return $this->pdo->query(
            "SELECT MaYeuCau, TenBanToChuc, NguoiLienHe, Email, SoDienThoai, KenhXacMinh,
                    GioiThieu, TrangThai, MaTaiKhoanDuocCap, TaoLuc, XuLyLuc
             FROM hosodangkybantochuc
             ORDER BY FIELD(TrangThai,'CHO_DUYET','DANG_XU_LY','DA_CAP','TU_CHOI'), TaoLuc DESC
             LIMIT 100"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Chỉ QTV đã liên hệ và xác minh mới được gọi hàm này.
     * Dùng lại AdminService: tạo tên đăng nhập/mật khẩu tự động, gửi SMTP.
     */
    public function approve(int $requestId, AdminService $admin): array
    {
        if ($requestId < 1) throw new DomainException('Yêu cầu không hợp lệ.');

        // Claim duy nhất để tránh hai QTV bấm duyệt cùng một yêu cầu.
        $claim = $this->pdo->prepare(
            "UPDATE hosodangkybantochuc SET TrangThai='DANG_XU_LY'
             WHERE MaYeuCau=? AND TrangThai='CHO_DUYET'"
        );
        $claim->execute([$requestId]);
        if ($claim->rowCount() !== 1) {
            throw new DomainException('Yêu cầu không còn ở trạng thái chờ duyệt.');
        }
        try {
            $stmt = $this->pdo->prepare(
                "SELECT TenBanToChuc, Email, SoDienThoai FROM hosodangkybantochuc
                 WHERE MaYeuCau=? AND TrangThai='DANG_XU_LY'"
            );
            $stmt->execute([$requestId]);
            $request = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$request) throw new DomainException('Không tìm thấy yêu cầu.');

            $created = $admin->createAccount([
                'role' => ROLE_ORGANIZER,
                'name' => $request['TenBanToChuc'],
                'email' => $request['Email'],
                'phone' => $request['SoDienThoai'],
            ]);

            // Không rollback tài khoản/email đã tạo khi việc ghi trạng thái thất bại;
            // ghi nhận lỗi để QTV đối soát thủ công, không tự cấp trùng lần nữa.
            $done = $this->pdo->prepare(
                "UPDATE hosodangkybantochuc SET TrangThai='DA_CAP',
                    MaTaiKhoanDuocCap=?, XuLyLuc=NOW()
                 WHERE MaYeuCau=? AND TrangThai='DANG_XU_LY'"
            );
            $done->execute([$created['id'], $requestId]);
            if ($done->rowCount() !== 1) {
                error_log('VéNè: Account created for organizer request ' . $requestId .
                    ' but could not mark request as approved; account id ' . $created['id']);
                throw new RuntimeException('Tài khoản đã được tạo nhưng chưa cập nhật được trạng thái yêu cầu. Vui lòng kiểm tra danh sách tài khoản, không cấp lại.');
            }
            return $created;
        } catch (Throwable $ex) {
            // Nếu có tài khoản BTC cùng email tức là SMTP đã thành công ở bước tạo;
            // giữ trạng thái xử lý để không cấp trùng khi QTV thử lại.
            $stmt = $this->pdo->prepare(
                "SELECT 1 FROM bantochuc b JOIN hosodangkybantochuc y ON y.Email=b.Email
                 WHERE y.MaYeuCau=? LIMIT 1"
            );
            $stmt->execute([$requestId]);
            if ($stmt->fetchColumn() === false) {
                $this->pdo->prepare(
                    "UPDATE hosodangkybantochuc SET TrangThai='CHO_DUYET'
                     WHERE MaYeuCau=? AND TrangThai='DANG_XU_LY'"
                )->execute([$requestId]);
            }
            throw $ex;
        }
    }

    public function reject(int $requestId): void
    {
        if ($requestId < 1) throw new DomainException('Yêu cầu không hợp lệ.');
        $stmt = $this->pdo->prepare(
            "UPDATE hosodangkybantochuc SET TrangThai='TU_CHOI', XuLyLuc=NOW()
             WHERE MaYeuCau=? AND TrangThai='CHO_DUYET'"
        );
        $stmt->execute([$requestId]);
        if ($stmt->rowCount() !== 1) {
            throw new DomainException('Yêu cầu không còn ở trạng thái chờ duyệt.');
        }
    }
}
