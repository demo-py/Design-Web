# Hợp đồng tích hợp T007 và T012

Trạng thái đề xuất v1. TV2 đối chiếu ba nguồn nhân sự và công việc. TV3 đối chiếu hóa đơn. Chưa có xác nhận của các chủ phân hệ. Các tên sự kiện dưới đây là đề xuất nội bộ. Không suy ra có API bên ngoài đang hoạt động.

## Quy ước chung

Mỗi thông điệp mang schema_version, event_id (UUID), company_ref, source_ref, source_version, occurred_at (ISO 8601 có múi giờ) và correlation_id. Nhận theo quyền máy chủ, chỉ tin định danh nội bộ đã ánh xạ. Bỏ qua sự kiện lặp cùng nội dung. Mã trùng nhưng nội dung khác trả 409. Nếu phiên bản lùi hoặc mất chuỗi, giữ chờ và truy vấn lại nguồn, ghi nhật ký truy vết không chứa ghi chú nhạy cảm.

| Nguồn và hướng | Nội dung bắt buộc | Kiểm tra và xử lý khi lỗi |
|---|---|---|
| Employees → Timesheets, employee.changed | employee_ref, user_id, company_ref, active, effective_from/to, timezone, version | Ánh xạ nhân viên–tài khoản theo doanh nghiệp. Tài khoản dùng users.id. Không có định danh duy nhất hoặc đã nghỉ thì dừng ghi. Không sao chép hồ sơ nhân sự. |
| Project → Timesheets, assignment.changed | assignment_ref, employee_ref, project_ref, task_ref, project_name, task_name, valid_from/until, active, version | Đồng bộ vào tsh_assignments theo ánh xạ ổn định. Giới hạn theo ngày, người, doanh nghiệp và task. Tăng phiên bản khi đổi, từ chối phân công đã thu hồi. |
| Project → Timesheets, manager.changed | user_id, company_ref, project_ref, valid_from/until, active, version | Cấp hoặc thu hồi quyền Spatie `approve Timesheets C1/P1` theo đúng phạm vi. Chỉ chấp nhận mã an toàn gồm chữ, số, dấu chấm, gạch ngang, gạch dưới. Kiểm tra thêm quyền vào module. Danh sách gán quyền thử không thay thế đồng bộ thực. |
| Planning → Timesheets, schedule.lookup | employee_ref, company_ref, timezone, intervals[].start/end, revision, absence | Đối chiếu lịch tại thời điểm nộp, kể cả ngày tiếp theo của ca đêm. Ngoài lịch yêu cầu giải trình. Mất nguồn thì không tự duyệt. Không biến lịch dự kiến thành giờ thực. |
| Timesheets → Invoicing, billing.request | request_id, period_id, contract_ref, currency, lines[] theo mô tả dưới | Chỉ dòng đã duyệt, đúng doanh nghiệp, có tính phí. Không đủ đơn giá hoặc hợp đồng thì giữ nháp. |
| Invoicing → Timesheets, billing.result | request_id, status, invoice_ref, invoice_version, lines[].allocation_id, invoice_line_ref, minutes, error_code, retryable | Đối chiếu mã, phiên bản và số phút. Chỉ xác nhận đủ dòng mới chốt đợt. Lỗi một phần giữ chờ đối soát, không tạo đợt mới thay cho lần thử lại. |

## Phần giờ và đơn giá

Mỗi dòng gửi allocation_id duy nhất, submission_line_id, entry_ref, entry_version, offset_minutes, minutes, rate_version, hourly_rate và mô tả được phép xuất đã duyệt nếu có. Số phút nguyên dương, đơn giá thập phân tối đa 4 chữ số sau dấu phẩy. Tính số tiền ở Invoicing theo hợp đồng, tránh nhân đôi làm tròn. Khóa dòng đã duyệt, kiểm tra khoảng [offset, offset + minutes) nằm trong số phút được duyệt và không giao với phần đã giữ hoặc chuyển. Nhiều yêu cầu đồng thời phải kiểm tra lại sau khi khóa.

Ví dụ hợp đồng thử đã ẩn danh, không dùng cho huấn luyện.

```json
{"schema_version":1,"event_id":"30000000-0000-4000-8000-000000000001","company_ref":"C1","source_ref":"batch-9","source_version":1,"occurred_at":"2026-12-28T09:00:00+07:00","correlation_id":"B9","request_id":"30000000-0000-4000-8000-000000000002","period_id":4,"contract_ref":"H1","currency":"VND","lines":[{"allocation_id":"30000000-0000-4000-8000-000000000003","submission_line_id":7,"entry_ref":"E1","entry_version":2,"offset_minutes":0,"minutes":90,"hourly_rate":"200000.0000","rate_version":"R1"}]}
```

Xác nhận trả cùng request_id và allocation_id, status confirmed, invoice_ref INV9, invoice_version 1, invoice_line_ref INV9-1 và 90 phút. Timeout hoặc 5xx thì tra cứu theo request_id trước khi gửi lại cùng mã. 403 dừng và kiểm tra quyền, 409 đối chiếu phiên bản, 422 sửa dữ liệu qua quy trình có lịch sử. Đề xuất thử lại sau 1, 5, 15 phút, sau đó giữ reconciling và báo người tổng hợp. Không giữ giao dịch DB trong lúc gọi mạng.

## Xác nhận liên nhóm

Mỗi chủ nguồn cần cung cấp mã phiên bản hợp đồng, người duyệt, ngày, liên kết ca thành công, từ chối, gửi lại và thu hồi quyền. Chưa có bằng chứng ký nhận của Employees, Project, Planning và Invoicing. Mục tiêu này còn mở ở T007 và T012.
