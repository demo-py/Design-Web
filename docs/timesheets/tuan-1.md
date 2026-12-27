# Timesheets – Đối chiếu yêu cầu tuần 1

Các số liệu migration, bảng và kiểm thử trong mốc 23/12 bên dưới là lịch sử. Bản hiện tại có 11 migration và 11 bảng Timesheets. Xem [kết quả rà soát mới](../../Modules/Timesheets/docs/docker-smoke.md) và [bảng bàn giao](../../markdown.md).

Phần bên dưới lưu mốc tiến độ ban đầu. Xem [báo cáo rà soát mới](tv1-review-week1.md) và [bảng thành viên](../../markdown.md) để đối chiếu mã chính thức của thầy, kết quả TV3 và các xác nhận còn thiếu.

Nhóm đã chốt T007 hoàn thành phạm vi rà soát kỹ thuật tuần 1 theo xác nhận của TV2. Việc xác nhận với Employees, Project, Planning và tích hợp thật được theo dõi riêng trong [hồ sơ T007](t007-technical-review.md).

Cập nhật 27/12/2026 theo thông tin nhóm. T025 đã được người dùng xác nhận Vi Vi rà soát chéo, xem [biên bản](../../Modules/Timesheets/docs/tv3-ai02-cross-review.md). T012 hoàn thành hợp đồng tuần 1 theo xác nhận của người dùng, có API gửi đợt và kiểm thử giả lập. Kết nối Invoicing thật còn chờ tích hợp. Bảng mốc ban đầu bên dưới được giữ để theo dõi lịch sử.

Người dùng đã đồng ý T011 và sửa mục 2 để thời lượng hiệu lực sau điều chỉnh phải lớn hơn 0. Xem [quy tắc điều chỉnh](../../Modules/Timesheets/docs/corrections.md) và [bảng tiến độ](../../markdown.md) để theo dõi mốc mới.

T015 hoàn thành phần báo cáo tuần 1 theo việc người dùng đồng ý 6 quy tắc. Xem [báo cáo mẫu](../../Modules/Timesheets/docs/report-sample.md).

## Tiến độ G0–G1 trên feat/timesheets-week1

**11/25 đầu việc có đủ sản phẩm để bàn giao (44%).** Mỗi mã tính một lần, không cộng điểm cho phần làm dở. T001 đã qua kiểm thử Docker trên hai hệ quản trị, nâng tiến độ từ 10/25 lên 11/25. T010 được tính khi bộ mẫu và hướng dẫn đã có trên nhánh dùng chung, chưa có biên bản TV1 chạy lại. T009 xét thiết kế lưu và ràng buộc, chưa xét màn hình timer. Cả 14 mã T002–T015 đã có phần kỹ thuật hoặc thiết kế. Năm mã trong đó còn chờ người liên quan xác nhận.

| Ngày | TV1 | TV2 | TV3 | TV4 | TV5 |
|---|---|---|---|---|---|
| 1 | T001 Đạt | T006 Đạt | T011 Chờ duyệt | T016 Chờ nguồn | T021 Chờ nguồn |
| 2 | T002 Đạt | T007 Chờ xác nhận | T012 Chờ xác nhận | T017 Chờ quyền | T022 Chờ quyền |
| 3 | T003 Đạt | T008 Đạt | T013 Đạt | T018 Chờ nhãn | T023 Đạt |
| 4 | T004 Đạt | T009 Đạt | T014 Đạt | T019 Chờ test thật | T024 Chờ test thật |
| 5 | T005 Chờ họp | T010 Đạt | T015 Chờ xác nhận | T020 Chờ TV5 | T025 Chờ TV4 |
| **Tổng** | **4/5** | **4/5** | **2/5** | **0/5** | **1/5** |

### A. Bằng chứng của 11 đầu việc đã có sản phẩm

| Thành viên | Mã | Tệp và kết quả |
|---|---|---|
| TV1 | T001 | [Log Docker và kết quả](../../Modules/Timesheets/docs/docker-smoke.md) gồm đăng nhập, ghi giờ mẫu, 62/62 kiểm tra trên mỗi hệ MySQL và PostgreSQL. |
| TV1 | T002, T003 | [12 quy tắc và cấu hình tuần](../../Modules/Timesheets/CUSTOMIZATION.md), [ERD, khóa và vòng đời](../../Modules/Timesheets/docs/erd.md) |
| TV1 | T004 | [Migration](../../Modules/Timesheets/Database/Migrations), [kiểm tra trực tiếp quyền duyệt](../../Modules/Timesheets/Tests/approval-access.php) gồm tự duyệt, sai công ty, sai dự án, kỳ khóa và phiên bản cũ |
| TV2 | T006, T008 | [Bảng giờ theo ngày](../../Modules/Timesheets/Resources/views/day.blade.php), [lưu nháp](../../Modules/Timesheets/Services/DraftEntries.php), ca đêm và tổng ngày |
| TV2 | T009, T010 | [Chính sách thời gian](../../Modules/Timesheets/Services/TimePolicy.php), migration timer_runs, [fixture dùng chung](../../Modules/Timesheets/Tests/fixtures/week.php), [ma trận bàn giao](../../Modules/Timesheets/Tests/test-matrix.md) |
| TV3 | T013, T014 | [Migrations 000005–000007](../../Modules/Timesheets/Database/Migrations) lưu điều chỉnh, đợt tính phí và phân bổ. Kiểm thử chặn trùng mã và điểm bắt đầu |
| TV5 | T023 | [Quy tắc gán nhãn AI-02](../../Modules/Timesheets/AI/AI-02/labeling_guide.md) có quyết định, nguồn, kiểm duyệt và ẩn danh |

