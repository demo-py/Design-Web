# Báo cáo tiến độ thành viên

- **Dự án** — Design-Web · Timesheets
- **Ngày cập nhật** — 2026-12-27
- **Người tổng hợp** — Ngô Kha Tuấn Tú

## Tuần 1

T001–T025 là mã phân công nội bộ của nhóm. Cột mã yêu cầu đối chiếu dùng mã chính thức trong đặc tả của thầy. Một đầu việc nhóm có thể liên quan nhiều mã yêu cầu.

Chi tiết từng mã xem [phân công và bằng chứng tuần 1](docs/timesheets/tuan-1.md). Tiến độ tính theo đầu việc đã có sản phẩm bàn giao. Mỗi việc được tính 100% khi báo cáo tuần 1 ghi nhận có sản phẩm, 0% khi còn chờ rà soát hoặc xác nhận. Mức 0% ở đây không có nghĩa chưa làm gì.

### Kế hoạch hỗ trợ hoàn thành tuần 1

Giữ TV4 phụ trách AI-01 và TV5 phụ trách AI-02. TV1 điều phối T005 và G0/G1, TV2 hỗ trợ TV4 về dữ liệu AI-01, TV3 hỗ trợ TV5 về dữ liệu AI-02. Xem [kế hoạch theo từng mã và sản phẩm cần nộp](docs/timesheets/ke-hoach-ho-tro-tuan-1.md).

Mục tiêu của cả nhóm là 25/25. Bảng bên dưới ghi tiến độ đã có bằng chứng. Chỉ nâng tiến độ khi sản phẩm tương ứng được kiểm tra và xác nhận.

### Bảng tiến độ tuần 1

Xem [kết quả rà soát nội bộ mới](docs/timesheets/tv1-review-week1.md) để phân biệt phần kỹ thuật đã kiểm tra và bằng chứng còn thiếu.

