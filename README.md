# Timesheets – Bảng chấm công theo dự án

Timesheets là phân hệ của ERP.Core, dùng để ghi nhận, duyệt và tổng hợp thời gian làm việc theo dự án và công việc. Giờ đã được duyệt có thể được bàn giao cho phân hệ Invoicing theo quyền và quy tắc tính phí.

Phạm vi được đối chiếu với [đặc tả Timesheets của giảng viên](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Timesheets/REQUIREMENTS.md). Đây là repo lưu module và tài liệu nhóm trong `Modules/Timesheets/`.

## Chức năng chính

| Luồng | Nội dung |
| --- | --- |
| TSH-MF-01 · Ghi giờ thủ công | Nhân viên chọn ngày, dự án, công việc và nhập thời gian. Hệ thống kiểm tra phân công, kỳ và khoảng giờ trùng. |
| TSH-MF-02 · Bộ đếm | Bắt đầu, dừng bộ đếm và xác nhận dòng giờ theo quy tắc làm tròn. |
| TSH-MF-03 · Nộp và duyệt | Nhân viên nộp bảng giờ theo kỳ. Quản lý duyệt hoặc từ chối trong phạm vi dự án được cấp quyền. |
| TSH-MF-04 · Điều chỉnh | Lập yêu cầu điều chỉnh giờ đã duyệt hoặc khóa, giữ liên kết và lịch sử của bản gốc. |
| TSH-MF-05 · Bàn giao tính phí | Tổng hợp giờ đủ điều kiện, bàn giao cho Invoicing và theo dõi trạng thái đối soát. |
| TSH-MF-06 / TSH-MF-07 · Hỗ trợ AI | Gợi ý công việc cho dòng giờ nháp và soạn mô tả gửi khách có dẫn nguồn. Người dùng xác nhận trước khi áp dụng. |

Các luồng trên là phạm vi đặc tả. Xem [đặc tả Timesheets](Modules/Timesheets/REQUIREMENTS.md) và [ma trận kiểm thử](Modules/Timesheets/Tests/test-matrix.md) để biết tiêu chí và mức độ đã kiểm chứng.

## Trạng thái tuần 1

Theo [báo cáo thành viên](markdown.md), 16/25 sản phẩm đã được ghi nhận cho phạm vi tuần 1. Phân công tiếp nhận cho 5 thành viên cần xác nhận bàn giao trước khi tính 100% cá nhân. Chín mã còn mở chuyển sang tuần 2. Bản thử đã có luồng ghi giờ và kiểm tra quyền duyệt. Xem [kế hoạch hỗ trợ](docs/timesheets/ke-hoach-ho-tro-tuan-1.md) để biết phần còn thiếu và cách phối hợp.

## Người dùng và phân quyền

- **Nhân viên** ghi giờ và gửi bảng giờ của mình.
- **Quản lý dự án** duyệt giờ thuộc dự án được phân công.
- **Người tổng hợp** xem và xuất giờ trong phạm vi được cấp quyền.

## Công nghệ và chạy thử

Module sử dụng PHP, Laravel, Blade và cơ sở dữ liệu của ERP.Core. Repo lưu module và tài liệu nhóm. Để chạy giao diện, cần ghép module vào môi trường ERP.Core riêng theo [hướng dẫn cài đặt và kiểm thử](Modules/Timesheets/README.md).

Từ gốc repo, có thể kiểm tra công cụ dữ liệu bằng Python 3.10 trở lên.

```powershell
python -B -m unittest discover -s Modules/Timesheets/Tests -p test_prepare.py
```

## Tài liệu dự án

