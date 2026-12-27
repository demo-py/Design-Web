# Quy tắc làm việc với Timesheets

## Phạm vi

- Đọc [đặc tả Timesheets](Modules/Timesheets/REQUIREMENTS.md), hướng dẫn module và tài liệu liên quan trước khi sửa.
- Mã nguồn nằm trong `Modules/Timesheets/`. Tài liệu theo dõi nhóm nằm trong `docs/timesheets/`.
- Đối chiếu mục 13 của đặc tả và [chuẩn AI của giảng viên](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/AI_REQUIREMENTS_STANDARD.md) khi làm AI-01 hoặc AI-02.
- Giữ nguyên thay đổi của người khác. Không đưa thông tin bí mật hoặc dữ liệu cá nhân vào Git.

## Kiểm tra

- Cập nhật kiểm thử và tài liệu khi thay đổi nghiệp vụ. Hướng dẫn chạy PHP và Laravel nằm trong [README module](Modules/Timesheets/README.md).
- Kiểm tra công cụ dữ liệu bằng `python -m unittest discover -s Modules/Timesheets/Tests -p test_prepare.py` từ gốc repo.
- Dùng môi trường ERP.Core và cơ sở dữ liệu thử riêng để chạy kiểm thử tích hợp. Ghi rõ những kiểm tra chưa thực hiện.
- Ghi nhận việc sử dụng AI trong [AI_USAGE.md](AI_USAGE.md). Rà soát mã và nguồn do AI đề xuất.

## Git

- Tạo nhánh công việc, rà soát diff và chỉ commit các thay đổi thuộc nhiệm vụ.
- Dùng thông điệp commit ngắn theo dạng `feat`, `fix`, `docs`, `refactor`, `test` hoặc `chore`.
- Push nhánh để thành viên khác rà soát trước khi merge vào `main`. Không force-push hoặc bỏ qua bảo vệ nhánh.
