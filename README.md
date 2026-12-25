# Timesheets – Bảng chấm công theo dự án

Repo lưu module Timesheets cho ERP.Core, tài liệu nhóm và bộ kiểm thử. Phạm vi đặc tả gồm ghi giờ, bộ đếm, duyệt, điều chỉnh, bàn giao tính phí và hai chức năng AI. Xem tài liệu module để biết phần đã triển khai.

### Cấu trúc thư mục TimeSheets

Chú thích sau dấu `#` mô tả vai trò từng thư mục và tệp. Các đường dẫn trong cây là đường dẫn được Git theo dõi.

~~~text
Design-Web/
├── docs/                                                                             # Tài liệu dự án
│   └── timesheets/                                                                   # Tài liệu tiến độ nhóm
│       └── tuan-1.md                                                                 # Theo dõi đầu việc và bằng chứng tuần 1
├── Modules/                                                                          # Mã các module
│   └── Timesheets/                                                                   # Module bảng chấm công
│       ├── AI/                                                                       # Công cụ và tài liệu dữ liệu AI
│       │   ├── AI-01/                                                                # Gợi ý dự án và công việc
│       │   │   ├── dataset_manifest.json                                             # Khung khai báo nguồn và trạng thái dữ liệu
│       │   │   ├── labeling_guide.md                                                 # Hướng dẫn gán nhãn và rà soát
│       │   │   └── prepare_dataset.py                                                # Kiểm tra và chia dữ liệu của từng AI
│       │   ├── AI-02/                                                                # Soạn mô tả gửi khách
│       │   │   ├── dataset_manifest.json                                             # Khung khai báo nguồn và trạng thái dữ liệu
│       │   │   ├── labeling_guide.md                                                 # Hướng dẫn gán nhãn và rà soát
│       │   │   └── prepare_dataset.py                                                # Kiểm tra và chia dữ liệu của từng AI
│       │   ├── prepare.py                                                            # Điều phối công cụ chuẩn bị dữ liệu AI
│       │   └── README.md                                                             # Hướng dẫn chuẩn bị dữ liệu AI
│       ├── Config/                                                                   # Cấu hình module
│       │   └── config.php                                                            # Cấu hình module Laravel
│       ├── Database/                                                                 # Thiết kế cơ sở dữ liệu
│       │   └── Migrations/                                                           # Các bước tạo bảng
│       │       ├── 2026_12_23_000001_create_timesheet_drafts.php                     # Tạo bảng dòng giờ nháp
│       │       ├── 2026_12_23_000002_create_tsh_timer_runs.php                       # Tạo bảng lần chạy bộ đếm
│       │       ├── 2026_12_23_000003_create_tsh_submissions.php                      # Tạo bảng hồ sơ nộp giờ
│       │       ├── 2026_12_23_000004_create_tsh_submission_lines.php                 # Tạo bảng dòng giờ nộp
│       │       ├── 2026_12_23_000005_create_tsh_corrections.php                      # Tạo bảng phiếu điều chỉnh
│       │       ├── 2026_12_23_000006_create_tsh_billing_batches.php                  # Tạo bảng đợt bàn giao tính phí
│       │       └── 2026_12_23_000007_create_tsh_billing_lines.php                    # Tạo bảng dòng bàn giao tính phí
│       ├── docs/                                                                     # Tài liệu dự án
│       │   ├── corrections.md                                                        # Thiết kế điều chỉnh giờ đã duyệt
│       │   ├── docker-smoke.md                                                       # Kết quả kiểm thử Docker
│       │   ├── erd.md                                                                # Sơ đồ và quan hệ các bảng dữ liệu
│       │   ├── integrations.md                                                       # Hợp đồng tích hợp với phân hệ khác
│       │   └── report-sample.md                                                      # Mẫu báo cáo giờ và tính phí
│       ├── Examples/                                                                 # Ví dụ thực hành của ERP.Core
│       │   ├── ai_contract.json                                                      # Hợp đồng hai chức năng AI
│       │   ├── fixtures.json                                                         # Dữ liệu mẫu cho luồng thực hành
│       │   ├── README.md                                                             # Hướng dẫn chạy ví dụ ERP.Core
│       │   └── Workflow.php                                                          # Luồng xử lý mẫu từ ERP.Core
│       ├── Http/                                                                     # Xử lý HTTP
│       │   └── Controllers/                                                          # Các bộ xử lý yêu cầu
│       │       ├── ApproveLineController.php                                         # Tiếp nhận thao tác duyệt dòng giờ
│       │       └── EntryController.php                                               # Xử lý yêu cầu bảng giờ cá nhân
│       ├── Providers/                                                                # Đăng ký thành phần Laravel
│       │   └── ModuleServiceProvider.php                                             # Nạp thành phần của module
│       ├── Resources/                                                                # Tài nguyên giao diện
│       │   └── views/                                                                # Mẫu giao diện Blade
│       │       ├── day.blade.php                                                     # Giao diện bảng giờ theo ngày
│       │       └── style.blade.php                                                   # Kiểu hiển thị cho bảng giờ
│       ├── Routes/                                                                   # Đường dẫn chức năng
│       │   └── web.php                                                               # Khai báo route Laravel
│       ├── Services/                                                                 # Logic nghiệp vụ
│       │   ├── DraftEntries.php                                                      # Kiểm tra và lưu dòng giờ nháp
│       │   └── TimePolicy.php                                                        # Quy tắc tính và kiểm tra thời gian
│       ├── Tests/                                                                    # Kiểm thử module
│       │   ├── docker/                                                               # Môi trường kiểm thử Docker
│       │   │   ├── .gitattributes                                                    # Quy định định dạng dòng cho bộ thử Docker
│       │   │   ├── compose.yaml                                                      # Cấu hình dịch vụ kiểm thử Docker
│       │   │   ├── Dockerfile                                                        # Định nghĩa môi trường kiểm thử Docker
│       │   │   ├── http.sh                                                           # Kiểm tra truy cập HTTP trong môi trường thử
│       │   │   └── smoke.sh                                                          # Chạy kiểm tra nhanh bằng Docker
│       │   ├── fixtures/                                                             # Dữ liệu thử
│       │   │   └── week.php                                                          # Dữ liệu thử cho một tuần
│       │   ├── approval-access.php                                                   # Kiểm thử phạm vi quyền duyệt
│       │   ├── bootstrap.php                                                         # Khởi tạo môi trường kiểm thử PHP
│       │   ├── schema-sql.php                                                        # Kiểm tra SQL sinh từ migration
│       │   ├── seed-local.php                                                        # Tạo dữ liệu thử trong môi trường riêng
│       │   ├── test-matrix.md                                                        # Ma trận ca kiểm thử và bằng chứng
│       │   ├── test_prepare.py                                                       # Kiểm thử công cụ chuẩn bị dữ liệu AI
│       │   └── verify.php                                                            # Chạy bộ kiểm tra module Timesheets
│       ├── CUSTOMIZATION.md                                                          # Phạm vi thay đổi và quy tắc nghiệp vụ
│       ├── experiment_protocol.md                                                    # Kế hoạch và điều kiện thử nghiệm AI
│       ├── README.md                                                                 # Hướng dẫn ghép và chạy module Laravel
│       └── REQUIREMENTS.md                                                           # Đặc tả Timesheets của giảng viên
├── .gitignore                                                                        # Loại trừ môi trường và dữ liệu cục bộ khỏi Git
├── AGENTS.md                                                                         # Quy tắc làm việc với đồ án Timesheets
├── AI_USAGE.md                                                                       # Nhật ký sử dụng AI
├── markdown.md                                                                       # Báo cáo tiến độ thành viên
├── README.md                                                                         # Tổng quan và hướng dẫn dự án
└── Rule.md                                                                           # Tóm tắt quy tắc làm việc

