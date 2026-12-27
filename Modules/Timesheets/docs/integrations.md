# Hợp đồng tích hợp T007 và T012

## Cầu nối T007 trong Timesheets

[SourceBridge](../Services/SourceBridge.php) tiếp nhận sự kiện qua `POST /modules/timesheets/sources/{source}/{company}/events`. Tuyến dùng đăng nhập, quyền `access Timesheets` và quyền riêng `sync Timesheets {source} {company}` trên máy chủ. Chỉ cấp quyền đồng bộ cho tài khoản tích hợp được quản trị xác minh. Tuyến web yêu cầu CSRF theo middleware của ERP.Core.

Sau khi chạy migration, gửi lần lượt Employees (nhân viên), Project (phân công và quản lý), Planning (lịch công bố). Mỗi sự kiện theo hợp đồng bên dưới và bắt đầu phiên bản 1 cho mỗi khóa nguồn. Gửi lại cùng sự kiện trả `duplicate`; xung đột hoặc thiếu phiên bản cần đối soát. Trạng thái và ánh xạ phân công được lưu trong giao dịch. Khi một doanh nghiệp bắt đầu đồng bộ, việc ghi giờ và duyệt chỉ dùng phân công đã nhập; duyệt còn cần quyền dự án và quản lý còn hiệu lực trong dữ liệu nguồn.

Planning gửi thêm `coverage_from`, `coverage_until` theo ngày địa phương, bao gồm hai đầu. Mỗi sự kiện là toàn bộ lịch đã công bố của nhân viên trong khoảng bao phủ. Dữ liệu mới thay bản lịch trước. Ngoài khoảng bao phủ hoặc sai múi giờ, hệ thống giữ trạng thái chờ.

Nộp giờ qua `POST /modules/timesheets/companies/{company}/periods/{period}/submit` với `request_id` và `entries` gồm `id`, `version`, `reason` tùy trường hợp. Giờ ngoài lịch cần giải trình. Khi duyệt, hệ thống kiểm tra lại quyền quản lý và phiên bản lịch đã đối chiếu. Lịch thay đổi trả 409 để đối soát.

Đây là đầu nhận phía Timesheets. ERP.Core tại commit 1cc701c hiện chỉ có tuyến thực hành cho ba nguồn. Cần chủ nguồn xác nhận hợp đồng, cấp quyền và triển khai bên gửi sự kiện thật. Chưa xác minh kết nối liên phân hệ thực tế. Chạy `php Modules/Timesheets/Tests/SourceBridgeTest.php` trong ERP.Core thử riêng để kiểm tra cầu nối và luồng nộp, duyệt.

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
| Invoicing → Timesheets, billing.result | request_id, status, invoice_ref, invoice_version, lines[].allocation_id, invoice_line_ref, minutes, entry_version, rate_version, error_code, retryable | Đối chiếu mã, phiên bản và số phút. Chỉ xác nhận đủ dòng mới chốt đợt. Lỗi một phần giữ chờ đối soát, không tạo đợt mới thay cho lần thử lại. |

## Phần giờ và đơn giá

Mỗi dòng gửi allocation_id duy nhất, submission_line_id, entry_ref, entry_version, offset_minutes, minutes, rate_version, hourly_rate và mô tả được phép xuất đã duyệt nếu có. Số phút nguyên dương, đơn giá thập phân tối đa 4 chữ số sau dấu phẩy. Tính số tiền ở Invoicing theo hợp đồng, tránh nhân đôi làm tròn. Khóa dòng đã duyệt, kiểm tra khoảng [offset, offset + minutes) nằm trong số phút được duyệt và không giao với phần đã giữ hoặc chuyển. Nhiều yêu cầu đồng thời phải kiểm tra lại sau khi khóa.

Ví dụ hợp đồng thử đã ẩn danh, không dùng cho huấn luyện.

```json
{"schema_version":1,"event_id":"30000000-0000-4000-8000-000000000001","company_ref":"C1","source_ref":"batch-9","source_version":1,"occurred_at":"2026-12-28T09:00:00+07:00","correlation_id":"B9","request_id":"30000000-0000-4000-8000-000000000002","period_id":4,"contract_ref":"H1","currency":"VND","lines":[{"allocation_id":"30000000-0000-4000-8000-000000000003","submission_line_id":7,"entry_ref":"E1","entry_version":2,"offset_minutes":0,"minutes":90,"hourly_rate":"200000.0000","rate_version":"R1"}]}
```