| Thành viên | Nhiệm vụ nhóm | Mã yêu cầu đối chiếu | Hạn hoàn thành | Tiến độ | Trạng thái | Bằng chứng / ghi chú |
| --- | --- | --- | --- | ---: | --- | --- |
| Ngô Kha Tuấn Tú | T001 | TSH-RQ-CORE-01 / TSH-RQ-CORE-02 / TSH-RQ-CORE-03 / TSH-RQ-CORE-04 / TSH-RQ-CORE-05 | Tuần 1 · Ngày 1 | 100% | Hoàn thành | [Bằng chứng Docker](Modules/Timesheets/docs/docker-smoke.md) |
| Ngô Kha Tuấn Tú | T002 | TSH-RQ-CORE-01 / TSH-RQ-CORE-02 / TSH-RQ-CORE-03 / TSH-RQ-CORE-04 / TSH-RQ-CORE-05 | Tuần 1 · Ngày 2 | 100% | Hoàn thành | [Quy tắc nghiệp vụ](Modules/Timesheets/CUSTOMIZATION.md), 8 lựa chọn nội bộ đã được ghi tại T005; xác nhận nguồn còn chờ |
| Ngô Kha Tuấn Tú | T003 | TSH-RQ-CORE-01 / TSH-RQ-CORE-02 / TSH-RQ-CORE-03 / TSH-RQ-CORE-04 / TSH-RQ-CORE-05 | Tuần 1 · Ngày 3 | 100% | Hoàn thành | [ERD](Modules/Timesheets/docs/erd.md) |
| Ngô Kha Tuấn Tú | T004 | TSH-RQ-CORE-01 / TSH-RQ-CORE-02 / TSH-RQ-CORE-03 / TSH-RQ-CORE-04 / TSH-RQ-CORE-05 | Tuần 1 · Ngày 4 | 100% | Hoàn thành | [Migration](Modules/Timesheets/Database/Migrations), [kiểm thử quyền](Modules/Timesheets/Tests/approval-access.php) |
| Ngô Kha Tuấn Tú | T005 | TSH-RQ-CORE-01 / TSH-RQ-CORE-02 / TSH-RQ-CORE-03 / TSH-RQ-CORE-04 / TSH-RQ-CORE-05 / TSH-AI-01-RQ-04 / TSH-AI-01-RQ-08 / TSH-AI-02-RQ-04 / TSH-AI-02-RQ-08 | Tuần 1 · Ngày 5 | 0% | Chờ rà soát | [Hồ sơ T005](docs/timesheets/T005-decisions.md), đã đồng ý 8 lựa chọn nội bộ; còn chờ xác nhận nguồn và G0 |
| Huỳnh Lục Hoài Bảo | T006 | TSH-MF-01 / TSH-RQ-CORE-01 | Tuần 1 · Ngày 1 | 100% | Hoàn thành | [Giao diện](Modules/Timesheets/Resources/views/day.blade.php), timer còn ở mức thiết kế |
| Huỳnh Lục Hoài Bảo | T007 | TSH-MF-01 / TSH-MF-03 / TSH-MF-05 / TSH-RQ-CORE-01 / TSH-RQ-CORE-03 / TSH-RQ-CORE-05 | Tuần 1 · Ngày 2 | 100% | Hoàn thành rà soát tuần 1 | [Rà soát và mô phỏng kỹ thuật](docs/timesheets/t007-technical-review.md) đạt 26/26 trên ba hệ DB; TV2 đã xác nhận theo thông tin nhóm. Xác nhận của Employees, Project và Planning và kết nối thật còn theo dõi riêng |
| Huỳnh Lục Hoài Bảo | T008 | TSH-MF-01 / TSH-RQ-CORE-01 | Tuần 1 · Ngày 3 | 100% | Hoàn thành | [Xử lý dòng giờ](Modules/Timesheets/Services/DraftEntries.php) |
| Huỳnh Lục Hoài Bảo | T009 | TSH-MF-02 / TSH-RQ-CORE-02 | Tuần 1 · Ngày 4 | 100% | Hoàn thành | [Chính sách thời gian](Modules/Timesheets/Services/TimePolicy.php), [migration timer](Modules/Timesheets/Database/Migrations/2026_12_23_000002_create_tsh_timer_runs.php) |
| Huỳnh Lục Hoài Bảo | T010 | TSH-AC-01 / TSH-AC-02 | Tuần 1 · Ngày 5 | 100% | Hoàn thành | [Dữ liệu thử](Modules/Timesheets/Tests/fixtures/week.php), TV1 còn cần xác nhận bàn giao |
| Phan Trần Vi Vi | T011 | TSH-MF-04 / TSH-RQ-CORE-04 | Tuần 1 · Ngày 1 | 100% | Hoàn thành | [Quy tắc điều chỉnh](Modules/Timesheets/docs/corrections.md), người dùng đồng ý 8 mục và sửa mục 2; chứng từ bù thật chờ Invoicing |
| Phan Trần Vi Vi | T012 | TSH-MF-05 / TSH-RQ-CORE-05 | Tuần 1 · Ngày 2 | 100% | Hoàn thành | [Hợp đồng Invoicing](Modules/Timesheets/docs/invoicing-contract.md), người dùng xác nhận hợp đồng; API thật chờ tích hợp |
| Phan Trần Vi Vi | T013 | TSH-RQ-CORE-04 | Tuần 1 · Ngày 3 | 100% | Hoàn thành | [Migration](Modules/Timesheets/Database/Migrations) |
| Phan Trần Vi Vi | T014 | TSH-RQ-CORE-05 | Tuần 1 · Ngày 4 | 100% | Hoàn thành | [Migration](Modules/Timesheets/Database/Migrations) |
| Phan Trần Vi Vi | T015 | TSH-MF-03 / TSH-MF-05 / TSH-AC-03 / TSH-AC-05 | Tuần 1 · Ngày 5 | 100% | Hoàn thành | [Báo cáo mẫu](Modules/Timesheets/docs/report-sample.md), người dùng đồng ý 6 quy tắc; API trả số liệu theo quyền |
| Nguyễn Tường Văn | T016 | TSH-AI-01-RQ-01 / TSH-AI-01-RQ-03 | Tuần 1 · Ngày 1 | 0% | Chờ rà soát | [Hướng dẫn AI-01](Modules/Timesheets/AI/AI-01/labeling_guide.md), chưa xác minh nguồn thật |
| Nguyễn Tường Văn | T017 | TSH-AI-01-RQ-01 / TSH-AI-01-RQ-03 | Tuần 1 · Ngày 2 | 0% | Chờ rà soát | [Manifest AI-01](Modules/Timesheets/AI/AI-01/dataset_manifest.json), chờ quyền và tài nguyên |
| Nguyễn Tường Văn | T018 | TSH-AI-01-RQ-01 / TSH-AI-01-RQ-05 | Tuần 1 · Ngày 3 | 0% | Chờ rà soát | [Hướng dẫn nhãn](Modules/Timesheets/AI/AI-01/labeling_guide.md), chờ dữ liệu có nhãn |
| Nguyễn Tường Văn | T019 | TSH-AI-01-RQ-03 | Tuần 1 · Ngày 4 | 0% | Chờ rà soát | [Công cụ kiểm kê](Modules/Timesheets/AI/README.md), chờ dữ liệu thật |
| Nguyễn Tường Văn | T020 | TSH-AI-01-RQ-02 / TSH-AI-01-RQ-06 / TSH-AI-01-RQ-07 / TSH-AI-01-RQ-09 / TSH-AI-01-RQ-10 | Tuần 1 · Ngày 5 | 0% | Chờ rà soát | [Đề cương](Modules/Timesheets/experiment_protocol.md), chờ rà soát chéo |
| Võ Hoàng Hải Yến | T021 | TSH-AI-02-RQ-01 / TSH-AI-02-RQ-03 | Tuần 1 · Ngày 1 | 0% | Chờ rà soát | [Manifest AI-02](Modules/Timesheets/AI/AI-02/dataset_manifest.json), chưa xác minh nguồn thật |
| Võ Hoàng Hải Yến | T022 | TSH-AI-02-RQ-02 / TSH-AI-02-RQ-06 / TSH-AI-02-RQ-07 | Tuần 1 · Ngày 2 | 0% | Chờ rà soát | [Đề cương](Modules/Timesheets/experiment_protocol.md), chờ xác nhận |
| Võ Hoàng Hải Yến | T023 | TSH-AI-02-RQ-01 / TSH-AI-02-RQ-05 | Tuần 1 · Ngày 3 | 100% | Hoàn thành | [Hướng dẫn nhãn](Modules/Timesheets/AI/AI-02/labeling_guide.md) |
| Võ Hoàng Hải Yến | T024 | TSH-AI-02-RQ-03 | Tuần 1 · Ngày 4 | 0% | Chờ rà soát | [Công cụ kiểm kê](Modules/Timesheets/AI/README.md), chờ dữ liệu thật |
| Võ Hoàng Hải Yến | T025 | TSH-AI-02-RQ-06 / TSH-AI-02-RQ-07 / TSH-AI-02-RQ-09 / TSH-AI-02-RQ-10 | Tuần 1 · Ngày 5 | 100% | Hoàn thành | [Rà soát chéo](Modules/Timesheets/docs/tv3-ai02-cross-review.md), người dùng xác nhận Vi Vi đã rà soát |

