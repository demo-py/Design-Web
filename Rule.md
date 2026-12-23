# Quy tắc làm việc với Design-Web

Đọc [AGENTS.md](AGENTS.md) để xem quy tắc đầy đủ của dự án. Tệp này tóm tắt các điểm cần nhớ khi làm bài.

## Khi thêm hoặc sửa bài

- Xác định bài đang làm và đọc tài liệu liên quan trong [docs/](docs/) hoặc thư mục bài.
- Giữ tài nguyên riêng trong `exercises/<ten-bai>/`. Đặt tài nguyên dùng chung trong `assets/`.
- Cập nhật [Config/config.js](Config/config.js) khi thêm bài và kiểm tra đường dẫn qua [Routes/web.js](Routes/web.js).
- Dùng HTML ngữ nghĩa, nhãn rõ ràng cho trường nhập và đường dẫn tương đối. Kiểm tra trên màn hình điện thoại và máy tính.

## Khi sửa Timesheets

- Đọc [REQUIREMENTS.md](REQUIREMENTS.md) và [Examples/README.md](Examples/README.md).
- Khi đổi logic tính giờ, cập nhật ca kiểm thử liên quan rồi chạy `node --test tests/workflow.test.cjs`.
- Ghi việc dùng AI trong [AI_USAGE.md](AI_USAGE.md). Kiểm tra nội dung và mã do AI đề xuất trước khi bàn giao.

## Khi dùng Git

- Tạo nhánh công việc, rà soát diff và chỉ commit các tệp thuộc thay đổi đang làm.
- Giữ nguyên công việc của người khác. Không đưa thông tin bí mật vào Git.
- Quy trình rà soát và tích hợp nhánh được mô tả trong [AGENTS.md](AGENTS.md).
