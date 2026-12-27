# Báo cáo tiến độ thành viên

- **Dự án** — Design-Web · Timesheets
- **Người tổng hợp** — Ngô Kha Tuấn Tú

## Tuần 1 · Đề xuất phân công bàn giao

Theo [báo cáo trên main trước điều chỉnh](https://github.com/demo-py/Design-Web/blob/9e3ac68/markdown.md), nhóm ghi nhận 16 đầu việc hoàn thành. Bảng này phân bổ lại trách nhiệm rà soát và bàn giao 16 sản phẩm cho 5 thành viên. Người nhận mới cần xác nhận việc bàn giao.

| Người nhận đề xuất | Mã | Phạm vi tuần 1 | Mã yêu cầu đối chiếu ban đầu | Bằng chứng |
| --- | --- | --- | --- | --- |
| TV1 · Ngô Kha Tuấn Tú | T001 | Môi trường Docker và bằng chứng kiểm thử | TSH-RQ-CORE-01 / TSH-RQ-CORE-02 / TSH-RQ-CORE-03 / TSH-RQ-CORE-04 / TSH-RQ-CORE-05 | [Bằng chứng Docker](Modules/Timesheets/docs/docker-smoke.md) |
| TV1 · Ngô Kha Tuấn Tú | T002 | Quy tắc nghiệp vụ Timesheets | TSH-RQ-CORE-01 / TSH-RQ-CORE-02 / TSH-RQ-CORE-03 / TSH-RQ-CORE-04 / TSH-RQ-CORE-05 | [Quy tắc nghiệp vụ](Modules/Timesheets/CUSTOMIZATION.md), 8 lựa chọn nội bộ đã được ghi tại T005; xác nhận nguồn còn chờ |
| TV1 · Ngô Kha Tuấn Tú | T003 | ERD và quan hệ dữ liệu | TSH-RQ-CORE-01 / TSH-RQ-CORE-02 / TSH-RQ-CORE-03 / TSH-RQ-CORE-04 / TSH-RQ-CORE-05 | [ERD](Modules/Timesheets/docs/erd.md) |
| TV1 · Ngô Kha Tuấn Tú | T004 | Migration và kiểm tra phân quyền | TSH-RQ-CORE-01 / TSH-RQ-CORE-02 / TSH-RQ-CORE-03 / TSH-RQ-CORE-04 / TSH-RQ-CORE-05 | [Migration](Modules/Timesheets/Database/Migrations), [kiểm thử quyền](Modules/Timesheets/Tests/approval-access.php) |
| TV2 · Huỳnh Lục Hoài Bảo | T006 | Giao diện ghi giờ thủ công | TSH-MF-01 / TSH-RQ-CORE-01 | [Bàn giao giao diện](Modules/Timesheets/docs/t006-ui-flow.md), timer còn ở mức thiết kế |
| TV2 · Huỳnh Lục Hoài Bảo | T007 | Rà soát hợp đồng nguồn và cầu nối Timesheets | TSH-MF-01 / TSH-MF-03 / TSH-MF-05 / TSH-RQ-CORE-01 / TSH-RQ-CORE-03 / TSH-RQ-CORE-05 | [Hợp đồng nguồn](Modules/Timesheets/docs/t007-source-contract.md), [rà soát kỹ thuật](docs/timesheets/t007-technical-review.md), [cầu nối](Modules/Timesheets/Tests/SourceBridgeTest.php) đạt 22/22 trên SQLite với dữ liệu thử. Bộ mô phỏng đạt 26/26 trên ba hệ DB. Xác nhận chủ nguồn và kết nối thật còn theo dõi riêng |
| TV2 · Huỳnh Lục Hoài Bảo | T008 | Lưu giờ, kiểm tra trùng và kỳ khóa | TSH-MF-01 / TSH-RQ-CORE-01 | [Xử lý dòng giờ](Modules/Timesheets/Services/DraftEntries.php) |
| TV3 · Phan Trần Vi Vi | T011 | Quy tắc điều chỉnh giờ đã thống nhất | TSH-MF-04 / TSH-RQ-CORE-04 | [Quy tắc điều chỉnh](Modules/Timesheets/docs/corrections.md), người dùng đồng ý 8 mục và sửa mục 2; chứng từ bù thật chờ Invoicing |
| TV3 · Phan Trần Vi Vi | T012 | Hợp đồng Invoicing và kiểm thử giả lập | TSH-MF-05 / TSH-RQ-CORE-05 | [Hợp đồng Invoicing](Modules/Timesheets/docs/invoicing-contract.md), người dùng xác nhận hợp đồng; API thật chờ tích hợp |
| TV3 · Phan Trần Vi Vi | T013 | Cấu trúc lưu phiếu điều chỉnh | TSH-RQ-CORE-04 | [Migration](Modules/Timesheets/Database/Migrations) |
| TV4 · Nguyễn Tường Văn | T009 | Quy tắc thời gian và ràng buộc timer | TSH-MF-02 / TSH-RQ-CORE-02 | [Chính sách thời gian](Modules/Timesheets/Services/TimePolicy.php), [migration timer](Modules/Timesheets/Database/Migrations/2026_12_23_000002_create_tsh_timer_runs.php) |
| TV4 · Nguyễn Tường Văn | T010 | Dữ liệu mẫu và ma trận kiểm thử | TSH-AC-01 / TSH-AC-02 | [Bàn giao kiểm thử](Modules/Timesheets/docs/t010-test-handover.md), [dữ liệu thử](Modules/Timesheets/Tests/fixtures/week.php), TV1 còn cần xác nhận bàn giao |
| TV4 · Nguyễn Tường Văn | T023 | Hướng dẫn gán nhãn AI-02 | TSH-AI-02-RQ-01 / TSH-AI-02-RQ-05 | [Hướng dẫn nhãn](Modules/Timesheets/AI/AI-02/labeling_guide.md) |
| TV5 · Võ Hoàng Hải Yến | T014 | Cấu trúc đợt tính phí và chống trùng | TSH-RQ-CORE-05 | [Migration](Modules/Timesheets/Database/Migrations) |
| TV5 · Võ Hoàng Hải Yến | T015 | Báo cáo tổng hợp giờ | TSH-MF-03 / TSH-MF-05 / TSH-AC-03 / TSH-AC-05 | [Báo cáo mẫu](Modules/Timesheets/docs/report-sample.md), người dùng đồng ý 6 quy tắc; API trả số liệu theo quyền |
| TV5 · Võ Hoàng Hải Yến | T025 | Rà soát chéo tài liệu AI-02 của TV3 | TSH-AI-02-RQ-06 / TSH-AI-02-RQ-07 / TSH-AI-02-RQ-09 / TSH-AI-02-RQ-10 | [Rà soát chéo](Modules/Timesheets/docs/tv3-ai02-cross-review.md), người dùng xác nhận Vi Vi đã rà soát |

### Tổng hợp tuần 1

| Thành viên | Số đầu việc đề xuất | Sau xác nhận bàn giao |
| --- | ---: | ---: |
| TV1 · Ngô Kha Tuấn Tú | 4 | 4/4 · 100% dự kiến |
| TV2 · Huỳnh Lục Hoài Bảo | 3 | 3/3 · 100% dự kiến |
| TV3 · Phan Trần Vi Vi | 3 | 3/3 · 100% dự kiến |
| TV4 · Nguyễn Tường Văn | 3 | 3/3 · 100% dự kiến |
| TV5 · Võ Hoàng Hải Yến | 3 | 3/3 · 100% dự kiến |
| **Cả nhóm** | **16 sản phẩm đã ghi nhận** | **16/16 · 100% dự kiến** |

Đây là phân công rà soát và bàn giao đề xuất. Các sản phẩm đã có bằng chứng theo phạm vi ghi nhận trên main. Việc nhận bàn giao của thành viên cần được xác nhận trước khi tính 100% cá nhân theo phân công mới. T007 chỉ chốt rà soát nội bộ; timer, Invoicing và tích hợp thật còn theo dõi riêng.

## Tuần 2 · 9 đầu việc chuyển tiếp

Giữ người phụ trách ban đầu và mã yêu cầu để tiếp tục theo dõi. G0/G1 chỉ được chốt khi đủ bằng chứng theo [chuẩn AI của giảng viên](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/AI_REQUIREMENTS_STANDARD.md).

| Phụ trách | Mã | Việc còn làm | Mã yêu cầu đối chiếu | Bằng chứng hiện có |
| --- | --- | --- | --- | --- |
| Ngô Kha Tuấn Tú | T005 | Chốt các xác nhận nghiệp vụ và G0 còn mở | TSH-RQ-CORE-01 / TSH-RQ-CORE-02 / TSH-RQ-CORE-03 / TSH-RQ-CORE-04 / TSH-RQ-CORE-05 / TSH-AI-01-RQ-04 / TSH-AI-01-RQ-08 / TSH-AI-02-RQ-04 / TSH-AI-02-RQ-08 | [Hồ sơ T005](docs/timesheets/T005-decisions.md), đã đồng ý 8 lựa chọn nội bộ; còn chờ xác nhận nguồn và G0 |
| Nguyễn Tường Văn | T016 | Xác minh nguồn và quyền AI-01 | TSH-AI-01-RQ-01 / TSH-AI-01-RQ-03 | [Hướng dẫn AI-01](Modules/Timesheets/AI/AI-01/labeling_guide.md), chưa xác minh nguồn thật |
| Nguyễn Tường Văn | T017 | Hoàn thiện manifest, tài nguyên và quyết định G0 AI-01 | TSH-AI-01-RQ-01 / TSH-AI-01-RQ-03 | [Manifest AI-01](Modules/Timesheets/AI/AI-01/dataset_manifest.json), chờ quyền và tài nguyên |
| Nguyễn Tường Văn | T018 | Gán nhãn và rà soát dữ liệu AI-01 | TSH-AI-01-RQ-01 / TSH-AI-01-RQ-05 | [Hướng dẫn nhãn](Modules/Timesheets/AI/AI-01/labeling_guide.md), chờ dữ liệu có nhãn |
| Nguyễn Tường Văn | T019 | Kiểm kê, chia tập và kiểm tra rò rỉ AI-01 | TSH-AI-01-RQ-03 | [Công cụ kiểm kê](Modules/Timesheets/AI/README.md), chờ dữ liệu thật |
| Nguyễn Tường Văn | T020 | Chốt đề cương và rà soát chéo AI-01 | TSH-AI-01-RQ-02 / TSH-AI-01-RQ-06 / TSH-AI-01-RQ-07 / TSH-AI-01-RQ-09 / TSH-AI-01-RQ-10 | [Đề cương](Modules/Timesheets/experiment_protocol.md), chờ rà soát chéo |
| Võ Hoàng Hải Yến | T021 | Xác minh nguồn và quyền AI-02 | TSH-AI-02-RQ-01 / TSH-AI-02-RQ-03 | [Manifest AI-02](Modules/Timesheets/AI/AI-02/dataset_manifest.json), chưa xác minh nguồn thật |
| Võ Hoàng Hải Yến | T022 | Chốt đề cương thực nghiệm AI-02 | TSH-AI-02-RQ-02 / TSH-AI-02-RQ-06 / TSH-AI-02-RQ-07 | [Đề cương](Modules/Timesheets/experiment_protocol.md), chờ xác nhận |
| Võ Hoàng Hải Yến | T024 | Gán nhãn, kiểm kê, chấm đôi và kiểm tra rò rỉ AI-02 | TSH-AI-02-RQ-03 | [Công cụ kiểm kê](Modules/Timesheets/AI/README.md), chờ dữ liệu thật |

**Trạng thái** — 9 đầu việc chuyển tiếp còn mở. Hoàn thành tuần 1 theo phạm vi bàn giao không có nghĩa đã nghiệm thu toàn bộ đồ án.

Xem [kế hoạch hỗ trợ](docs/timesheets/ke-hoach-ho-tro-tuan-1.md) và [báo cáo đối chiếu](docs/timesheets/tv1-review-week1.md).