~~~

## Bắt đầu

1. Đọc [đặc tả Timesheets](Modules/Timesheets/REQUIREMENTS.md), đặc biệt mục 13 về AI.
2. Xem [hướng dẫn chạy module](Modules/Timesheets/README.md) để ghép vào môi trường ERP.Core riêng và chạy kiểm thử.
3. Xem [hướng dẫn dữ liệu AI](Modules/Timesheets/AI/README.md) và [đề cương thực nghiệm](Modules/Timesheets/experiment_protocol.md) trước khi chuẩn bị dữ liệu.
4. Theo dõi [tiến độ tuần 1](docs/timesheets/tuan-1.md) và [báo cáo thành viên](markdown.md).

## Phạm vi hiện tại

Mã nguồn module và bộ kiểm thử đã có trong repo. Cần môi trường ERP.Core để chạy Laravel. Hai AI còn cần nguồn dữ liệu được cấp quyền, nhãn được rà soát và phê duyệt G0–G1 trước khi huấn luyện chính thức.

Đọc [chuẩn AI của giảng viên](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/AI_REQUIREMENTS_STANDARD.md). Quy tắc làm việc nằm tại [AGENTS.md](AGENTS.md), nhật ký hỗ trợ tại [AI_USAGE.md](AI_USAGE.md).
