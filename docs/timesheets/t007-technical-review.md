# T007 · Xác nhận rà soát kỹ thuật nội bộ

**Phạm vi** TV2 · TSH-MF-01 / TSH-MF-03 / TSH-MF-05 và TSH-RQ-CORE-01 / 03 / 05.

**Căn cứ** [đặc tả Timesheets](../../Modules/Timesheets/REQUIREMENTS.md) và
[hợp đồng đề xuất](../../Modules/Timesheets/docs/integrations.md).

## Kết quả đối chiếu

| Nguồn | Đã đối chiếu | Giới hạn |
| --- | --- | --- |
| [Employees](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Employees/REQUIREMENTS.md) | Phân biệt mã nhân viên, tài khoản, doanh nghiệp, ngày hiệu lực và nghỉ việc. Hợp đồng đề xuất chặn ghi khi nhân viên mất hiệu lực. | Chưa xác minh khóa ánh xạ và sự kiện thật từ Employees. |
| [Project](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Project/REQUIREMENTS.md) | Phân công theo dự án, công việc, người nhận và phiên bản. Mô hình tham chiếu kiểm tra doanh nghiệp, thời hạn, thu hồi và quyền duyệt theo dự án. | Quyền quản lý hết hạn và cách đồng bộ cần chủ Project xác nhận. |
| [Planning](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Planning/REQUIREMENTS.md) | Lịch công bố là kế hoạch; giờ thực tế giữ riêng. Mô hình tham chiếu kiểm tra khoảng qua đêm và chồng lấn. | Chưa có truy vấn lịch thật, kiểm tra múi giờ IANA đầy đủ hoặc chính sách ngoại lệ đã xác nhận. |

## Bằng chứng kiểm thử

- Python toàn bộ: 29/29 PASS, gồm 16 ca T007 trên dữ liệu giả.
- Docker SQLite: `verify.php` 51/51 và `approval-access.php` 19/19 PASS.
- Ca T007 kiểm tra sai doanh nghiệp, sai nguồn, trùng sự kiện, thay nội dung, thiếu phiên bản, thu hồi, quyền quản lý hết hạn và lịch qua ngày.
- [Mã tham chiếu](../../Modules/Timesheets/Tests/t007_contract.py) chạy trong bộ nhớ. Kiểm thử quyền Laravel dùng dữ liệu thử Timesheets. Các kết quả này chưa xác nhận API liên phân hệ hoạt động thật.

## Kết luận

TV2 đã xác nhận đối chiếu kỹ thuật nội bộ theo thông tin nhóm. TV1 chốt T007 hoàn thành phạm vi rà soát tuần 1. Cần xác nhận từ Employees, Project và Planning về khóa, phiên bản, quyền thu hồi và lịch công bố trước khi bật đồng bộ thật. Phần tích hợp thật được theo dõi riêng.

## Kiểm thử mô phỏng nguồn bằng Laravel

[Bộ mô phỏng](../../Modules/Timesheets/Tests/Support/SimulatedSourceGateway.php) chỉ hoạt động trong môi trường kiểm thử biệt lập. [Ca thử](../../Modules/Timesheets/Tests/SourceIntegrationSimulationTest.php) ánh xạ nhân viên và phân công vào bảng Timesheets, sau đó gọi luồng lưu nháp. Kiểm tra sai nguồn, sai doanh nghiệp, gửi lặp, đổi nội dung, thiếu phiên bản, đổi ánh xạ định danh, thu hồi và ca qua đêm. Quyền quản lý và lịch Planning được đánh giá trong bộ mô phỏng.

Docker đã chạy 26/26 kiểm tra trên MySQL 8.4.13 và 26/26 trên PostgreSQL 16.16. Để chạy lại hai hệ, dùng [kịch bản T007](../../Modules/Timesheets/Tests/docker/test-t007.ps1) với tham số `-Framework` trỏ đến ERP.Core đã cài Composer và image `timesheets-tv3-dbtest:local`.

Phạm vi đã chốt là rà soát kỹ thuật nội bộ tuần 1. Bộ mô phỏng lưu phiên bản sự kiện trong bộ nhớ, chưa có kênh xác thực, lưu sự kiện bền vững hay đồng bộ quyền Spatie thật. Lịch chỉ trả kết quả đối chiếu và chưa được nối vào luồng nộp. Xác nhận hợp đồng với chủ nguồn và kiểm thử liên phân hệ thật còn cần thực hiện.

## Bổ sung cầu nối Timesheets

[Cầu nối](../../Modules/Timesheets/docs/integrations.md) bổ sung lưu trạng thái, đầu nhận sự kiện có quyền theo nguồn và doanh nghiệp, cùng kiểm tra Planning khi nộp và duyệt. [SourceBridgeTest](../../Modules/Timesheets/Tests/SourceBridgeTest.php) kiểm tra bằng sự kiện thử trong môi trường cách ly. Cần triển khai bên gửi ở Employees, Project, Planning và kiểm thử với dữ liệu nguồn thật trước khi chốt tích hợp liên phân hệ.
