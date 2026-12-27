# Timesheets · Sơ đồ dữ liệu T003

Bốn bảng nền và sáu bảng nghiệp vụ dùng khóa chính id tự tăng. Bảng trạng thái nguồn dùng company_ref làm khóa chính, nâng tổng số bảng Timesheets lên 11. users thuộc lõi và không tính vào 11 bảng. Các mã bên ngoài là tham chiếu nghiệp vụ, không tạo khóa ngoại chéo cơ sở dữ liệu. Mũi quan hệ thể hiện khóa ngoại thực ở từng bảng. ID người duyệt cho phép trống đến lúc ra quyết định.

```mermaid
erDiagram
    users {
        bigint id PK
    }
    tsh_assignments {
        bigint id PK
        bigint user_id FK
        varchar company_ref
        varchar project_ref
        varchar task_ref
        varchar project_name
        varchar task_name
        date valid_from
        date valid_until
        bool active
        int version
    }
    tsh_periods {
        bigint id PK
        varchar company_ref
        date starts_on
        date ends_on
        varchar status
        int version
    }
    tsh_entries {
        bigint id PK
        bigint user_id FK
        bigint assignment_id FK
        bigint period_id FK
        int assignment_version
        int period_version
        date work_date
        varchar timezone
        int start_minute
        int end_minute
        bool billable
        varchar description
        varchar status
        int version
        uuid request_id
        datetime created_at "nullable"
        datetime updated_at "nullable"
    }
    tsh_events {
        bigint id PK
        bigint entry_id FK
        bigint actor_id FK
        varchar action
        int version
        datetime created_at
    }
    tsh_timer_runs {
        bigint id PK
        uuid run_id UK
        bigint user_id FK
        bigint assignment_id FK
        int assignment_version
        datetime started_at
        datetime stopped_at "nullable"
        date work_date
        varchar timezone
        varchar slot
        varchar status
        int rounded_minutes "nullable"
        bigint entry_id FK, UK "nullable"
        int version
        datetime created_at "nullable"
        datetime updated_at "nullable"
    }
    tsh_submissions {
        bigint id PK
        bigint user_id FK
        bigint period_id FK
        int period_version
        uuid request_id
        varchar request_fingerprint "nullable"
        datetime submitted_at
        varchar status
        int version
        datetime created_at "nullable"
        datetime updated_at "nullable"
    }
    tsh_submission_lines {
        bigint id PK
        bigint submission_id FK
        bigint entry_id FK
        int entry_version
        varchar company_ref
        varchar project_ref
        int minutes
        bool billable
        varchar status
        bigint reviewer_id FK "nullable"
        datetime decided_at "nullable"
        varchar reason "nullable"
        text planning_review "nullable"
        int version
        datetime created_at "nullable"
        datetime updated_at "nullable"
    }
    tsh_corrections {
        bigint id PK
        bigint entry_id FK
        int entry_version
        bigint requested_by FK
        bigint reviewer_id FK "nullable"
        uuid request_id
        int original_minutes
        int delta_minutes
        varchar reason
        varchar invoice_ref "nullable"
        varchar status
        datetime decided_at "nullable"
        int version
        datetime created_at "nullable"
        datetime updated_at "nullable"
    }
    tsh_billing_batches {
        bigint id PK
        varchar company_ref
        bigint period_id FK
        bigint created_by FK
        uuid request_id
        varchar contract_ref
        varchar currency
        varchar status
        varchar invoice_ref "nullable"
        int invoice_version "nullable"
        datetime sent_at "nullable"
        datetime confirmed_at "nullable"
        varchar error_code "nullable"
        int version
        datetime created_at "nullable"
        datetime updated_at "nullable"
    }
    tsh_billing_lines {
        bigint id PK
        bigint batch_id FK
        bigint submission_line_id FK
        uuid allocation_id UK
        int offset_minutes
        int minutes
        varchar rate_version
        decimal hourly_rate
        varchar invoice_line_ref "nullable"
        varchar status
        int version
        datetime created_at "nullable"
        datetime updated_at "nullable"
    }
    tsh_source_states {
        varchar company_ref PK
        text state
    }
    users ||--o{ tsh_assignments : "user_id"
    users ||--o{ tsh_entries : "user_id"
    tsh_assignments ||--o{ tsh_entries : "assignment_id"
    tsh_periods ||--o{ tsh_entries : "period_id"
    tsh_entries ||--o{ tsh_events : "entry_id"
    users ||--o{ tsh_events : "actor_id"
    users ||--o{ tsh_timer_runs : "user_id"
    tsh_assignments ||--o{ tsh_timer_runs : "assignment_id"
    tsh_entries |o--o| tsh_timer_runs : "entry_id"
    users ||--o{ tsh_submissions : "user_id"
    tsh_periods ||--o{ tsh_submissions : "period_id"
    tsh_submissions ||--o{ tsh_submission_lines : "submission_id"
    tsh_entries ||--o{ tsh_submission_lines : "entry_id"
    users |o--o{ tsh_submission_lines : "reviewer_id"
    tsh_entries ||--o{ tsh_corrections : "entry_id"
    users ||--o{ tsh_corrections : "requested_by"
    users |o--o{ tsh_corrections : "reviewer_id"
    tsh_periods ||--o{ tsh_billing_batches : "period_id"
    users ||--o{ tsh_billing_batches : "created_by"
    tsh_billing_batches ||--o{ tsh_billing_lines : "batch_id"
    tsh_submission_lines ||--o{ tsh_billing_lines : "submission_line_id"
```