- [Khai báo tùy chỉnh](Modules/Timesheets/CUSTOMIZATION.md) · quy tắc nghiệp vụ và phạm vi thay đổi.
- [Sơ đồ dữ liệu](Modules/Timesheets/docs/erd.md) · các bảng và quan hệ.
- [Tích hợp](Modules/Timesheets/docs/integrations.md) · hợp đồng, đầu nhận sự kiện và luồng nộp giờ. Cầu nối đã được thử bằng dữ liệu cách ly; kết nối nguồn thật còn chờ.
- [T006](Modules/Timesheets/docs/t006-ui-flow.md) · giao diện và luồng ghi giờ.
- [T007](Modules/Timesheets/docs/t007-source-contract.md) · hợp đồng nguồn và giới hạn mô phỏng.
- [T010](Modules/Timesheets/docs/t010-test-handover.md) · ma trận kiểm thử và bàn giao.
- [Kế hoạch hỗ trợ](docs/timesheets/ke-hoach-ho-tro-tuan-1.md) · phạm vi tuần 1 và việc chuyển tiếp tuần 2.
- [Rà soát nội bộ TV1](docs/timesheets/tv1-review-week1.md) · [Hồ sơ T005](docs/timesheets/T005-decisions.md).
- [Tiến độ tuần 1](docs/timesheets/tuan-1.md) · [Báo cáo thành viên](markdown.md).
- [Hướng dẫn dữ liệu AI](Modules/Timesheets/AI/README.md) · [Đề cương thực nghiệm](Modules/Timesheets/experiment_protocol.md) · [Chuẩn AI của giảng viên](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/AI_REQUIREMENTS_STANDARD.md).
- [Quy tắc làm việc](AGENTS.md) · [Nhật ký sử dụng AI](AI_USAGE.md).

### Cấu trúc thư mục TimeSheets

Cây dưới đây liệt kê các tệp được theo dõi trong repo nhóm. Chú thích sau dấu `#` giải thích vai trò từng tệp. Đọc [README của module](Modules/Timesheets/README.md) để cài đặt, chạy thử và kiểm tra Timesheets.

~~~text
Design-Web/
├── docs/
│   └── timesheets/
│       ├── tuan-1.md                                                                 # Theo dõi đầu việc và bằng chứng tuần 1
  │       ├── ke-hoach-ho-tro-tuan-1.md                                                 # Phân công hỗ trợ và điều kiện bàn giao
  │       ├── T005-decisions.md                                                         # Hồ sơ lựa chọn nghiệp vụ và xác nhận T005
