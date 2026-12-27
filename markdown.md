# Báo cáo tiến độ thành viên

- **Dự án** — Design-Web · Timesheets
- **Ngày cập nhật** — 2026-12-26
- **Người tổng hợp** — Ngô Kha Tuấn Tú

## Tuần 1

Chi tiết từng mã xem [phân công và bằng chứng tuần 1](docs/timesheets/tuan-1.md). Tiến độ tính theo đầu việc đã có sản phẩm bàn giao. Mỗi việc được tính 100% khi báo cáo tuần 1 ghi nhận có sản phẩm, 0% khi còn chờ rà soát hoặc xác nhận. Mức 0% ở đây không có nghĩa chưa làm gì.

| Thành viên | Nhiệm vụ | Hạn hoàn thành | Tiến độ | Trạng thái | Bằng chứng / ghi chú |
| --- | --- | --- | ---: | --- | --- |
| Ngô Kha Tuấn Tú | T001 | Tuần 1 · Ngày 1 | 100% | Hoàn thành | [Bằng chứng Docker](Modules/Timesheets/docs/docker-smoke.md) |
| Ngô Kha Tuấn Tú | T002 | Tuần 1 · Ngày 2 | 100% | Hoàn thành | [Quy tắc nghiệp vụ](Modules/Timesheets/CUSTOMIZATION.md), chính sách còn chờ chốt |
| Ngô Kha Tuấn Tú | T003 | Tuần 1 · Ngày 3 | 100% | Hoàn thành | [ERD](Modules/Timesheets/docs/erd.md) |
| Ngô Kha Tuấn Tú | T004 | Tuần 1 · Ngày 4 | 100% | Hoàn thành | [Migration](Modules/Timesheets/Database/Migrations), [kiểm thử quyền](Modules/Timesheets/Tests/approval-access.php) |
| Ngô Kha Tuấn Tú | T005 | Tuần 1 · Ngày 5 | 0% | Chờ rà soát | [Hồ sơ đề xuất T005](https://github.com/demo-py/Design-Web/blob/feat/timesheets-t005-t007-verification/docs/timesheets/T005-decisions.md), chờ ghi quyết định thực tế |
| Huỳnh Lục Hoài Bảo | T006 | Tuần 1 · Ngày 1 | 100% | Hoàn thành | [Giao diện](Modules/Timesheets/Resources/views/day.blade.php), timer còn ở mức thiết kế |
| Huỳnh Lục Hoài Bảo | T007 | Tuần 1 · Ngày 2 | 0% | Chờ rà soát | [Hợp đồng đề xuất](https://github.com/demo-py/Design-Web/blob/feat/timesheets-t005-t007-verification/Modules/Timesheets/docs/integrations.md), chờ nhóm thống nhất |
| Huỳnh Lục Hoài Bảo | T008 | Tuần 1 · Ngày 3 | 100% | Hoàn thành | [Xử lý dòng giờ](Modules/Timesheets/Services/DraftEntries.php) |
| Huỳnh Lục Hoài Bảo | T009 | Tuần 1 · Ngày 4 | 100% | Hoàn thành | [Chính sách thời gian](Modules/Timesheets/Services/TimePolicy.php), [migration timer](Modules/Timesheets/Database/Migrations/2026_12_23_000002_create_tsh_timer_runs.php) |
| Huỳnh Lục Hoài Bảo | T010 | Tuần 1 · Ngày 5 | 100% | Hoàn thành | [Dữ liệu thử](Modules/Timesheets/Tests/fixtures/week.php), TV1 còn cần xác nhận bàn giao |
| Phan Trần Vi Vi | T011 | Tuần 1 · Ngày 1 | 0% | Chờ rà soát | [Thiết kế điều chỉnh](Modules/Timesheets/docs/corrections.md), chờ xác nhận |
| Phan Trần Vi Vi | T012 | Tuần 1 · Ngày 2 | 0% | Chờ rà soát | [Hợp đồng tích hợp](Modules/Timesheets/docs/integrations.md), chờ xác nhận |
| Phan Trần Vi Vi | T013 | Tuần 1 · Ngày 3 | 100% | Hoàn thành | [Migration](Modules/Timesheets/Database/Migrations) |
| Phan Trần Vi Vi | T014 | Tuần 1 · Ngày 4 | 100% | Hoàn thành | [Migration](Modules/Timesheets/Database/Migrations) |
| Phan Trần Vi Vi | T015 | Tuần 1 · Ngày 5 | 0% | Chờ rà soát | [Báo cáo mẫu](Modules/Timesheets/docs/report-sample.md), chờ TV1 và TV5 rà soát |
| Nguyễn Tường Văn | T016 | Tuần 1 · Ngày 1 | 0% | Chờ rà soát | [Hướng dẫn AI-01](Modules/Timesheets/AI/AI-01/labeling_guide.md), chưa xác minh nguồn thật |
| Nguyễn Tường Văn | T017 | Tuần 1 · Ngày 2 | 0% | Chờ rà soát | [Manifest AI-01](Modules/Timesheets/AI/AI-01/dataset_manifest.json), chờ quyền và tài nguyên |
| Nguyễn Tường Văn | T018 | Tuần 1 · Ngày 3 | 0% | Chờ rà soát | [Hướng dẫn nhãn](Modules/Timesheets/AI/AI-01/labeling_guide.md), chờ dữ liệu có nhãn |
| Nguyễn Tường Văn | T019 | Tuần 1 · Ngày 4 | 0% | Chờ rà soát | [Công cụ kiểm kê](Modules/Timesheets/AI/README.md), chờ dữ liệu thật |
| Nguyễn Tường Văn | T020 | Tuần 1 · Ngày 5 | 0% | Chờ rà soát | [Đề cương](Modules/Timesheets/experiment_protocol.md), chờ rà soát chéo |
| Võ Hoàng Hải Yến | T021 | Tuần 1 · Ngày 1 | 0% | Chờ rà soát | [Manifest AI-02](Modules/Timesheets/AI/AI-02/dataset_manifest.json), chưa xác minh nguồn thật |
| Võ Hoàng Hải Yến | T022 | Tuần 1 · Ngày 2 | 0% | Chờ rà soát | [Đề cương](Modules/Timesheets/experiment_protocol.md), chờ xác nhận |
| Võ Hoàng Hải Yến | T023 | Tuần 1 · Ngày 3 | 100% | Hoàn thành | [Hướng dẫn nhãn](Modules/Timesheets/AI/AI-02/labeling_guide.md) |
| Võ Hoàng Hải Yến | T024 | Tuần 1 · Ngày 4 | 0% | Chờ rà soát | [Công cụ kiểm kê](Modules/Timesheets/AI/README.md), chờ dữ liệu thật |
| Võ Hoàng Hải Yến | T025 | Tuần 1 · Ngày 5 | 0% | Chờ rà soát | [Đề cương](Modules/Timesheets/experiment_protocol.md), chờ rà soát chéo |

## Tổng hợp tuần 1

| Thành viên | Tiến độ trung bình | Việc còn lại |
| --- | ---: | --- |
| Ngô Kha Tuấn Tú | 80% · 4/5 | T005 |
| Huỳnh Lục Hoài Bảo | 80% · 4/5 | T007 |
| Phan Trần Vi Vi | 40% · 2/5 | T011, T012, T015 |
| Nguyễn Tường Văn | 0% · 0/5 | T016–T020 |
| Võ Hoàng Hải Yến | 20% · 1/5 | T021, T022, T024, T025 |

**Cả nhóm** — 11/25 đầu việc có sản phẩm bàn giao (44%).

Tính trung bình cộng phần trăm các nhiệm vụ của mỗi thành viên khi các nhiệm vụ có trọng số bằng nhau. Nếu nhóm dùng trọng số khác nhau, thống nhất trọng số trước khi tổng hợp.

## Cách cập nhật

- Dùng giá trị từ 0% đến 100% cho mỗi nhiệm vụ. Ghi 100% khi đã hoàn thành và kiểm tra theo tiêu chí của nhiệm vụ.
- Chọn trạng thái Chưa bắt đầu, Đang làm, Chờ rà soát hoặc Hoàn thành.
- Gắn liên kết commit, pull request hoặc kết quả kiểm thử để người khác đối chiếu.
- Ghi trở ngại và việc tiếp theo trong cột ghi chú. Cập nhật ngày báo cáo sau mỗi lần tổng hợp.
- Khi có tuần mới, thêm mục theo tuần và cập nhật bảng tổng hợp tương ứng.
