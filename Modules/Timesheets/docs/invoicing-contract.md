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
3. Khi Invoicing xác nhận, lưu invoice_ref, thời điểm và chuyển đợt, dòng sang confirmed. Không tự xác nhận khi chỉ mới tạo đợt.
4. Điều chỉnh giờ đã xuất hóa đơn chuyển reconciling. Chủ nguồn cần thống nhất cách phát hành và lưu chứng từ bù trước khi xác nhận thật.

Các hàm trong [dịch vụ](../Services/BillingReconciliationService.php) mô phỏng điểm gọi và xác nhận có kiểm tra quyền. Chưa có kết nối mạng, cơ chế xác thực phản hồi Invoicing hoặc lưu mã chứng từ bù riêng. Không dùng mô phỏng để tuyên bố tích hợp thật đã đạt.