### B. Điều kiện còn thiếu của 14 đầu việc

| Thành viên | Mã | Việc cần xác nhận hoặc bổ sung |
|---|---|---|
| TV1 | T005 | Dùng ma trận bảy luồng bên dưới để họp, ghi quyết định, người chịu trách nhiệm và thời hạn. Hiện cả hai AI chưa đủ bằng chứng G0/G1 |
| TV2 | T007 | Xác nhận mã, phiên bản, thu hồi quyền và ca bất thường với Employees, Project, Planning theo [hợp đồng dự thảo](../../Modules/Timesheets/docs/integrations.md) |
| TV3 | T011, T012, T015 | Chốt [quy trình sửa sau duyệt và sau hóa đơn](../../Modules/Timesheets/docs/corrections.md), xác nhận Invoicing, lấy ý kiến TV1 và TV5 về [báo cáo mẫu](../../Modules/Timesheets/docs/report-sample.md) |
| TV4 | T016–T020 | Kiểm kê nguồn thật, quyền và máy chạy. Áp dụng [nhãn AI-01](../../Modules/Timesheets/AI/AI-01/labeling_guide.md), xác minh ≥500 ngữ cảnh, ≥2.000 ứng viên, ≥5.000 cặp, ≥30% âm khó trong mẫu âm và ≥100 ngữ cảnh test. TV5 rà soát và ký |
| TV5 | T021, T022, T024, T025 | Kiểm kê ≥500 cặp đã duyệt, chốt quyền, tài nguyên, người chấm, ≥100 đầu vào test và ≥20% thiếu hoặc mâu thuẫn nguồn trong test. TV4 rà soát và ký |

[Công cụ hai tác vụ](../../Modules/Timesheets/AI/README.md) đã có. Chưa có dữ liệu thật được cấp quyền, kết quả chia tập thật, bằng chứng chấm đôi hay phê duyệt G0–G1. Chỉ có thay đổi schema trong manifest AI-02.

### Kiểm chứng kỹ thuật

- Laravel với SQLite trong bộ nhớ chạy 7 migration Timesheets và hoàn tác 10 bảng. verify.php đạt 43/43, approval-access.php đạt 19/19. Có 11 route gồm 3 route nghiệp vụ.
- [Trình sinh SQL](../../Modules/Timesheets/Tests/schema-sql.php) kiểm tra cả MySQL 8, PostgreSQL và SQL Server. SQL Server LocalDB 17 đã thực thi DDL up và down trong schema tạm với users.id mô phỏng, sau đó rollback toàn bộ giao dịch. MySQL 8.4.13 và PostgreSQL 16.16 đã chạy trực tiếp qua Docker Compose. Mỗi hệ tạo và gỡ 10 bảng, chạy hai bộ kiểm thử và xác nhận đăng nhập, ghi giờ bằng HTTP.
- [8 kiểm thử Python](../../Modules/Timesheets/Tests/test_prepare.py) chạy trong bộ nhớ. Không ghi dữ liệu minh họa vào manifest.
- Các kết quả này chưa nghiệm thu giao diện timer, toàn bộ quy trình nộp, sửa, chuyển hóa đơn hay tích hợp API thật.

## Mốc ban đầu

**Mốc đối chiếu ngày 23/12/2026.** Đặc tả [Timesheets của ERP.Core tại 1cc701c](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Timesheets/REQUIREMENTS.md) dùng Laravel và có tiêu chí nghiệm thu riêng.


## Phần nhóm có thể dùng lại

| Đã có ở bản web tĩnh | Còn thiếu khi chuyển sang ERP |
| --- | --- |
| Kiểm tra hai khoảng trùng, cho phép giờ liền kề và cộng phút trong ngày | Kiểm tra lại trên máy chủ với dữ liệu thật của người đăng nhập, kể cả khi có hai yêu cầu đồng thời |
| Danh mục bài và nhật ký lưu trong trình duyệt | Nhân viên, phân công và kỳ có phiên bản. Project quản lý công việc, Employees quản lý nhân viên, Planning quản lý lịch dự kiến |
| Thông báo khi dữ liệu trong thẻ khác thay đổi | Kiểm tra phiên bản hồ sơ, giao dịch, khóa chống trùng và nhật ký truy vết |

## Ma trận kiểm thử dự kiến

Mỗi dòng dùng tiền tố TSH cho cả ba mã. Đây là kịch bản cần thực hiện trên ERP. Cột cuối là kết quả mong đợi.

