# T007 · Hợp đồng dữ liệu Employees, Project và Planning

Phụ trách rà soát tuần 1 là TV2 · Huỳnh Lục Hoài Bảo. Nhóm đã chốt rà soát kỹ thuật nội bộ. Tích hợp thật và xác nhận từ chủ nguồn còn được theo dõi riêng.

## Dữ liệu đề xuất

| Nguồn | Thông tin cần chốt | Cách xử lý |
| --- | --- | --- |
| Employees | Mã nhân viên, tài khoản, doanh nghiệp, trạng thái và khoảng hiệu lực | Chặn ghi giờ khi ánh xạ không rõ hoặc nhân viên hết hiệu lực. |
| Project | Mã phân công, người, doanh nghiệp, dự án, công việc, phiên bản và quyền quản lý | Kiểm tra phân công và quyền ở máy chủ. Từ chối dữ liệu cũ hoặc quyền đã thu hồi. |
| Planning | Nhân viên, múi giờ, khoảng lịch đã công bố, phiên bản và nghỉ phép | So lịch với giờ thực tế. Lịch thiếu thì giữ chờ, không tự tạo giờ thực tế. |

Đây là hợp đồng đề xuất. Xem [hợp đồng tích hợp chi tiết](integrations.md) về mã sự kiện, phiên bản, gửi lặp và đối soát.

## Bằng chứng tuần 1

[Hồ sơ T007](../../../docs/timesheets/t007-technical-review.md) ghi kết quả đối chiếu. [Bộ thử mô phỏng](../Tests/SourceIntegrationSimulationTest.php) đạt 26/26 trên SQLite, MySQL và PostgreSQL. Bộ mô phỏng dùng dữ liệu giả và không gọi API của ba phân hệ thật.

## Cần xác nhận trước khi nối thật

- Chính sách ghi giờ cho công việc đã đóng và thời hạn cho phép.
- Cách xử lý khi Planning chưa công bố lịch hoặc giờ thực tế ngoài lịch.
- Điều kiện phân công trực tiếp, quyền thay thế và thời điểm thu hồi quyền.
- Khóa định danh, phiên bản hợp đồng, người xác nhận và bằng chứng kiểm thử của từng nguồn.

Các quyết định nghiệp vụ còn mở được theo dõi tại [T005](../../../docs/timesheets/T005-decisions.md). Không dùng kết quả mô phỏng làm bằng chứng kết nối thật.

## Cầu nối phía Timesheets

[SourceBridge](../Services/SourceBridge.php) lưu trạng thái nguồn và ánh xạ phân công trong giao dịch. [Tuyến nhận sự kiện](../Http/Controllers/SourceEventController.php) kiểm tra quyền theo nguồn và doanh nghiệp. [Bộ thử](../Tests/SourceBridgeTest.php) kiểm tra gửi lặp, sai nguồn, lịch và thu hồi. Xem [hướng dẫn đồng bộ](integrations.md).

Đầu nhận phía Timesheets đã nối đối chiếu Planning vào luồng nộp và duyệt giờ. Lịch thiếu phạm vi bao phủ giữ chờ, giờ ngoài lịch cần giải trình. Khi phiên bản lịch đổi, thao tác duyệt bị chặn để đối soát. Xem [hướng dẫn tích hợp](integrations.md).

Cần bên Employees, Project và Planning gửi sự kiện đã xác thực và kiểm thử liên phân hệ thực tế. Các phép thử hiện dùng sự kiện thử trong ERP.Core biệt lập.
