# T010 · Ma trận kiểm thử và dữ liệu bàn giao

Tài liệu tổng hợp bộ thử tuần 1. Xem [ma trận đầy đủ](../Tests/test-matrix.md), [fixture PHP](../Tests/fixtures/week.php) và [bộ kiểm thử](../Tests/verify.php).

| Ca | Kịch bản | Bằng chứng và trạng thái |
| --- | --- | --- |
| TC-TV2-01 | Ghi 08:00–10:00 trong kỳ mở, đúng phân công | `verify.php` kiểm tra lưu nháp và tổng giờ. |
| TC-TV2-02 | Thời lượng bằng 0 hoặc vượt giới hạn | `verify.php` kiểm tra dữ liệu giờ không hợp lệ. API hiện nhận giờ bắt đầu và kết thúc. |
| TC-TV2-03 | Khoảng giờ giao nhau | `verify.php` kiểm tra từ chối giờ trùng. |
| TC-TV2-04 | Hai khoảng liền kề | `verify.php` kiểm tra cho phép lưu. |
| TC-TV2-05 | Kỳ đã khóa | `verify.php` kiểm tra trả 422. |
| TC-TV2-06 | Phân công không thuộc người dùng | `verify.php` kiểm tra trả 403. |
| TC-TV2-07 | Dừng timer cùng mã từ hai tab | Đã kiểm tra làm tròn và khóa trùng slot trong DB. Luồng stop qua API còn chờ. |
| TC-TV2-08 | Mất kết nối rồi dừng timer | Kịch bản dự kiến. Chưa có kiểm thử end-to-end cho luồng này. |

## Cách chạy

Từ ERP.Core đã cài module và môi trường thử riêng, chạy `php Modules/Timesheets/Tests/verify.php`. Bộ thử dùng dữ liệu cách ly. [Hướng dẫn Docker](docker-smoke.md) mô tả môi trường kiểm thử.

Dữ liệu thử chỉ phục vụ kiểm thử phần mềm. Chưa dùng làm dữ liệu huấn luyện AI.
