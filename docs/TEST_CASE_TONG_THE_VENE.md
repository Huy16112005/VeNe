# VéNè – Bộ test case tích hợp NTG / BTC / QTV / SePay

**Phiên bản:** nhánh `qtv-auth-tich-hop` • **Ngày lập:** 17/11/2026  
**Trạng thái:** đã thiết kế, **chưa chạy trên XAMPP/MySQL thật**. Mỗi dòng bên dưới là một ca kiểm thử, không phải kết quả đã đạt.

## 0. Nguyên tắc và chuẩn bị

- Dùng **CSDL thử nghiệm**, sao lưu CSDL `ql-su-kien` trước khi tạo/sửa/xóa tài khoản, sự kiện hoặc đơn.
- Đồng bộ code nhánh `qtv-auth-tich-hop`, chạy **một lần** `database/migrations/002-order-reservation-expiry.sql`. Kiểm tra bằng `php scripts/kiem-tra-tich-hop.php`.
- Chuẩn bị 3 tài khoản riêng: **NTG**, **BTC**, **QTV** và ít nhất một sự kiện công khai trong tương lai với loại vé miễn phí và có phí; một sự kiện chưa công khai, một sự kiện đã bắt đầu; loại vé có sức chứa nhỏ để thử hết vé.
- SePay chỉ dùng **Sandbox**, IPN đã cấu hình khóa riêng và tunnel HTTPS đang hoạt động. Tuyệt đối không dùng chuyển khoản thật hay ghi khóa bí mật vào báo cáo/test.
- Kiểm tra đồng thời **giao diện**, **CSDL**, **quyền truy cập** và **không phát sinh tác dụng phụ**. Không mặc định lỗi do IPN chậm là thanh toán thất bại.
- **Cách ghi kết quả:** `Chưa chạy / Pass / Fail / Blocked`, kèm dữ liệu test, ngày chạy, ảnh/log và mã lỗi. `Blocked` dùng khi thiếu migration/tunnel/cấu hình.
- **P0:** lỗi bảo mật, tiền, tồn vé, quyền truy cập hoặc check-in. **P1:** nghiệp vụ quan trọng. **P2:** hiển thị/lọc/trải nghiệm.
- Trước khi chạy test thời hạn 15 phút, kiểm tra đồng hồ PHP/MySQL (Asia/Ho_Chi_Minh). Chỉ hủy đơn khi an toàn; nếu SePay không xác nhận hủy thì phải giữ vé để đối soát.

## 1. Đăng nhập và phân quyền

| ID | Ưu tiên | Các bước / dữ liệu | Kết quả mong đợi | Kết quả |
|---|---|---|---|---|
| AUTH-01 | P0 | Đăng nhập đúng tài khoản NTG qua `auth/dang-nhap.php`. | Vào khu vực NTG, session nhận đúng tài khoản. | Chưa chạy |
| AUTH-02 | P0 | Đăng nhập đúng BTC. | Chuyển vào `btc/tong-quan.php`. | Chưa chạy |
| AUTH-03 | P0 | Đăng nhập đúng QTV. | Chuyển vào `qtv/tong-quan.php`. | Chưa chạy |
| AUTH-04 | P0 | Nhập mật khẩu sai hoặc tài khoản không tồn tại. | Không tạo phiên đăng nhập; có thông báo lỗi. | Chưa chạy |
| AUTH-05 | P1 | Thử đăng nhập sai hơn 10 lần trong 5 phút trong cùng phiên. | Kích hoạt giới hạn thử đăng nhập. | Chưa chạy |
| AUTH-06 | P0 | Đăng xuất NTG, đăng nhập BTC rồi QTV trên cùng trình duyệt. | Không còn session hoặc quyền của vai trò trước. | Chưa chạy |
| AUTH-07 | P0 | NTG/BTC truy cập trực tiếp `qtv/quan-ly-tai-khoan.php` và `qtv/thong-ke.php`. | Từ chối truy cập (403) hoặc yêu cầu đăng nhập; không lộ dữ liệu QTV. | Chưa chạy |
| AUTH-08 | P0 | NTG/QTV truy cập các URL quản lý sự kiện, check-in BTC. | Không có quyền đọc/ghi sự kiện hoặc check-in của BTC. | Chưa chạy |
| AUTH-09 | P0 | Gửi POST thao tác quản trị/check-in không có CSRF hoặc token sai. | Bị từ chối, dữ liệu không thay đổi. | Chưa chạy |
| AUTH-10 | P1 | Đăng xuất rồi dùng nút Back hoặc URL của trang QTV trước đó. | Không truy cập được nội dung cần xác thực. | Chưa chạy |