## Tổng hợp tuần 1

| Thành viên | Tiến độ trung bình | Việc còn lại |
| --- | ---: | --- |
| Ngô Kha Tuấn Tú | 80% · 4/5 | T005 · TSH-RQ-CORE-01 / TSH-RQ-CORE-02 / TSH-RQ-CORE-03 / TSH-RQ-CORE-04 / TSH-RQ-CORE-05 / TSH-AI-01-RQ-04 / TSH-AI-01-RQ-08 / TSH-AI-02-RQ-04 / TSH-AI-02-RQ-08 |
| Huỳnh Lục Hoài Bảo | 100% · 5/5 | Đã hoàn thành rà soát tuần 1; tích hợp thật T007 còn theo dõi riêng |
| Phan Trần Vi Vi | 100% · 5/5 | Đã hoàn thành nhiệm vụ tuần 1 |
| Nguyễn Tường Văn | 0% · 0/5 | T016–T020 |
| Võ Hoàng Hải Yến | 40% · 2/5 | T021, T022, T024 |

**Cả nhóm** — 16/25 đầu việc có sản phẩm bàn giao (64%).

Tính trung bình cộng phần trăm các nhiệm vụ của mỗi thành viên khi các nhiệm vụ có trọng số bằng nhau. Nếu nhóm dùng trọng số khác nhau, thống nhất trọng số trước khi tổng hợp.

## Cách cập nhật

- Dùng giá trị từ 0% đến 100% cho mỗi nhiệm vụ. Ghi 100% khi đã hoàn thành và kiểm tra theo tiêu chí của nhiệm vụ.
- Chọn trạng thái Chưa bắt đầu, Đang làm, Chờ rà soát hoặc Hoàn thành.
- Gắn liên kết commit, pull request hoặc kết quả kiểm thử để người khác đối chiếu.
- Ghi trở ngại và việc tiếp theo trong cột ghi chú. Cập nhật ngày báo cáo sau mỗi lần tổng hợp.
- Khi có tuần mới, thêm mục theo tuần và cập nhật bảng tổng hợp tương ứng.

## Cập nhật bàn giao TV3

[Hồ sơ TV3](Modules/Timesheets/docs/tv3-week1-handover.md) ghi các thay đổi T011–T015. API gửi đợt T012 đã có kiểm thử với Invoicing giả lập. Kết nối thật còn chờ cấu hình và đối chiếu hợp đồng. T025 ghi nhận người dùng xác nhận Vi Vi đã rà soát chéo. G0/G1 và dữ liệu AI-02 được theo dõi riêng.