│       ├── t007-technical-review.md                                                 # Xác nhận kỹ thuật nội bộ T007
│       └── tv1-review-week1.md                                                       # Kết quả rà soát nội bộ tuần 1
├── Modules/
│   └── Timesheets/
│       ├── AI/
│       │   ├── AI-01/
│       │   │   ├── dataset_manifest.json                                             # Khung khai báo nguồn và trạng thái dữ liệu
│       │   │   ├── labeling_guide.md                                                 # Hướng dẫn gán nhãn và rà soát
│       │   │   └── prepare_dataset.py                                                # Chạy kiểm tra dữ liệu cho tác vụ AI tương ứng
│       │   ├── AI-02/
│       │   │   ├── dataset_manifest.json                                             # Khung khai báo nguồn và trạng thái dữ liệu
│       │   │   ├── labeling_guide.md                                                 # Hướng dẫn gán nhãn và rà soát
│       │   │   └── prepare_dataset.py                                                # Chạy kiểm tra dữ liệu cho tác vụ AI tương ứng
│       │   ├── prepare.py                                                            # Kiểm tra và chia dữ liệu cho hai AI
│       │   └── README.md                                                             # Hướng dẫn chuẩn bị dữ liệu AI
│       ├── Config/
│       │   ├── config.php                                                            # Cấu hình module Laravel
│       │   └── invoicing.php                                                         # Cấu hình kết nối Invoicing
│       ├── Database/
│       │   └── Migrations/
│       │       ├── 2026_12_23_000001_create_timesheet_drafts.php                     # Tạo bảng dòng giờ nháp
│       │       ├── 2026_12_23_000002_create_tsh_timer_runs.php                       # Tạo bảng lần chạy bộ đếm
│       │       ├── 2026_12_23_000003_create_tsh_submissions.php                      # Tạo bảng hồ sơ nộp giờ
│       │       ├── 2026_12_23_000004_create_tsh_submission_lines.php                 # Tạo bảng dòng giờ nộp
│       │       ├── 2026_12_23_000005_create_tsh_corrections.php                      # Tạo bảng phiếu điều chỉnh
│       │       ├── 2026_12_23_000006_create_tsh_billing_batches.php                  # Tạo bảng đợt bàn giao tính phí
│       │       ├── 2026_12_23_000007_create_tsh_billing_lines.php                    # Tạo bảng dòng bàn giao tính phí
│       │       ├── 2026_12_23_000008_add_tsh_decision_and_handoff_audit_fields.php    # Thêm lý do từ chối và fingerprint bàn giao
│       │       ├── 2026_12_23_000009_create_tsh_source_states.php                     # Lưu trạng thái đồng bộ nguồn
│       │       ├── 2026_12_23_000010_add_tsh_planning_review.php                      # Lưu đối chiếu lịch và fingerprint nộp giờ
│       │       └── 2026_12_23_000011_add_tsh_invoice_version.php                    # Lưu phiên bản hóa đơn đã đối soát
│       ├── docs/
│       │   ├── corrections.md                                                        # Thiết kế điều chỉnh giờ đã duyệt
│       │   ├── docker-smoke.md                                                       # Kết quả kiểm thử Docker
│       │   ├── erd.md                                                                # Sơ đồ và quan hệ các bảng dữ liệu
│       │   ├── integrations.md                                                       # Hợp đồng tích hợp với phân hệ khác
│       │   ├── invoicing-contract.md                                                 # Hợp đồng bàn giao đề xuất với Invoicing
│       │   ├── report-sample.md                                                      # Mẫu báo cáo giờ và tính phí
│       │   ├── t006-ui-flow.md                                                        # Luồng giao diện và phạm vi T006
│       │   ├── t007-source-contract.md                                                # Hợp đồng nguồn và bằng chứng T007
│       │   ├── t010-test-handover.md                                                  # Ca thử và bàn giao T010
│       │   ├── t011-t012-review.md                                                    # Rà soát điều chỉnh và hợp đồng Invoicing
│       │   ├── tv3-ai02-cross-review.md                                               # Kết quả rà soát chéo AI-02 của TV3
│       │   └── tv3-week1-handover.md                                                 # Bàn giao T011–T015 của TV3
│       ├── Examples/
│       │   ├── ai_contract.json                                                      # Hợp đồng hai chức năng AI
│       │   ├── fixtures.json                                                         # Dữ liệu mẫu cho luồng thực hành
│       │   ├── README.md                                                             # Hướng dẫn chạy ví dụ ERP.Core
│       │   └── Workflow.php                                                          # Luồng xử lý mẫu từ ERP.Core
│       ├── Http/
│       │   └── Controllers/
│       │       ├── ApproveLineController.php                                         # Tiếp nhận thao tác duyệt dòng giờ
│       │       ├── AssetController.php                                               # Phục vụ CSS và JavaScript của module
│       │       ├── BillingCorrectionController.php                                  # API điều chỉnh và báo cáo giờ
│       │       ├── EntryController.php                                               # Xử lý yêu cầu bảng giờ cá nhân
│       │       ├── SourceEventController.php                                         # Nhận sự kiện nguồn theo quyền
│       │       └── SubmitTimesheetController.php                                     # Tiếp nhận yêu cầu nộp giờ
│       ├── Providers/
│       │   └── ModuleServiceProvider.php                                             # Nạp thành phần của module
│       ├── Resources/
│       │   ├── assets/
│       │   │   ├── css/
│       │   │   │   └── timesheets.css                                                 # Định dạng giao diện Timesheets
│       │   │   └── js/
│       │   │       └── timesheets.js                                                 # Xem trước thời lượng khi nhập giờ
│       │   └── views/
│       │       ├── day.blade.php                                                     # Trang chính ghép các phần giao diện
│       │       ├── form.blade.php                                                    # Biểu mẫu ghi giờ thủ công
│       │       ├── header.blade.php                                                  # Thanh điều hướng Timesheets
│       │       ├── journal.blade.php                                                 # Nhật ký giờ công trong ngày
│       │       ├── summary.blade.php                                                 # Tổng giờ và phân loại giờ
│       │       └── week.blade.php                                                    # Lịch và tổng giờ theo tuần
│       ├── Routes/
│       │   └── web.php                                                               # Khai báo route Laravel
│       ├── Services/
│       │   ├── BillingReconciliationService.php                                      # Xử lý điều chỉnh, bàn giao và tổng hợp giờ
│       │   ├── DraftEntries.php                                                      # Kiểm tra và lưu dòng giờ nháp
│       │   ├── InvoicingClient.php                                                  # Gửi đợt tính phí và kiểm tra phản hồi HTTPS
│       │   ├── InvoicingException.php                                               # Lỗi kết nối Invoicing kèm mã HTTP
│       │   ├── SourceBridge.php                                                      # Lưu trạng thái đồng bộ nguồn
│       │   ├── SourceProjection.php                                                  # Ánh xạ nguồn và đối chiếu lịch
│       │   ├── SubmissionService.php                                                 # Nộp giờ và lưu kết quả đối chiếu
│       │   └── TimePolicy.php                                                        # Quy tắc tính và kiểm tra thời gian
│       ├── Tests/
│       │   ├── docker/
│       │   │   ├── .gitattributes                                                    # Quy định định dạng dòng cho bộ thử Docker
│       │   │   ├── compose.yaml                                                      # Cấu hình dịch vụ kiểm thử Docker
│       │   │   ├── Dockerfile                                                        # Định nghĩa môi trường kiểm thử Docker
│       │   │   ├── Dockerfile.tv3                                                    # Môi trường PHP kiểm thử TV3
│       │   │   ├── http.sh                                                           # Kiểm tra truy cập HTTP trong môi trường thử
│       │   │   ├── test-tv3.ps1                                                      # Chạy kiểm thử TV3 trên MySQL và PostgreSQL
│       │   │   ├── test-t007.ps1                                                     # Chạy mô phỏng nguồn T007 trên MySQL và PostgreSQL
│       │   │   └── smoke.sh                                                          # Chạy kiểm tra nhanh bằng Docker
│       │   ├── fixtures/
│       │   │   └── week.php                                                          # Dữ liệu thử cho một tuần
│       │   ├── Support/
│       │   │   └── SimulatedSourceGateway.php                                         # Mô phỏng nguồn Employees, Project và Planning
│       │   ├── audit_t005.py                                                         # Kiểm tra hồ sơ quyết định T005
│       │   ├── BillingAndCorrectionTest.php                                          # Kiểm thử điều chỉnh và bàn giao TV3
│       │   ├── SourceIntegrationSimulationTest.php                                     # Kiểm thử mô phỏng tích hợp T007
│       │   ├── SourceBridgeTest.php                                                  # Kiểm thử cầu nối, nộp và duyệt giờ
│       │   ├── approval-access.php                                                   # Kiểm thử phạm vi quyền duyệt
│       │   ├── bootstrap.php                                                         # Khởi tạo môi trường kiểm thử PHP
│       │   ├── schema-sql.php                                                        # Kiểm tra SQL sinh từ migration
│       │   ├── seed-local.php                                                        # Tạo dữ liệu thử trong môi trường riêng
│       │   ├── t007_contract.py                                                      # Hợp đồng tham chiếu T007 ngoại tuyến
│       │   ├── test-matrix.md                                                        # Ma trận ca kiểm thử và bằng chứng
│       │   ├── test_t005_record.py                                                   # Kiểm thử hồ sơ T005
│       │   ├── test_t007_contract.py                                                 # Kiểm thử hợp đồng T007
│       │   ├── test_prepare.py                                                       # Kiểm thử công cụ chuẩn bị dữ liệu AI
│       │   └── verify.php                                                            # Chạy bộ kiểm tra module Timesheets
│       ├── CUSTOMIZATION.md                                                          # Phạm vi thay đổi và quy tắc nghiệp vụ
│       ├── experiment_protocol.md                                                    # Kế hoạch và điều kiện thử nghiệm AI
│       ├── README.md                                                                 # Giới thiệu module, cài đặt, sử dụng và tài liệu
│       └── REQUIREMENTS.md                                                           # Đặc tả Timesheets của giảng viên
├── .gitignore                                                                        # Loại trừ môi trường và dữ liệu cục bộ khỏi Git
├── AGENTS.md                                                                         # Quy tắc làm việc với đồ án Timesheets
├── AI_USAGE.md                                                                       # Nhật ký sử dụng AI
├── markdown.md                                                                       # Báo cáo tiến độ thành viên
├── README.md                                                                         # Tổng quan và hướng dẫn dự án
└── Rule.md                                                                           # Tóm tắt quy tắc làm việc

~~~