Xác nhận trả cùng request_id và allocation_id, status confirmed, invoice_ref INV9, invoice_version 1, invoice_line_ref INV9-1 và 90 phút. Timeout hoặc 5xx thì tra cứu theo request_id trước khi gửi lại cùng mã. 403 dừng và kiểm tra quyền, 409 đối chiếu phiên bản, 422 sửa dữ liệu qua quy trình có lịch sử. Đề xuất thử lại sau 1, 5, 15 phút, sau đó giữ reconciling và báo người tổng hợp. Không giữ giao dịch DB trong lúc gọi mạng.

## Xác nhận liên nhóm

Mỗi chủ nguồn cần cung cấp mã phiên bản hợp đồng, người duyệt, ngày, liên kết ca thành công, từ chối, gửi lại và thu hồi quyền. Chưa có bằng chứng ký nhận của Employees, Project, Planning và Invoicing. Mục tiêu này còn mở ở T007 và T012.

## T007 · Đối chiếu nguồn Employees, Project và Planning

Xem [kết quả xác nhận kỹ thuật nội bộ](../../../docs/timesheets/t007-technical-review.md). Các ca thử dùng dữ liệu giả; xác nhận của chủ nguồn vẫn được theo dõi riêng.

**Trạng thái** đã rà soát đặc tả và mã nền, còn chờ chủ nguồn xác nhận. Các tên trường và sự kiện bên dưới là đề xuất trao đổi của Timesheets. Chưa có API đồng bộ hoặc xác nhận quyền sử dụng dữ liệu thực trong mã nền đã đối chiếu.

### Căn cứ tại ERP.Core 1cc701c

| Nguồn | Điều đã xác minh | Giới hạn |
| --- | --- | --- |
| [Employees, mục 3, 4, 7](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Employees/REQUIREMENTS.md) | Có mã nhân viên, đơn vị, ngày hiệu lực, trạng thái và yêu cầu thu hồi quyền khi nghỉ. | [User.php](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/app/Models/User.php) có tài khoản và quyền, chưa có ánh xạ nhân viên–doanh nghiệp được xác nhận. |
| [Project, mục 3, 4, 7](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Project/REQUIREMENTS.md) | Quản lý dự án phân công; công việc có người nhận và trạng thái. Project nhận giờ thực tế đã duyệt từ Timesheets. | Chưa xác nhận định danh phân công ổn định, cơ chế thu hồi quyền quản lý và sự kiện thực tế. |
| [Planning, mục 4, 7](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Planning/REQUIREMENTS.md) | Lịch công bố có nguồn lực, công việc, thời gian và múi giờ. Planning cung cấp kế hoạch để so với giờ thực tế. | Chính sách giải trình ngoài lịch và nguồn lịch công bố còn chờ xác nhận. |

Các [route Employees](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Employees/Routes/web.php), [Project](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Project/Routes/web.php) và [Planning](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Planning/Routes/web.php) hiện trỏ tới bài thực hành. Các fixture của bài mẫu không đại diện dữ liệu nhân sự, phân công hoặc lịch thật.

### Ánh xạ đề xuất

| Dữ liệu | Đích hoặc cách sử dụng | Điểm cần chủ nguồn chốt |
| --- | --- | --- |
| `employee_ref`, `user_id`, `company_ref`, `active`, khoảng hiệu lực | Ánh xạ nhân viên có hiệu lực sang `users.id` và `tsh_assignments.user_id`; lấy doanh nghiệp từ nguồn đã xác minh. | Khóa duy nhất theo doanh nghiệp, ngày hiệu lực nghỉ việc, nơi quản lý ánh xạ và xử lý nhiều tài khoản. |
| `assignment_ref`, `project_ref`, `task_ref`, tên, khoảng hiệu lực, `active`, `version` | `tsh_assignments` lưu người, doanh nghiệp, dự án, việc, thời hạn và phiên bản. | Bảng hiện chưa lưu `assignment_ref` nguồn. Cần chốt khóa ánh xạ ổn định và cơ chế cập nhật/thu hồi trước khi đồng bộ. |
| Quản lý theo doanh nghiệp và dự án, thời hạn, trạng thái | Quyền `approve Timesheets C1/P1` và `access Timesheets` được kiểm tra riêng ở máy chủ. | Cần chốt người cấp/thu hồi và cách kiểm tra hiệu lực theo thời gian. Quyền Spatie hiện không tự hết hạn theo hợp đồng đề xuất. |
| Lịch đã công bố, múi giờ, khoảng thời gian, phiên bản và nghỉ phép | So sánh với giờ thực tế khi nộp; giữ nguyên giờ thực tế. | Chốt nguồn lịch công bố, quy tắc ngoài lịch, cách ghi lý do và xử lý lịch đổi hoặc mất nguồn. Chưa có kết nối Planning. |

