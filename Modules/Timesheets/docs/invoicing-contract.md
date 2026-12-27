# Hợp đồng tích hợp Timesheets → Invoicing (T012)

Đã ghi nhận người dùng đồng ý với đề xuất T012 ở phía nhóm và báo rằng chủ phân hệ Invoicing đã xác nhận. Chưa đính kèm biên bản hoặc liên kết xác nhận từ chủ phân hệ. Kết nối API thực tế chưa được kiểm thử.

## Dữ liệu nguồn

- Dùng tsh_submission_lines có status là approved hoặc locked, billable = true, đúng company_ref, project_ref và kỳ qua tsh_submissions.
- Cộng delta_minutes của phiếu applied đúng entry_id. Không cộng phiếu đang reconciling.
- tsh_billing_batches lưu company_ref, period_id, request_id, contract_ref, currency, người tạo và trạng thái.
- tsh_billing_lines lưu batch_id, submission_line_id, allocation_id UUID, offset_minutes, minutes, hourly_rate và rate_version. Phần reserved giữ chỗ, phần confirmed đã chuyển.

## Bàn giao và xác nhận

1. Kiểm tra quyền xuất đúng doanh nghiệp/dự án, hợp đồng và phiên bản đơn giá. Tạo đợt và giữ chỗ trong giao dịch.
2. Lưu SHA-256 của phạm vi, người gửi, kỳ, danh sách dòng và hợp đồng gồm phiên bản giá. Gửi lại cùng mã và cùng nội dung trả lại đợt cũ. Nội dung khác bị từ chối. Đợt cũ chưa có fingerprint dùng đối chiếu các dòng đã lưu. Thiếu phản hồi giữ pending_confirmation.
3. Khi Invoicing xác nhận đủ từng dòng và phiên bản, lưu invoice_ref, invoice_version, invoice_line_ref, thời điểm và chuyển đợt, dòng sang confirmed. Không tự xác nhận khi chỉ mới tạo đợt.
4. Điều chỉnh giờ đã xuất hóa đơn chuyển reconciling. Chủ nguồn cần thống nhất cách phát hành và lưu chứng từ bù trước khi xác nhận thật.

[InvoicingClient](../Services/InvoicingClient.php) có thể gửi HTTPS khi được cấu hình. [Dịch vụ](../Services/BillingReconciliationService.php) kiểm tra quyền và lấy dữ liệu từ đợt đã lưu. Chưa kiểm thử với Invoicing thật hoặc lưu mã chứng từ bù riêng.

## Hợp đồng HTTP đề xuất

Client gửi JSON gồm `request_id`, `company_ref`, `project_ref`, `period_id`, `contract_ref`, `currency` và `lines`. Mỗi dòng gồm `allocation_id`, `submission_line_id`, `entry_id`, `entry_version`, `offset_minutes`, `minutes`, `hourly_rate`, `rate_version`. Các mã dòng và phiên bản giúp truy nguyên về bản giờ đã nộp. Header `Idempotency-Key` dùng `request_id`; xác thực bằng Bearer token qua HTTPS. Invoicing phải chống trùng theo doanh nghiệp và mã yêu cầu, đồng thời từ chối nội dung thay đổi.

Phản hồi JSON cần có `request_id`, `company_ref`, `project_ref`, `status`. Khi `status` là `confirmed`, trả thêm `invoice_ref`, `invoice_version` (số nguyên dương) và `lines`. Mỗi dòng gồm `allocation_id`, `invoice_line_ref`, `minutes`, `entry_version`, `rate_version`. Timesheets kiểm tra đủ dòng, mã dòng duy nhất và khớp số phút, phiên bản trước khi xác nhận. Khi `status` là `pending_confirmation`, Timesheets giữ chỗ và chờ gửi lại cùng mã. Phản hồi sai phạm vi hoặc lỗi HTTP không được ghi nhận thành công. Các trường này cần được đối chiếu với hợp đồng thực tế của Invoicing trước khi bật.

## Gửi đợt đã lưu

Gọi `POST /modules/timesheets/companies/{company}/projects/{project}/billing-batches/{batch}/send` bằng phiên đăng nhập và CSRF. Người gọi cần quyền `export Timesheets {company}/{project}` và `reconcile Timesheets {company}/{project}`. URL và token lấy từ cấu hình máy chủ, không nhận từ yêu cầu.

Kết nối mặc định tắt. Sau khi đối chiếu hợp đồng, cấu hình `TIMESHEETS_INVOICING_ENABLED`, `TIMESHEETS_INVOICING_ENDPOINT` (HTTPS) và `TIMESHEETS_INVOICING_TOKEN` trong môi trường bảo mật. Lỗi cấu hình trả 503, lỗi bên nhận hoặc phản hồi không khớp trả 502. Đợt vẫn chờ đối soát và được gửi lại cùng mã. Đợt đã xác nhận không gửi lần nữa.