## 2. NTG – khám phá, đặt vé và lịch sử

| ID | Ưu tiên | Các bước / dữ liệu | Kết quả mong đợi | Kết quả |
|---|---|---|---|---|
| NTG-01 | P1 | Mở trang khám phá và chi tiết sự kiện đã công khai. | Thông tin BTC, địa điểm, thời gian, loại vé hiển thị đúng. | Chưa chạy |
| NTG-02 | P0 | Truy cập URL chi tiết sự kiện chưa công khai hoặc ID không tồn tại. | Không được đặt vé; trang trả trạng thái không tìm thấy. | Chưa chạy |
| NTG-03 | P1 | Tăng/giảm số lượng vé trong giới hạn 0–10, chuyển xác nhận. | Hiển thị loại vé, số lượng, tiền tính chính xác. | Chưa chạy |
| NTG-04 | P0 | Bỏ trống toàn bộ số lượng rồi xác nhận. | Không tạo hóa đơn hoặc vé. | Chưa chạy |
| NTG-05 | P0 | Thử gửi số lượng âm, ký tự lạ, trên 10, ID loại vé của sự kiện khác (sửa POST). | Máy chủ từ chối; không tạo đơn. | Chưa chạy |
| NTG-06 | P0 | Mở trang xác nhận nhưng **chưa** bấm “Tiếp tục thanh toán”. | Chưa tạo hóa đơn, chưa giữ vé. | Chưa chạy |
| NTG-07 | P0 | Bấm “Tiếp tục thanh toán” với vé trả phí. | Tạo một `hoadon=CHO_THANH_TOAN`, `dangky`, vé QR riêng; số lượng còn bán giảm. | Chưa chạy |
| NTG-08 | P0 | Lặp lại thao tác đặt **cùng loại/số lượng** khi có đơn đang chờ của chính NTG. | Quay về đúng hóa đơn cũ, không giữ thêm vé hoặc tạo đơn mới. | Chưa chạy |
| NTG-09 | P1 | Thay đổi loại/số lượng khi đang có hóa đơn chờ cho cùng sự kiện. | Thông báo hoàn tất đơn cũ trước; không tạo thêm đơn. | Chưa chạy |
| NTG-10 | P0 | Hai NTG đồng thời đặt loại vé chỉ còn 1 suất. | Tối đa một lượt thành công; không phát hành vượt `SoLuongVe` hoặc `SoVeToiDa`. | Chưa chạy |
| NTG-11 | P0 | Đặt vé của sự kiện đã bắt đầu. | Hệ thống từ chối tạo đơn mới. | Chưa chạy |
| NTG-12 | P0 | Đặt vé miễn phí. | Hóa đơn được xác nhận không cần SePay; xuất hiện QR và cho phép check-in theo quy tắc BTC. | Chưa chạy |
| NTG-13 | P1 | Mở `Lịch sử đặt vé` sau khi tạo đơn chờ. | Mã đơn, sự kiện, số vé, tiền, `Chờ thanh toán` và link thanh toán đúng. | Chưa chạy |
| NTG-14 | P0 | Mở `Vé của tôi` khi chỉ có đơn chờ/hủy, kể cả URL `?don=ID`. | Không hiển thị mã QR đơn chưa thanh toán hoặc đã hủy. | Chưa chạy |
| NTG-15 | P1 | Xem lịch sử có đơn `DA_HUY`. | Vẫn hiện lịch sử, có nút “Đặt vé lại” về chi tiết sự kiện, không khôi phục đơn cũ. | Chưa chạy |
| NTG-16 | P0 | NTG-A thay `don` bằng mã đơn của NTG-B. | Không lộ vé, thông tin đơn hoặc chuyển trạng thái đơn NTG-B. | Chưa chạy |
| NTG-17 | P1 | Chọn “Đặt vé lại” khi sự kiện đã bắt đầu/hết vé. | Không tạo đơn trái quy tắc; hiển thị tình trạng hiện có. | Chưa chạy |

