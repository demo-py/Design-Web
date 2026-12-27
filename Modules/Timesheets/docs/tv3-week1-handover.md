# Hồ sơ bàn giao & Kết quả rà soát Tuần 1 – Thành viên 3 (TV3)

- **Thành viên thực hiện:** Phan Trần Vi Vi (TV3)
- **Ngày hoàn thành rà soát:** 27/12/2026
- **Nhánh làm việc:** `feat/tv3-week1` → gộp vào `feat/timesheets-week1`

## 1. Kết quả kiểm thử kỹ thuật (T011 – T014)
- **Trạng thái:** Đạt **28/28 kiểm tra** trên cả 3 hệ quản trị cơ sở dữ liệu (SQLite, MySQL 8.4, PostgreSQL 16).
- **Phạm vi đã kiểm chứng:**
  - Tạo phiếu điều chỉnh `tsh_corrections`, chặn sửa trực tiếp bản ghi gốc, chặn tự duyệt và kiểm tra xung đột phiên bản (`version`).
  - Luồng điều chỉnh sau hóa đơn (`INV8`): giảm từ `480 phút` xuống `360 phút` (`delta_minutes = -120`), chuyển trạng thái `reconciling` và giữ nguyên `480 phút` gốc.
  - Bàn giao tính phí `tsh_billing_lines`: lọc đúng giờ tính phí (`120 phút`), loại bỏ giờ nội bộ (`60 phút`), chặn gửi trùng qua `request_id` và giữ trạng thái `pending_confirmation` khi thiếu phản hồi.

## 2. Kết quả rà soát tài liệu nghiệp vụ (T011, T012, T015)

| Mã việc | Nội dung rà soát | Kết quả & Bằng chứng | Trạng thái |
| :--- | :--- | :--- | :--- |
| **T011** | Đối chiếu quy trình điều chỉnh giờ sau duyệt/hóa đơn với chốt chung T005 | Đã cập nhật mục đối chiếu T005 trong `Modules/Timesheets/docs/corrections.md` (khớp thẩm quyền duyệt, nguyên tắc bất biến bản ghi gốc và luồng `reconciling` cho `INV8`). | **Đã rà soát** |
| **T012** | Xác nhận hợp đồng tích hợp với `Invoicing` | Đã ghi nhận ngày 27/12/2026 trong `Modules/Timesheets/docs/invoicing-contract.md`: xác nhận 4 quy tắc payload/idempotency/đơn giá/chờ đối soát; ghi rõ phần kết nối API thật & chứng từ bù trừ đang **chờ tích hợp (G3)** do Invoicing chưa chạy thật. | **Đã ghi nhận** |
| **T015** | Rà soát báo cáo mẫu & nội dung mô tả được phép gửi khách (`report-sample.md`) | Công thức tổng hợp khớp (`180 = 60 + 120`, `120 - 90 = 30`). Quy tắc xuất mô tả khách hàng chỉ lấy bản đã duyệt từ AI-02 (kèm `source_id`, `version`, `approved_by`), không lộ ghi chú nội bộ. Đã gửi `report-sample.md` cho **TV1** và **TV5** kiểm tra chéo. | **Chờ TV1 & TV5 ký xác nhận** |

## 3. Biên bản kiểm tra chéo T015 (`report-sample.md`)
- **TV3 (Người lập – Phan Trần Vi Vi):** Đã kiểm tra công thức cộng gộp `delta_minutes` và cột `Đã chuyển / Còn tính phí` (Ngày 27/12/2026).
- **TV1 (Nhóm trưởng – Đối chiếu giờ đã duyệt):** *[Chờ TV1 xác nhận trên PR / tài liệu]*
- **TV5 (Phụ trách AI-02 – Đối chiếu nội dung xuất khách):** *[Chờ TV5 xác nhận quy tắc `source_id`, `version`, `approved_by` và ẩn thông tin nhạy cảm]*