| Yêu cầu / Luồng / Nghiệm thu | Phụ trách | Tình huống và kết quả mong đợi |
| --- | --- | --- |
| TSH-FR-01 / TSH-MF-01 / TSH-AC-01 | TV2 | Có dòng 09:00–10:00. Chặn 09:59–10:45, nhận 10:00–10:45. Chặn ca quá 12 giờ, kỳ khóa và nhiệm vụ ngoài phân công. |
| TSH-FR-02 / TSH-MF-02 / TSH-AC-02 | TV2 | Hai thẻ cùng dừng một bộ đếm. Sau khi xác nhận, truy vấn theo mã lần chạy chỉ có một dòng. |
| TSH-FR-03 / TSH-MF-03 / TSH-AC-03 | TV1 | Nộp 2 giờ và 1 giờ. Quản lý trả lại dòng 1 giờ có lý do. Báo cáo chỉ cộng 2 giờ. Chặn duyệt phiên bản cũ. |
| TSH-FR-04 / TSH-MF-04 / TSH-AC-04 | TV3 | Xin sửa 8 giờ đã lập hóa đơn xuống 6 giờ. Sau duyệt vẫn truy được 8 giờ gốc, lý do, phiếu và hóa đơn. |
| TSH-FR-05 / TSH-MF-05 / TSH-AC-05 | TV3 | Chuyển 2 giờ có tính phí và giữ 1 giờ nội bộ. Gửi lại không tăng số giờ. Thiếu phản hồi phải giữ chờ đối soát. |
| TSH-FR-06 / TSH-MF-06 / TSH-AC-06 | TV4 | Hai việc trùng tên, một việc hết quyền. Loại việc hết quyền. Đề xuất được chọn chỉ điền việc và dự án trên nháp. |
| TSH-FR-07 / TSH-MF-07 / TSH-AC-07 | TV5 | Ghi chú có thông tin mật và việc đang làm. Mô tả phải có nguồn, giữ trạng thái, không lộ bí mật và chờ người duyệt. |

## Các quyết định còn mở tại G0

| Người chuẩn bị | Cần hỏi và ghi lại căn cứ | Ảnh hưởng |
| --- | --- | --- |
| TV1 | Số cấp duyệt, quyền khóa và mở lại, sửa sau nộp | Trạng thái và quyền duyệt |
| TV2 | Quyền theo phân công và giải trình ngoài lịch theo thiết kế tuần | Kiểm tra đầu vào, tính thời lượng |
| TV3 | Nguồn đơn giá, phiên bản áp dụng, xử lý điều chỉnh sau hóa đơn | Đối soát với Invoicing |
| TV4 | Quyền khai thác ghi chú và phân công, dữ liệu ứng viên, máy huấn luyện | Ít nhất 500 ngữ cảnh, 2.000 ứng viên, 5.000 cặp có nhãn, 100 ngữ cảnh kiểm thử, 30% mẫu âm khó |
| TV5 | Nguồn cặp ghi chú và mô tả, người chấm, quy tắc ẩn dữ liệu nhạy cảm | Ít nhất 500 cặp đã duyệt, 100 đầu vào kiểm thử, 20% trường hợp kiểm thử thiếu hoặc mâu thuẫn nguồn |

Ghi người duyệt, ngày và liên kết quyết định khi có xác nhận. Không mặc định đã qua G0 hoặc G1. Mỗi chức năng AI cần đánh giá độc lập theo [chuẩn nghiệm thu](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/AI_REQUIREMENTS_STANDARD.md). Dữ liệu giả cho kiểm thử không thay thế dữ liệu huấn luyện.

## Rà soát README và trạng thái nhánh

- Đối chiếu đặc tả Timesheets với [ERP.Core của giảng viên tại 1cc701c](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Timesheets/REQUIREMENTS.md). Nội dung đặc tả giữ nguyên, các liên kết ra ngoài module trỏ về bản nguồn.
- Ba lượt kiểm tra README đối chiếu bảy luồng, cây tệp được Git theo dõi, liên kết Markdown nội bộ và 8 kiểm thử Python. Các lượt này kiểm tra tài liệu và công cụ dữ liệu.
- Tiến độ bàn giao vẫn là **11/25** theo bảng trên. T005, T007, T011, T012, T015–T022, T024 và T025 còn cần xác nhận hoặc bằng chứng. T023 có hướng dẫn nhãn, chưa chứng minh dữ liệu đã được duyệt.
- Kết quả Laravel và Docker ghi ở mục kiểm chứng kỹ thuật là bằng chứng từ lần chạy trước. Lần rà soát này chưa chạy lại Laravel hoặc Docker. Chưa có phê duyệt G0–G1 và chưa nghiệm thu đầy đủ tuần 1.
- Nhánh `feat/timesheets-week1` đã có trên GitHub và các commit của nhánh đó nằm trong lịch sử `main` tại mốc `6fa27cd`. Nhánh rà soát tài liệu được giữ riêng để nhóm xem xét trước khi tích hợp.