## 3. Giữ vé 15 phút & SePay Sandbox

| ID | Ưu tiên | Các bước / dữ liệu | Kết quả mong đợi | Kết quả |
|---|---|---|---|---|
| PAY-01 | P0 | Đặt vé trả phí lúc T, mở trang thanh toán. | Hạn giữ vé = `hoadon.NgayLap + 15 phút`; đồng hồ đếm ngược. | Chưa chạy |
| PAY-02 | P0 | Tại T+14:59 chưa thanh toán. | Đơn vẫn chờ; vé vẫn được giữ. | Chưa chạy |
| PAY-03 | P0 | Hết hạn T+15:00, đơn **chưa từng** mở form SePay. | Hủy `DA_HUY`, giữ lịch sử, trả sức chứa để đặt lại; không tạo QR hợp lệ. | Chưa chạy |
| PAY-04 | P0 | Hết hạn, đã mở SePay, Sandbox trả xác nhận hủy hợp lệ. | Đơn `DA_HUY`; tồn vé được giải phóng đúng một lần. | Chưa chạy |
| PAY-05 | P0 | Hết hạn nhưng SePay timeout/lỗi/kết quả không rõ. | Không giải phóng vé; thông báo đang đối soát và không phát hành form thanh toán mới. | Chưa chạy |
| PAY-06 | P0 | Hết hạn khi SePay đã nhận thanh toán gần sát hạn nhưng IPN đến muộn. | Không hủy mất vé đã thanh toán; kiểm tra trạng thái IPN và hủy trước khi giải phóng. | Chưa chạy |
| PAY-07 | P0 | Sandbox thanh toán đúng số tiền và hóa đơn, IPN hợp lệ. | Hóa đơn `DA_THANH_TOAN`, có `MaGiaoDich`, thời gian thanh toán; QR có thể xem. | Chưa chạy |
| PAY-08 | P0 | Chỉ truy cập URL `ket-qua-thanh-toan.php?don=...` mà **không có IPN**. | Không tự chuyển hóa đơn sang đã thanh toán. | Chưa chạy |
| PAY-09 | P0 | IPN thiếu/sai `X-Secret-Key`. | 401, không thay trạng thái hóa đơn. | Chưa chạy |
| PAY-10 | P0 | IPN đúng secret nhưng số tiền/loại tiền/trạng thái không khớp. | Từ chối, hóa đơn không đổi. | Chưa chạy |
| PAY-11 | P0 | Gửi lại **cùng IPN đã thanh toán**. | Xử lý idempotent, không cập nhật vé/tiền lần hai. | Chưa chạy |
| PAY-12 | P0 | Dùng cùng mã giao dịch SePay cho **hai hóa đơn khác nhau**. | Không cho ghi nhận mã giao dịch hai lần. | Chưa chạy |
| PAY-13 | P0 | Gửi IPN cho hóa đơn đã `DA_HUY`. | Không tự khôi phục đơn hoặc phát hành vé; cần đối soát bất thường. | Chưa chạy |
| PAY-14 | P1 | Mở trang thanh toán đơn đã hủy. | Không hiện nút gửi thanh toán mới. | Chưa chạy |
| PAY-15 | P1 | Chạy `php scripts/expire-reservations.php` với đơn quá hạn. | Chỉ hủy đơn đủ điều kiện; log tổng hợp, không lộ secret. | Chưa chạy |

## 4. BTC – quản lý sự kiện, vé, check-in, báo cáo

