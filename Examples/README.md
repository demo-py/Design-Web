# Bài thực hành tổng hợp · Nhật ký học tập

Mở [nhật ký](index.html) từ trang chủ. Chọn một ngày chưa có dữ liệu rồi thử lần lượt các bước sau.

1. Ghi buổi HTML từ 09:00 đến 10:00. Tổng là 60 phút.
2. Ghi buổi CSS từ 09:59 đến 10:45. Trang phải báo trùng và giữ nguyên tổng.
3. Đổi giờ bắt đầu thành 10:00. Hai buổi liền nhau có tổng 1 giờ 45 phút.
4. Sửa buổi HTML thành 08:30 đến 10:00. Tổng mới là 2 giờ 15 phút. Tải lại, chọn lại ngày học và kiểm tra kết quả.
5. Chuyển sang ngày trống để kiểm tra tổng bằng 0. Quay lại ngày cũ và xóa các buổi đã thử.

## Đọc mã

- [index.html](index.html) và [journal.css](journal.css) tạo biểu mẫu, danh sách và bố cục co giãn.
- [workflow.js](workflow.js) kiểm tra khoảng giờ và cộng thời lượng. Các hàm này chạy độc lập với DOM.
- [journal.js](journal.js) nối sự kiện với biểu mẫu, hiển thị dữ liệu và lưu vào trình duyệt.
- [fixtures.json](fixtures.json) chỉ dùng cho [kiểm thử](../tests/workflow.test.cjs). Các giờ mẫu không tự thêm vào nhật ký.

Thử mở hai thẻ cùng lúc, lưu ở thẻ đầu rồi lưu ở thẻ thứ hai. Thẻ thứ hai cần báo dữ liệu đã thay đổi. Tải lại thẻ đó trước khi nhập tiếp.
