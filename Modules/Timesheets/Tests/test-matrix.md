# T004 và T010 · Bộ kiểm thử bàn giao TV1

Số lượng migration hiện tại là 10 tệp và 11 bảng Timesheets. [SourceBridgeTest.php](SourceBridgeTest.php) kiểm tra lưu trạng thái nguồn, gửi lặp, từ chối sai nguồn, thu hồi phân công và đối chiếu Planning khi nộp, duyệt giờ.

Từ thư mục ERP.Core thử đã nạp module và Composer, chạy `php Modules/Timesheets/Tests/verify.php` và `php Modules/Timesheets/Tests/approval-access.php`. Mặc định mỗi lệnh dùng SQLite trong bộ nhớ, bật khóa ngoại, chạy migration lõi và 10 migration Timesheets rồi gỡ 11 bảng theo thứ tự ngược. Không cần seed trước. `fixtures/week.php` tạo NV01 có A/P1 và B/P2, NV02 có C/P2, công ty C1. Tuần 21–27/12/2026 mở, tuần trước khóa. Dữ liệu hoàn toàn dành cho kiểm thử phần mềm, cấm đưa vào AI.

| Nhóm | Dữ kiện hoặc thao tác | Kết quả mong đợi |
|---|---|---|
| verify · truy cập | Khách, NV02 chưa có quyền, NV01 gửi mã phân công C, module bị tắt | 401, 403, 403, 404 |
| verify · nháp | NV01 ghi A ngày 23, 09:00–10:00, gửi kèm chủ sở hữu và trạng thái giả | 302, chủ thực NV01, draft. Gửi lại không nhân đôi, đổi nội dung cùng mã trả 409 |
| verify · giao giờ | B 09:59–10:45 hoặc A 08:00–11:00, rồi 10:00–10:45 nội bộ | Hai lần 422, lần cuối 302. Tổng 105 phút gồm 60 tính phí, 45 nội bộ |
| verify · kỳ và quyền | Khóa kỳ hiện tại, tuần trước, ngày 31 chưa có kỳ, phân công cũ hoặc bị thu hồi | 422 cho ba ca kỳ, 409 cho phiên bản cũ và 403 khi mất quyền |
| verify · riêng tư | Mô tả có HTML, xem NV02 hoặc ngày khác | Escape HTML, chỉ hiện cho NV01 đúng ngày |
| verify · lịch tuần | Tổng theo ngày của NV01, NV02 và tuần kế tiếp | Hiện đúng 105 phút ngày 23, không lộ giờ người khác, không tính ngoài tuần |
| verify · điều hướng | Mở ngày 23/12 | Có ngày được chọn và tổng tuần 1 giờ 45 phút |
| verify · tài nguyên | Truy cập CSS, JavaScript, tên tệp khác và truy cập khi chưa đăng nhập | Trả đúng kiểu nội dung cho hai tệp, 404 cho tên khác, 401 cho khách |
| verify · giới hạn | Thêm 615 phút, sau đó thêm 1 phút | Tổng 720 hợp lệ, 721 trả 422 |
| verify · ca đêm | 24/12 23:00–01:00, 25/12 00:59 hoặc 01:00, ca đêm giao dòng đã có ngày 27 | Lưu 1380–1500 ngày 24. Chặn giao ở cả hai hướng, cho liền kề |
| verify · timer | 1, 900, 901 giây. Chạy hai phiên cùng người, khác người, dừng rồi chạy lại | 15, 15, 30 phút. Chặn trùng slot, cho phép khác người và tái sử dụng sau dừng |
| verify · nhắc | Tuần kết thúc ngày 27 | Ngày 28 nhắc nộp, 30 nhắc duyệt |
| approval-access · URL thực | POST `/modules/timesheets/submission-lines/{line}/approve` với version = 1. Khách, tự duyệt, khác công ty, NV02 có quyền P1 gửi P2 kèm mã P1 giả | 401, 403, 403, 403. Không ghi event duyệt |
| approval-access · cập nhật | Sai version, khóa kỳ, duyệt hợp lệ P1, phát lại rồi cấp thêm quyền P2 và duyệt | 409, 409, 200, 409, 200. Chỉ chốt sau dòng cuối. Hai sự kiện đúng người |
| approval-access · chống lặp | Cùng mã điều chỉnh, cùng yêu cầu hóa đơn hoặc khác mã phân bổ nhưng trùng điểm bắt đầu trên dòng duyệt | Vi phạm khóa duy nhất cả ba ca |

Quyền web `access Timesheets` và `approve Timesheets C1/P1` độc lập. Quyền thứ hai phải do quản trị cấp theo phạm vi đã xác minh. Chỉ gán trong fixture kiểm thử. Hàng nộp được chuẩn bị trực tiếp để kiểm tra quyền, chưa kiểm thử luồng tạo đơn từ giao diện.

[T001 trên Docker](../docs/docker-smoke.md) chạy hai bộ kiểm thử trực tiếp trên MySQL và PostgreSQL cùng kiểm tra đăng nhập HTTP. Chạy `sh Modules/Timesheets/Tests/docker/smoke.sh` từ gốc repo trong Linux hoặc WSL.

`php Modules/Timesheets/Tests/schema-sql.php mysql` sinh toàn bộ SQL up/down ngoại tuyến, hỗ trợ thêm `pgsql` và `sqlsrv`. Không đưa đầu ra vào DB đang sử dụng vì có lệnh xóa bảng. Khi kiểm tra thực tế cần DB biệt lập có users.id tương thích. Kiểm thử cạnh tranh nhiều kết nối, tích hợp liên nhóm và nghiệm thu người dùng vẫn cần môi trường riêng.