## Chỉ mục và trạng thái

U là khóa duy nhất, I là chỉ mục tìm kiếm. Mỗi nhóm cột trong ngoặc là một khóa ghép. Chưa tính chỉ mục phát sinh tự động của hệ quản trị. Trạng thái lưu bằng chuỗi. Sơ đồ mô tả cả những bước dự kiến của các tuần tiếp theo.

| Bảng | Chỉ mục | Vòng đời |
|---|---|---|
| `tsh_assignments` | I(user_id, active, valid_from) | Còn quyền trong thời hạn → hết hạn hoặc thu hồi. Tăng version mỗi lần thay đổi. |
| `tsh_periods` | U(company_ref, starts_on, ends_on) | open → pending → locked. Mở lại cần quyết định có thẩm quyền. |
| `tsh_entries` | U(user_id, request_id) · I(user_id, work_date, start_minute) | draft → submitted → approved / returned → locked hoặc quay lại nháp khi bị trả. Lưu phút kết thúc có thể lớn hơn 1440. |
| `tsh_events` | U(entry_id, version) | Chỉ thêm. Mỗi thay đổi của dòng tạo sự kiện theo phiên bản. |
| `tsh_timer_runs` | U(run_id) · U(user_id, slot) · U(entry_id) · I(assignment_id, work_date) | running → stopped → linked, hoặc cancelled. slot bằng running trong lúc chạy, sau đó bằng UUID lần chạy. |
| `tsh_submissions` | U(user_id, request_id) · I(period_id, user_id, status) | pending → approved hoặc returned. Kết luận khi tất cả dòng có quyết định. Nộp lại tạo lần mới. |
| `tsh_submission_lines` | U(submission_id, entry_id) · U(entry_id, entry_version) · I(company_ref, project_ref, status) · I(reviewer_id, status) | pending → approved hoặc returned. Lưu ảnh chụp, người duyệt và thời điểm. Trả lại phải có lý do. |
| `tsh_corrections` | U(requested_by, request_id) · I(entry_id, entry_version) · I(reviewer_id, status) · I(invoice_ref) | pending → rejected hoặc approved → applied. Nếu đã lập hóa đơn thì qua reconciling trước applied. |
| `tsh_billing_batches` | U(company_ref, request_id) · I(period_id, status) · I(created_by) · I(invoice_ref) | draft → sent → confirmed hoặc reconciling → confirmed / rejected. Giữ nguyên mã yêu cầu khi gửi lại. |
| `tsh_billing_lines` | U(allocation_id) · U(submission_line_id, offset_minutes) · I(batch_id, status) | reserved → sent → confirmed. Khi chưa rõ phản hồi giữ reserved hoặc sent và đối soát đợt. Không gán phần đã chuyển cho hóa đơn khác. |
| `tsh_source_states` | PK(company_ref) | Lưu ánh xạ, phiên bản, dấu vết sự kiện và lịch theo doanh nghiệp. Cập nhật trong giao dịch khi nhận sự kiện được cấp quyền. |

`request_fingerprint` giúp kiểm tra gửi lại yêu cầu nộp giờ. `planning_review` lưu kết quả đối chiếu lịch, phiên bản và giải trình khi ngoài lịch. Xem [hợp đồng tích hợp](integrations.md).

## Ràng buộc giao dịch

1. Tuần từ thứ Hai đến Chủ nhật theo múi giờ ứng dụng. Khóa người dùng và kiểm tra phân công, kỳ, ngày trước và ngày sau khi ghi. Khoảng nửa mở cho phép hai dòng liền kề. Ví dụ 23:00–01:00 lưu 1380–1500, cộng 120 phút vào ngày đầu.
2. Timer lưu mốc UTC và múi giờ. Khi bắt đầu, khóa người dùng và dùng slot cố định running. Khi dừng, khóa lần chạy, giữ nguyên kết quả nếu đã dừng. Chuyển slot sang run_id, giữ thời lượng làm tròn. Khi xác nhận, khóa cùng lần chạy và tạo nháp với request_id = run_id trong cùng giao dịch. Nếu đã có entry_id thì trả lại dòng cũ. Khóa duy nhất trên entry_id bỏ qua NULL để cho phép nhiều phiên chưa chuyển dòng.
3. Nộp theo người và kỳ. Lưu phiên bản entry sau khi chuyển sang submitted, số phút, loại giờ, mã dự án và doanh nghiệp tại lúc nộp. Mỗi lần duyệt đối chiếu phiên bản dòng và nguồn. Trả lại yêu cầu lý do. Không cập nhật ngầm ảnh chụp cũ khi nộp lại.
4. Xem [điều chỉnh](corrections.md) và [bàn giao](integrations.md). Khóa dòng duyệt trước khi cấp khoảng phút. Chỉ mục theo điểm bắt đầu chặn trùng điểm, còn kiểm tra giao nhau với mọi khoảng và tổng phút phải thực hiện trong giao dịch của dịch vụ bàn giao.
5. Không xóa dây chuyền. Hoàn tác trên DB thử theo thứ tự billing_lines, billing_batches, corrections, submission_lines, submissions, timer_runs, rồi events, entries, periods và assignments. Giữ nguyên users. Mọi thay đổi dữ liệu thật cần kế hoạch sao lưu và đối soát trước.
