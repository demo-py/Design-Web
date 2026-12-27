# Hợp đồng tích hợp Timesheets → Invoicing (T012)

## 1. Điều kiện lọc dữ liệu đủ chuẩn tính phí
- Dòng giờ thuộc `tsh_submission_lines` có trạng thái `approved` hoặc `locked`.
- Cờ tính phí `is_billable = true` (loại bỏ hoàn toàn giờ nội bộ `is_billable = false`).
- Đã cộng gộp các phiếu điều chỉnh `tsh_corrections` ở trạng thái `applied` (theo đúng `entry_id` và `entry_version`, mỗi phiếu cộng đúng 1 lần).
- Chưa thuộc bất kỳ dòng `tsh_billing_lines` nào ở trạng thái `pending_confirmation` hoặc `confirmed`.

## 2. Quy cách gói tin bàn giao (Request / Response)
- **Request gửi từ Timesheets:**
  - `request_id` (String, Unique): Khóa chống gửi trùng (Idempotency key).
  - `allocation_id` (String): Mã đợt phân bổ tính phí.
  - `company_id`, `project_id`, `period_id`: Định danh doanh nghiệp, dự án và kỳ chấm công.
  - `lines[]`: Mảng các dòng giờ gồm `entry_id`, `entry_version`, `billable_minutes`, `unit_rate`, `rate_version`, `amount`, `external_comment` (đã duyệt từ AI-02), và `adjustment_of_invoice_ref` (nếu là dòng bù trừ).
- **Response từ Invoicing:**
  - Thành công (`200 OK`): Trả về `status = confirmed`, `invoice_ref`, và `confirmed_at`.
  - Trùng `request_id` (`200 OK` / `409 Conflict` tùy nội dung): Trả lại đúng kết quả của lần xử lý đầu tiên nếu cùng nội dung; từ chối (`409`) nếu dùng lại `request_id` cho dữ liệu khác.
  - Mất kết nối / Timeout: Timesheets giữ trạng thái `pending_confirmation` để đối soát, khóa giữ chỗ các dòng giờ và cho phép gọi lại bằng chính `request_id` cũ.

## 4. Bảng theo dõi xác nhận hợp đồng tích hợp (T012)

- **Người rà soát & ghi nhận:** TV3 (Phan Trần Vi Vi) – Ngày: 27/12/2026
- **Người đối chiếu quy chuẩn kỹ thuật:** TV1 (Nhóm trưởng) – Ngày: 27/12/2026

| Hạng mục hợp đồng | Trạng thái | Ghi chú chi tiết & Căn cứ |
| :--- | :--- | :--- |
| Cấu trúc payload bàn giao (`request_id`, `allocation_id`, `lines[]`) | **Đã xác nhận** | Đã thống nhất schema và vượt qua 28/28 kiểm thử kỹ thuật trên SQLite, MySQL, PostgreSQL. |
| Cơ chế chống trùng (`Idempotency` theo `request_id`) | **Đã xác nhận** | Gửi trùng `request_id` trả lại kết quả cũ, không nhân đôi số giờ; khác nội dung trả lỗi `409`. |
| Khóa đơn giá (`unit_rate`, `rate_version`) tại thời điểm bàn giao | **Đã xác nhận** | Lưu cứng đơn giá vào `tsh_billing_lines`, không hồi tố khi bảng giá thay đổi về sau. |
| Giữ trạng thái chờ đối soát (`pending_confirmation`) khi mất phản hồi | **Đã xác nhận** | Khóa giữ chỗ dòng giờ và cho phép retry theo `request_id` cũ. |
| Kết nối API thật & luồng phát hành chứng từ bù trừ (`Credit Note` cho `INV8`) | **Chờ tích hợp (G3)** | Phân hệ `Invoicing` chưa mở endpoint chạy thật ở Tuần 1; hiện sử dụng bộ mô phỏng (mock contract) trong kiểm thử tự động. |
