# Quy tắc dự án Web Design

## Phạm vi
- Mỗi thư mục `exercises/<ten-bai>/` là một bài thực hành độc lập. Xác định bài đang làm từ yêu cầu trước khi chỉnh sửa.
- Khi thêm bài, cập nhật danh mục trong `Config/config.js` và kiểm tra liên kết do `Routes/web.js` tạo từ cả trang chủ lẫn nhật ký.
- Bài tổng hợp Nhật ký học tập nằm trong `Examples/`. Đọc `REQUIREMENTS.md` và `Examples/README.md` trước khi sửa. Khi thay đổi logic tính giờ, cập nhật dữ liệu thử liên quan và chạy `node --test tests/workflow.test.cjs`.
- Đọc hướng dẫn và tài liệu liên quan trong `docs/` và thư mục bài (nếu có) trước khi viết mã.
- Giữ mã và hình ảnh riêng của bài trong thư mục bài. Chỉ chia sẻ tài nguyên dùng chung qua `assets/`. Không phụ thuộc vào bài thực hành khác.
- Giữ nguyên thay đổi của người khác và tránh sửa bài ngoài phạm vi yêu cầu.

## Quy trình
- Mô tả → triển khai → rà soát → chạy → kiểm thử → chỉnh sửa. Thay đổi nhỏ, tập trung vào một mục tiêu.
- Kiểm tra trang trên trình duyệt ở kích thước điện thoại và máy tính. Kiểm tra liên kết, đường dẫn tài nguyên và tương tác liên quan.
- Ghi rõ những gì chưa kiểm tra được. Chỉ mô tả kết quả đã xác minh.

## HTML, CSS và JavaScript
- Dùng HTML ngữ nghĩa, khai báo ngôn ngữ và tiêu đề trang. Mỗi trang có một tiêu đề chính rõ ràng.
- Liên kết nhãn với trường nhập liệu, cung cấp văn bản thay thế cho ảnh có ý nghĩa và hỗ trợ thao tác bàn phím.
- Tách CSS và JavaScript khỏi HTML khi có thể. Dùng bố cục linh hoạt và kiểm tra độ tương phản.
- Đặt kiểu và hành vi dùng chung trong `assets/css/` và `assets/js/`. Giữ phần riêng của bài trong thư mục bài.
- Dùng đường dẫn tương đối để trang chạy được trên máy local và khi triển khai dưới thư mục con. Không ghi đường dẫn tuyệt đối của máy vào mã.
- Viết chú thích khi cần giải thích lý do hoặc giả định. Không đưa khóa bí mật vào Git.

## Git và rà soát
- Tạo nhánh công việc trước khi sửa, ví dụ `feat/html-basics` hoặc `docs/update-rules`. Không commit hay push trực tiếp lên `main`.
- Rà soát diff và danh sách file được stage trước khi commit. Dùng thông điệp `<type>: <mô tả ngắn>` với `feat`, `fix`, `docs`, `refactor`, `test` hoặc `chore`.
- Push nhánh công việc và mở pull request vào `main` khi được giao quy trình đó. Nêu mục đích, kiểm tra đã làm và giới hạn còn lại.
- Thành viên khác rà soát và phê duyệt trước khi merge. Agent không tự phê duyệt hoặc merge khi chưa có chỉ dẫn rõ ràng từ người duy trì sau rà soát. Không force-push hay bỏ qua bảo vệ nhánh.