| ID | Ưu tiên | Các bước / dữ liệu | Kết quả mong đợi | Kết quả |
|---|---|---|---|---|
| BTC-01 | P1 | BTC tạo sự kiện hợp lệ trong khoảng thời gian cho phép. | Sự kiện lưu đúng BTC sở hữu. | Chưa chạy |
| BTC-02 | P1 | BTC nhập thiếu/bất hợp lệ thời gian, sức chứa, loại sự kiện. | Thông báo cụ thể, không lưu dữ liệu sai. | Chưa chạy |
| BTC-03 | P0 | BTC-A truy cập/sửa/xóa sự kiện BTC-B bằng URL/POST ID. | Không có quyền, dữ liệu BTC-B nguyên vẹn. | Chưa chạy |
| BTC-04 | P1 | Công khai sự kiện thỏa điều kiện. | NTG có thể xem/đặt vé. | Chưa chạy |
| BTC-05 | P1 | BTC thêm/sửa loại vé và số lượng. | Dữ liệu đồng bộ với NTG và quy tắc tồn vé. | Chưa chạy |
| BTC-06 | P0 | Giảm số vé dưới số đã phát hành đang hiệu lực. | Không cho vượt sức chứa hoặc làm mất đơn đang giữ. | Chưa chạy |
| BTC-07 | P0 | Xóa sự kiện đã có đăng ký hoặc đang/đã diễn ra. | Bị chặn; không xóa lịch sử, hóa đơn hay QR. | Chưa chạy |
| BTC-08 | P1 | Mở danh sách đăng ký, tìm tên/email/mã vé, lọc thanh toán/check-in. | Kết quả đúng; đơn đã hủy không xuất hiện như đăng ký hiệu lực. | Chưa chạy |
| BTC-09 | P1 | Xuất CSV đăng ký. | Đủ dữ liệu đúng bộ lọc; nội dung người dùng không gây công thức Excel nguy hiểm. | Chưa chạy |
| BTC-10 | P0 | Check-in QR đã thanh toán thuộc đúng sự kiện. | Thành công một lần, lưu `TrangThaiCheckin=1` và thời điểm. | Chưa chạy |
| BTC-11 | P0 | Quét lại cùng QR. | Thông báo đã check-in, không tạo lượt mới. | Chưa chạy |
| BTC-12 | P0 | Quét QR đơn chờ/hủy hoặc mã giả/sai sự kiện. | Không check-in. | Chưa chạy |
| BTC-13 | P0 | BTC-A check-in vé của sự kiện BTC-B. | Bị từ chối. | Chưa chạy |
| BTC-14 | P1 | Đối chiếu báo cáo BTC sau 1 đơn đã trả tiền và 1 đơn đã hủy. | Doanh thu chỉ tính hóa đơn đã thanh toán; vé đã hủy không bị tính là vé hiệu lực. | Chưa chạy |

## 5. QTV – bản code thành viên nhóm đã tích hợp

| ID | Ưu tiên | Các bước / dữ liệu | Kết quả mong đợi | Kết quả |
|---|---|---|---|---|
| QTV-01 | P0 | QTV mở Tổng quan, Quản lý tài khoản, Loại sự kiện và Thống kê. | Có quyền truy cập; các trang không lỗi PHP/SQL. | Chưa chạy |
| QTV-02 | P1 | Tạo tài khoản **BTC** hợp lệ. | Tạo cả tài khoản đăng nhập và hồ sơ `bantochuc`; BTC đăng nhập được. | Chưa chạy |
| QTV-03 | P1 | Tạo tài khoản **QTV** hợp lệ. | Tạo tài khoản và bản ghi `quantrivien`; QTV mới đăng nhập được. | Chưa chạy |
| QTV-04 | P1 | Tạo tài khoản bằng tên đăng nhập trùng, mật khẩu quá ngắn, email BTC trùng/sai. | Có lỗi rõ ràng, không tạo tài khoản/hồ sơ dở dang. | Chưa chạy |
| QTV-05 | P1 | Tìm kiếm tài khoản theo tên, email và lọc vai trò. | Kết quả đúng. | Chưa chạy |
| QTV-06 | P0 | Đặt lại mật khẩu tài khoản BTC/QTV thử nghiệm. | Mật khẩu mới đăng nhập được, mật khẩu cũ không còn hiệu lực. | Chưa chạy |
| QTV-07 | P0 | Thử xóa chính QTV đang đăng nhập hoặc QTV cuối cùng. | Bị chặn. | Chưa chạy |
| QTV-08 | P0 | Thử xóa BTC đã có sự kiện hoặc NTG đã có đăng ký. | Bị chặn, giữ dữ liệu liên kết. | Chưa chạy |
| QTV-09 | P1 | Tạo/sửa loại sự kiện, tên trùng, tên rỗng, mô tả quá dài. | Trường hợp hợp lệ lưu đúng; không hợp lệ bị từ chối. | Chưa chạy |
| QTV-10 | P0 | Xóa loại sự kiện đang có sự kiện sử dụng. | Bị chặn. | Chưa chạy |
| QTV-11 | P1 | Xem Tổng quan sau khi có đơn trả phí/đã hủy. | Doanh thu chỉ tính đơn `DA_THANH_TOAN`, đăng ký loại trừ `DA_HUY`. | Chưa chạy |
| QTV-12 | P1 | Xem Thống kê top sự kiện, trạng thái và tỷ lệ check-in. | Số liệu khớp CSDL, loại trừ vé đã hủy trong số vé hiệu lực. | Chưa chạy |
| QTV-13 | P0 | Gửi POST thêm/xóa/sửa QTV không có CSRF. | Từ chối và không thay đổi dữ liệu. | Chưa chạy |

