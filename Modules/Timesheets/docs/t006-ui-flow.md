# T006 · Giao diện và luồng ghi giờ

Phụ trách theo phân công tuần 1 là TV2 · Huỳnh Lục Hoài Bảo. Tài liệu mô tả thiết kế và phạm vi đã triển khai.

## Giao diện hiện có

- Đường dẫn trong ERP.Core là `/modules/timesheets`. Người dùng cần đăng nhập và có quyền `access Timesheets`.
- [Trang theo ngày](../Resources/views/day.blade.php) ghép [lịch tuần](../Resources/views/week.blade.php), [tổng giờ](../Resources/views/summary.blade.php), [biểu mẫu](../Resources/views/form.blade.php) và [nhật ký](../Resources/views/journal.blade.php).
- Biểu mẫu chọn phân công còn hiệu lực, nhập giờ bắt đầu, kết thúc, mô tả và loại giờ tính phí hoặc nội bộ. Máy chủ lấy người dùng từ phiên đăng nhập và kiểm tra quyền, phiên bản phân công, kỳ mở, giờ trùng và giới hạn ngày.
- [JavaScript](../Resources/assets/js/timesheets.js) xem trước thời lượng. Ca qua đêm được tính vào ngày bắt đầu. Múi giờ hiện lấy từ cấu hình ứng dụng, chưa có cấu hình riêng theo doanh nghiệp đã xác minh.

## Luồng TSH-MF-01

Chọn ngày và công việc, nhập thời gian và mô tả, lưu nháp. Máy chủ kiểm tra dữ liệu rồi trả về bảng giờ của ngày đã chọn. Xem [controller](../Http/Controllers/EntryController.php) và [dịch vụ lưu nháp](../Services/DraftEntries.php).

## Thiết kế tiếp theo

TSH-MF-02 cần thao tác bắt đầu, dừng và xác nhận tạo một dòng nháp. Hiện có quy tắc làm tròn và bảng lưu timer. Chưa có API start/stop hay giao diện timer hoàn chỉnh. Luồng nộp bảng giờ và gợi ý AI-01 cũng cần tích hợp thêm. Xem [tuyến đường](../Routes/web.php) và [ma trận kiểm thử](../Tests/test-matrix.md).
