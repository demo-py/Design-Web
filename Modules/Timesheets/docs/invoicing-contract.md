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
