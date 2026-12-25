# Timesheets – Bảng chấm công theo dự án

Phân hệ Timesheets dành cho ERP.Core, phục vụ ghi nhận thời gian làm việc theo dự án và công việc. Kho này lưu mã module Laravel, tài liệu thiết kế, kiểm thử và hồ sơ chuẩn bị hai chức năng AI của nhóm.

## Phạm vi đồ án

- Ghi giờ theo công việc, kiểm tra quyền phân công và thời gian trùng lặp.
- Đặc tả các luồng nộp, duyệt, điều chỉnh và bàn giao giờ tính phí.
- Chuẩn bị dữ liệu, tiêu chí đánh giá và tích hợp cho hai chức năng AI theo mục 13 của đặc tả.

| Chức năng | Nhiệm vụ | Tài liệu |
| --- | --- | --- |
| AI-01 · TV4 | Gợi ý dự án và công việc cho dòng giờ nháp từ ngữ cảnh được phép sử dụng. | [Hướng dẫn gán nhãn](Modules/Timesheets/AI/AI-01/labeling_guide.md) |
| AI-02 · TV5 | Đề xuất mô tả gửi khách dựa trên ghi chú có nguồn, kiểm soát tiết lộ thông tin. | [Hướng dẫn gán nhãn](Modules/Timesheets/AI/AI-02/labeling_guide.md) |

Hai chức năng có bộ dữ liệu và tiêu chí đánh giá riêng. Các manifest hiện là khung kiểm kê, chưa xác nhận đủ dữ liệu hoặc đạt nghiệm thu AI.

## Tài liệu và chạy kiểm tra

- [Đặc tả Timesheets](Modules/Timesheets/REQUIREMENTS.md) · yêu cầu nghiệp vụ và AI.
- [Hướng dẫn module](Modules/Timesheets/README.md) · ghép vào ERP.Core và chạy kiểm thử Laravel.
- [Hướng dẫn dữ liệu AI](Modules/Timesheets/AI/README.md) · kiểm kê và chia dữ liệu.
- [Đề cương thực nghiệm](Modules/Timesheets/experiment_protocol.md) · điều kiện đánh giá và phê duyệt.
- [Chuẩn AI của giảng viên](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/AI_REQUIREMENTS_STANDARD.md) · tiêu chí huấn luyện và nghiệm thu.
- [Tiến độ tuần 1](docs/timesheets/tuan-1.md) · [Báo cáo thành viên](markdown.md).
- [Quy tắc làm việc](AGENTS.md) · [Nhật ký sử dụng AI](AI_USAGE.md).

Chạy kiểm thử công cụ dữ liệu từ thư mục gốc bằng Python 3.10 trở lên.

```powershell
python -B -m unittest discover -s Modules/Timesheets/Tests -p test_prepare.py
```

Module cần môi trường ERP.Core để chạy Laravel. Xem hướng dẫn module để thiết lập môi trường thử riêng. Chỉ dùng dữ liệu được cấp quyền và đã xử lý theo quy định của nhóm.

### Cấu trúc thư mục TimeSheets

Chú thích sau dấu `#` giải thích vai trò từng tệp trong kho. Các thư mục được giữ trong cây để dễ tìm đường dẫn.

~~~text
Design-Web/
├── docs/
│   └── timesheets/
│       └── tuan-1.md                                                                 # Theo dõi đầu việc và bằng chứng tuần 1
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
│       │   └── config.php                                                            # Cấu hình module Laravel
│       ├── Database/
│       │   └── Migrations/
│       │       ├── 2026_12_23_000001_create_timesheet_drafts.php                     # Tạo bảng dòng giờ nháp
│       │       ├── 2026_12_23_000002_create_tsh_timer_runs.php                       # Tạo bảng lần chạy bộ đếm
│       │       ├── 2026_12_23_000003_create_tsh_submissions.php                      # Tạo bảng hồ sơ nộp giờ
│       │       ├── 2026_12_23_000004_create_tsh_submission_lines.php                 # Tạo bảng dòng giờ nộp
│       │       ├── 2026_12_23_000005_create_tsh_corrections.php                      # Tạo bảng phiếu điều chỉnh
│       │       ├── 2026_12_23_000006_create_tsh_billing_batches.php                  # Tạo bảng đợt bàn giao tính phí
│       │       └── 2026_12_23_000007_create_tsh_billing_lines.php                    # Tạo bảng dòng bàn giao tính phí
│       ├── docs/
│       │   ├── corrections.md                                                        # Thiết kế điều chỉnh giờ đã duyệt
│       │   ├── docker-smoke.md                                                       # Kết quả kiểm thử Docker
│       │   ├── erd.md                                                                # Sơ đồ và quan hệ các bảng dữ liệu
│       │   ├── integrations.md                                                       # Hợp đồng tích hợp với phân hệ khác
│       │   └── report-sample.md                                                      # Mẫu báo cáo giờ và tính phí
│       ├── Examples/
│       │   ├── ai_contract.json                                                      # Hợp đồng hai chức năng AI
│       │   ├── fixtures.json                                                         # Dữ liệu mẫu cho luồng thực hành
│       │   ├── README.md                                                             # Hướng dẫn chạy ví dụ ERP.Core
│       │   └── Workflow.php                                                          # Luồng xử lý mẫu từ ERP.Core
│       ├── Http/
│       │   └── Controllers/
│       │       ├── ApproveLineController.php                                         # Tiếp nhận thao tác duyệt dòng giờ
│       │       └── EntryController.php                                               # Xử lý yêu cầu bảng giờ cá nhân
│       ├── Providers/
│       │   └── ModuleServiceProvider.php                                             # Nạp thành phần của module
│       ├── Resources/
│       │   └── views/
│       │       ├── day.blade.php                                                     # Giao diện bảng giờ theo ngày
│       │       └── style.blade.php                                                   # Kiểu hiển thị cho bảng giờ
│       ├── Routes/
│       │   └── web.php                                                               # Khai báo route Laravel
│       ├── Services/
│       │   ├── DraftEntries.php                                                      # Kiểm tra và lưu dòng giờ nháp
│       │   └── TimePolicy.php                                                        # Quy tắc tính và kiểm tra thời gian
│       ├── Tests/
│       │   ├── docker/
│       │   │   ├── .gitattributes                                                    # Quy định định dạng dòng cho bộ thử Docker
│       │   │   ├── compose.yaml                                                      # Cấu hình dịch vụ kiểm thử Docker
│       │   │   ├── Dockerfile                                                        # Định nghĩa môi trường kiểm thử Docker
│       │   │   ├── http.sh                                                           # Kiểm tra truy cập HTTP trong môi trường thử
│       │   │   └── smoke.sh                                                          # Chạy kiểm tra nhanh bằng Docker
│       │   ├── fixtures/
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