Ngày hiệu lực được đề xuất tính cả ngày đầu và cuối theo ngày địa phương của doanh nghiệp. Thời điểm sự kiện có múi giờ. Phiên bản nguồn và phiên bản bản ghi Timesheets cần được ánh xạ riêng, không giả định luôn bằng nhau. Chỉ nhận dữ liệu qua kênh máy chủ đã xác thực. Không sao chép hồ sơ nhân sự nhạy cảm.

Ví dụ sự kiện phân công đề xuất, chỉ dùng để trao đổi hợp đồng. Các mã là dữ liệu giả.

~~~json
{
  "schema_version": 1,
  "event_id": "30000000-0000-4000-8000-000000000011",
  "company_ref": "C1",
  "source_ref": "ASG-1",
  "source_version": 3,
  "occurred_at": "2026-12-28T09:00:00+07:00",
  "correlation_id": "ASG-1-3",
  "type": "assignment.changed",
  "payload": {
    "assignment_ref": "ASG-1",
    "employee_ref": "EMP-1",
    "project_ref": "P1",
    "task_ref": "T1",
    "project_name": "Dự án mẫu",
    "task_name": "Công việc mẫu",
    "valid_from": "2026-12-28",
    "valid_until": "2027-01-03",
    "active": true
  }
}
~~~

Trong ví dụ, `employee_ref` phải được giải qua ánh xạ nhân sự đã xác nhận. `source_version` chỉ mô tả phiên bản phía Project. Không dùng trực tiếp làm khóa chính hoặc phiên bản nội bộ của `tsh_assignments`.

### Ca kiểm tra khi xác nhận tích hợp

| Ca | Kết quả mong đợi |
| --- | --- |
| Nhân viên đang làm có đúng phân công trong ngày | Cho ghi nháp đúng người, dự án và công việc. |
| Nhân viên nghỉ việc hoặc phân công đã thu hồi | Từ chối ghi mới và kiểm tra lại quyền khi áp dụng thay đổi. |
| Phân công đổi phiên bản sau khi mở form | Báo xung đột, yêu cầu tải lại. |
| Gửi lại cùng mã sự kiện và cùng nội dung | Không tạo tác động lần hai. Cùng mã khác nội dung cần báo xung đột. |
| Sự kiện đến sai thứ tự hoặc thiếu phiên bản | Giữ chờ, đối soát nguồn trước khi áp dụng. |
| Người duyệt thuộc dự án khác hoặc quyền hết hiệu lực | Từ chối duyệt. |
| Ca qua ngày, khác múi giờ hoặc lịch thay đổi | So sánh theo múi giờ đã chốt và phiên bản lịch công bố. Ghi lý do ngoài lịch theo quyết định G0. |
| Nguồn bị tắt hoặc không phản hồi | Hiển thị trạng thái chờ đối soát, không tự cấp quyền hoặc xác nhận lịch. |

Các ca trên là tiêu chí bàn giao cho tích hợp thật. Bộ thử Timesheets hiện dùng fixture và không chứng minh các sự kiện liên phân hệ đã chạy.

### Xác nhận và bàn giao cho TV1

| Chủ nguồn | Nội dung cần xác nhận | Trạng thái |
| --- | --- | --- |
| Employees | Ánh xạ nhân viên–tài khoản–doanh nghiệp, hiệu lực và thu hồi | Chờ xác nhận |
| Project | Khóa phân công, phiên bản, quyền quản lý và thu hồi | Chờ xác nhận |
| Planning | Lịch công bố, múi giờ, nghỉ và ngoại lệ ngoài lịch | Chờ xác nhận |

TV2 đã xác nhận rà soát kỹ thuật T007 theo thông tin nhóm. TV1 chốt phạm vi rà soát tuần 1. Việc thu thập phiên bản hợp đồng, người xác nhận, ngày và bằng chứng từ ba chủ nguồn cùng kiểm thử kết nối thật được theo dõi riêng trước khi bật đồng bộ. Kết quả này chưa xác nhận T005/G0. T012 về Invoicing do TV3 phụ trách và vẫn theo dõi riêng.