**Phạm vi đúng với QTV hiện tại:** QTV chỉ cấp tài khoản **BTC/QTV** trong giao diện tạo tài khoản; NTG tự đăng ký. Không đặt test “QTV tạo NTG” vì chức năng đó không có trong bản QTV của thành viên nhóm. Các bộ lọc thống kê theo BTC/ngày/loại không có trong giao diện QTV vừa tích hợp, nên không gắn trạng thái Pass cho những tính năng này.

## 6. Luồng tích hợp cuối & kiểm tra dữ liệu

| ID | Ưu tiên | Các bước / dữ liệu | Kết quả mong đợi | Kết quả |
|---|---|---|---|---|
| E2E-01 | P0 | BTC công khai sự kiện → NTG đặt vé trả phí → SePay Sandbox IPN → NTG xem QR → BTC check-in → QTV xem Tổng quan. | Dữ liệu cập nhật nhất quán trên cả 3 vai trò. | Chưa chạy |
| E2E-02 | P0 | NTG giữ vé 15 phút, không mở SePay → hết hạn/hủy → NTG khác đặt vé vừa được trả → BTC/QTV xem số liệu. | Không bán vượt số lượng; đơn hủy còn lịch sử; không tính doanh thu hay check-in. | Chưa chạy |
| E2E-03 | P0 | Hai đơn thanh toán sát hạn giữ chỗ, cho IPN và bộ xử lý hết hạn chạy gần đồng thời. | Mỗi hóa đơn chỉ có trạng thái cuối hợp lệ, không bị giải phóng vé đã thu tiền. | Chưa chạy |
| E2E-04 | P0 | Một NTG đăng xuất, BTC đăng nhập, QTV đăng nhập trên cùng trình duyệt. | Không rò phiên hoặc quyền giữa vai trò; mỗi khu vực đúng tài khoản. | Chưa chạy |
| DATA-01 | P0 | Chạy `php scripts/kiem-tra-tich-hop.php` trên CSDL thử nghiệm sau migration. | Không thiếu trạng thái `DA_HUY`/cột `ThanhToanBatDauLuc`; báo các bất nhất nếu có. | Chưa chạy |
| DATA-02 | P0 | Đối chiếu `hoadon` – `dangky` – `ve` – `loaive` – `sukien` sau test. | Mỗi vé thuộc đúng sự kiện/loại vé; không trùng QR; không vượt số lượng đang hiệu lực. | Chưa chạy |
| DATA-03 | P1 | Đối chiếu số liệu `DA_THANH_TOAN` và `DA_HUY` trong giao diện NTG/BTC/QTV. | Doanh thu và vé hiệu lực không tính đơn hủy; lịch sử đơn hủy vẫn truy xuất được. | Chưa chạy |

## 7. Điều kiện nghiệm thu và ghi nhận lỗi

**Chưa đạt điều kiện nghiệm thu** nếu còn P0 Fail/Blocked, nếu chưa chạy migration, nếu SePay Sandbox chưa xác nhận được tình huống hủy đơn an toàn, hoặc nếu thiếu phép thử đồng thời giữ vé/check-in.

Mẫu báo lỗi: **ID case – môi trường – bước tái hiện – dữ liệu đầu vào (không chứa secret) – thực tế – mong đợi – ảnh/log – mức độ – commit sửa – kết quả kiểm tra lại**.

Sau khi chạy đủ case, cập nhật cột `Kết quả`, lưu bằng chứng và tổng hợp **Tổng số / Pass / Fail / Blocked / Chưa chạy**. Không gộp vào `main` trước khi nghiệm thu.
