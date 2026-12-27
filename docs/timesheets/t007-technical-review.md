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

Đã xác nhận đối chiếu kỹ thuật nội bộ của hợp đồng đề xuất. TV2 có thể dùng hồ sơ để bàn giao và trao đổi với các chủ nguồn. Cần xác nhận từ Employees, Project và Planning về khóa, phiên bản, quyền thu hồi và lịch công bố trước khi bật đồng bộ thật. T007 giữ trạng thái chờ xác nhận liên phân hệ theo tiêu chí bàn giao hiện tại.
