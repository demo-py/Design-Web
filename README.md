# Timesheets – Bảng chấm công theo dự án

**Timesheets (TSH)** là phân hệ nhân sự của ERP.Core giúp doanh nghiệp ghi nhận thời gian thực tế theo nhân viên, dự án và công việc. Nhân viên nộp bảng giờ theo kỳ, quản lý xét duyệt từng dòng và bộ phận lập hóa đơn tiếp nhận phần giờ đủ điều kiện tính phí.

**Bài làm Laravel tuần 1** nằm trong [Modules/Timesheets](Modules/Timesheets/README.md). Phần đầu của TSH-MF-01 cho phép nhân viên chọn công việc theo phân công, lưu giờ nháp và xem tổng theo ngày. Xem [hướng dẫn chạy trên ERP.Core](Modules/Timesheets/README.md) và [phạm vi triển khai](Modules/Timesheets/CUSTOMIZATION.md). Đã bổ sung [thiết kế 10 bảng](Modules/Timesheets/docs/erd.md), kiểm tra quyền duyệt theo dự án và [công cụ chuẩn bị dữ liệu](Modules/Timesheets/AI/README.md). Xem [bảng tiến độ T001–T025](docs/timesheets/tuan-1.md) để phân biệt kết quả kỹ thuật với phê duyệt G0–G1.

**Bản demo Web Design** vẫn chạy độc lập tại [Nhật ký học tập](Examples/index.html). Đây là bài web tĩnh sử dụng dữ liệu riêng trên trình duyệt.

## Từ giờ thực tế đến giờ tính phí

Ví dụ, một nhân viên ghi ba công việc trong cùng ngày. Quản lý duyệt cả ba dòng, nhưng hợp đồng chỉ cho phép tính phí công việc thuộc dự án khách hàng.

| Khoảng giờ | Dự án | Công việc | Giờ đã duyệt | Giờ tính phí |
| --- | --- | --- | ---: | ---: |
| 08:00–10:00 | Cửa hàng trực tuyến | Thiết kế trang sản phẩm | 2 | 2 |
| 10:00–11:30 | Cửa hàng trực tuyến | Kiểm thử giỏ hàng | 1,5 | 1,5 |
| 13:00–14:00 | Nội bộ | Họp nhóm | 1 | 0 |
| **Tổng** | | | **4,5** | **3,5** |

Người tổng hợp báo cáo **4,5 giờ đã duyệt**. Bộ phận lập hóa đơn chỉ nhận **3,5 giờ tính phí**. Hệ thống phải lưu được các dòng gốc để đối chiếu nếu có điều chỉnh sau bàn giao.

## Năm luồng nghiệp vụ của phân hệ ERP

| Mã | Người thực hiện và thao tác | Tiêu chí nghiệm thu chính |
| --- | --- | --- |
| TSH-MF-01 · Ghi giờ thủ công | Nhân viên chọn dự án, công việc được phân công, ngày, thời lượng, mô tả và loại giờ. | Chặn thời lượng không hợp lệ, giờ trùng trái quy định và thao tác ghi vào kỳ đã khóa. |
| TSH-MF-02 · Bộ đếm | Nhân viên bắt đầu, dừng và xác nhận lưu. Máy chủ ghi nhận các mốc thời gian. | Mỗi lần chạy chỉ tạo một dòng nháp, kể cả khi yêu cầu dừng được gửi lại. |
| TSH-MF-03 · Nộp và duyệt | Nhân viên nộp bảng giờ theo kỳ. Quản lý duyệt từng dòng hoặc trả lại kèm lý do. | Tổng giờ được duyệt chỉ gồm các dòng đã chấp nhận. Nhân viên có thể sửa và gửi lại dòng bị từ chối. |
| TSH-MF-04 · Điều chỉnh | Người có thẩm quyền xét phiếu điều chỉnh giờ đã duyệt hoặc khóa. | Giữ dòng gốc, lý do, số giờ trước và sau điều chỉnh, cùng liên kết đến hóa đơn liên quan. |
| TSH-MF-05 · Bàn giao tính phí | Người tổng hợp lọc giờ theo dự án và kỳ. Người lập hóa đơn đối chiếu hợp đồng rồi nhận phần đủ điều kiện. | Khóa phần đã bàn giao và ngăn cùng một khoảng giờ xuất hiện trong hai yêu cầu hóa đơn. |

Mỗi dòng đi từ **Nháp → Chờ duyệt → Đã duyệt → Đã khóa**. Khi quản lý từ chối, nhân viên nhận lại dòng giờ cùng lý do để sửa và gửi lại. Máy chủ phải kiểm tra quyền và phiên bản dữ liệu trước mỗi thay đổi.

## Hai chức năng AI bắt buộc của đề tài

### TSH-MF-06 · Gợi ý công việc cho bản nháp (TSH-AI-01)

Từ ghi chú và danh sách công việc được phép truy cập, mô hình đề xuất tối đa ba công việc kèm dự án và căn cứ phân công. Nếu ghi chú quá mơ hồ hoặc các ứng viên khó phân biệt, mô hình cần báo thiếu căn cứ. Nhân viên chọn công việc và tự xác nhận thời lượng.

### TSH-MF-07 · Soạn mô tả cho khách hàng (TSH-AI-02)

Mô hình chuyển ghi chú nội bộ thành bản mô tả có tham chiếu đến nguồn để người phụ trách duyệt trước khi bàn giao. Nội dung phải giữ đúng số giờ và tiến độ thực tế, loại bỏ thông tin mật và cảnh báo khi nguồn thiếu hoặc mâu thuẫn.

### Điều kiện đánh giá

Các ngưỡng dưới đây là mục tiêu nghiệm thu của ERP.Core. Bản demo chưa huấn luyện hay đánh giá mô hình.

| Chức năng | Dữ liệu tối thiểu | Ngưỡng chất lượng |
| --- | --- | --- |
| Gợi ý công việc | 500 ngữ cảnh, 2.000 ứng viên, 5.000 cặp có nhãn và 100 ngữ cảnh kiểm thử. Ít nhất 30% mẫu âm là mẫu khó. | NDCG@5 ≥ 0,65 và Recall@5 ≥ 0,80. Báo cáo thêm MRR và khả năng nhận biết khi không có kết quả phù hợp. |
| Soạn mô tả | 500 cặp ghi chú và mô tả đã duyệt, 100 đầu vào kiểm thử. Ít nhất 20% ca có nguồn thiếu hoặc mâu thuẫn. | Ít nhất 95% thông tin thực tế được chấp nhận có căn cứ, 90% ca thiếu nguồn được cảnh báo hoặc từ chối đúng và 80% đầu vào đủ dữ kiện cho kết quả đủ ý. |

Nhóm phải tự huấn luyện hoặc tinh chỉnh từng mô hình và chạy nội bộ. Hồ sơ mỗi mô hình cần có nguồn dữ liệu, cách chia tập, mã huấn luyện và đánh giá, trọng số đã học, ít nhất hai phương pháp đối chứng, hai thí nghiệm loại bỏ thành phần, 30 ca kiểm thử tích hợp và phân tích 20 lỗi thực tế. Không dùng API AI bên thứ ba để thay thế phần huấn luyện và vận hành.

## Thiết kế và lộ trình ERP.Core

Mã nguồn ERP.Core dùng PHP 8.3 và Laravel 13. Phân hệ nằm tại `Modules/Timesheets/`, với đường dẫn `/modules/timesheets`. Nhóm đối chiếu với [ERP.Core tại 1cc701c](https://github.com/ChienNguyensrdn/project-php-hk1-2026/tree/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Timesheets).

| Giai đoạn | Kết quả cần có |
| --- | --- |
| G0 · Thống nhất phạm vi | Chốt kỳ chấm công, cách làm tròn, ca qua đêm, quyền duyệt và khóa kỳ, cách điều chỉnh hóa đơn, nguồn dữ liệu AI và tài nguyên huấn luyện. |
| G1 · Chuẩn bị dữ liệu | Xác định nguồn và quyền sử dụng, gán nhãn, tách các tập huấn luyện, xác thực và kiểm thử để tránh rò rỉ dữ liệu. |
| G2 · Đánh giá mô hình | Huấn luyện hai mô hình, so sánh với phương pháp đối chứng và phân tích lỗi. |
| G3 · Tích hợp | Kết nối giao diện, API, cơ sở dữ liệu và hàng đợi. Kiểm tra quyền, xử lý yêu cầu lặp và trường hợp mô hình ngừng hoạt động. |
| G4 · Nghiệm thu | Trình diễn đủ bảy luồng, chạy lại từ bản mã nguồn sạch và kiểm tra phương án khôi phục. |

Các điểm tích hợp gồm **Employees** để xác định nhân viên, **Project** để kiểm tra phân công, **Planning** để so sánh giờ dự kiến với thực tế và **Invoicing** để bàn giao giờ tính phí.

Tham khảo [đặc tả Timesheets](Modules/Timesheets/REQUIREMENTS.md), [đề cương G0–G1](Modules/Timesheets/experiment_protocol.md) và [tiêu chuẩn nghiệm thu AI](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/AI_REQUIREMENTS_STANDARD.md) để xem yêu cầu chi tiết.

## Chạy bản demo Web Design

Bản demo dùng HTML, CSS và JavaScript thuần. Mỗi bài thực hành đóng vai trò một công việc. Người dùng có thể thêm, sửa, xóa buổi học và xem tổng thời gian trong ngày. Dữ liệu lưu trong `localStorage` của trình duyệt, không đồng bộ giữa các thiết bị.

Mở `Examples/index.html` trong trình duyệt có bật JavaScript hoặc chọn **Nhật ký học tập** trên [trang chủ](index.html). Nếu máy có Python, bạn cũng có thể chạy máy chủ tĩnh từ thư mục gốc của dự án.

```sh
python -m http.server 8000 --bind 127.0.0.1
```

Truy cập [Nhật ký học tập trên máy](http://127.0.0.1:8000/Examples/index.html) và chọn một ngày chưa có dữ liệu.

1. Lưu buổi HTML từ 09:00 đến 10:00.
2. Thử thêm buổi CSS từ 09:59 đến 10:45. Giao diện báo trùng giờ và giữ nguyên tổng.
3. Đổi giờ bắt đầu thành 10:00 rồi lưu lại. Hai buổi liền nhau cho tổng **1 giờ 45 phút**.

### Cấu trúc thư mục TimeSheets

Cây dưới đây mô tả các tệp được Git theo dõi trên nhánh Timesheets. Phần Modules/Timesheets tích hợp vào ERP.Core, còn các thư mục web tĩnh phục vụ môn Web Design.

```text
Design-Web/
├── Modules/
│   └── Timesheets/
│       ├── AI/
│       │   ├── AI-01/
│       │   │   ├── dataset_manifest.json
│       │   │   ├── labeling_guide.md
│       │   │   └── prepare_dataset.py
│       │   ├── AI-02/
│       │   │   ├── dataset_manifest.json
│       │   │   ├── labeling_guide.md
│       │   │   └── prepare_dataset.py
│       │   ├── prepare.py
│       │   └── README.md
│       ├── Config/
│       │   └── config.php
│       ├── Database/
│       │   └── Migrations/
│       │       ├── 2026_12_23_000001_create_timesheet_drafts.php
│       │       ├── 2026_12_23_000002_create_tsh_timer_runs.php
│       │       ├── 2026_12_23_000003_create_tsh_submissions.php
│       │       ├── 2026_12_23_000004_create_tsh_submission_lines.php
│       │       ├── 2026_12_23_000005_create_tsh_corrections.php
│       │       ├── 2026_12_23_000006_create_tsh_billing_batches.php
│       │       └── 2026_12_23_000007_create_tsh_billing_lines.php
│       ├── docs/
│       │   ├── corrections.md
│       │   ├── docker-smoke.md
│       │   ├── erd.md
│       │   ├── integrations.md
│       │   └── report-sample.md
│       ├── Examples/
│       │   ├── ai_contract.json
│       │   ├── fixtures.json
│       │   ├── README.md
│       │   └── Workflow.php
│       ├── Http/
│       │   └── Controllers/
│       │       ├── ApproveLineController.php
│       │       └── EntryController.php
│       ├── Providers/
│       │   └── ModuleServiceProvider.php
│       ├── Resources/
│       │   └── views/
│       │       ├── day.blade.php
│       │       └── style.blade.php
│       ├── Routes/
│       │   └── web.php
│       ├── Services/
│       │   ├── DraftEntries.php
│       │   └── TimePolicy.php
│       ├── Tests/
│       │   ├── docker/
│       │   │   ├── .gitattributes
│       │   │   ├── compose.yaml
│       │   │   ├── Dockerfile
│       │   │   ├── http.sh
│       │   │   └── smoke.sh
│       │   ├── fixtures/
│       │   │   └── week.php
│       │   ├── approval-access.php
│       │   ├── bootstrap.php
│       │   ├── schema-sql.php
│       │   ├── seed-local.php
│       │   ├── test-matrix.md
│       │   ├── test_prepare.py
│       │   └── verify.php
│       ├── CUSTOMIZATION.md
│       ├── experiment_protocol.md
│       ├── README.md
│       └── REQUIREMENTS.md
├── assets/
│   ├── css/
│   │   ├── site.css
│   │   └── styles.css
│   ├── images/
│   │   ├── .gitkeep
│   │   ├── css.svg
│   │   ├── forms.svg
│   │   ├── html.svg
│   │   ├── logo.svg
│   │   └── studio.svg
│   └── js/
│       ├── catalog.js
│       └── main.js
├── Config/
│   └── config.js
├── docs/
│   ├── timesheets/
│   │   └── tuan-1.md
│   └── .gitkeep
├── Examples/
│   ├── fixtures.json
│   ├── index.html
│   ├── journal.css
│   ├── journal.js
│   ├── README.md
│   └── workflow.js
├── exercises/
│   ├── css-basics/
│   │   └── index.html
│   ├── forms/
│   │   ├── form.js
│   │   └── index.html
│   └── html-basics/
│       └── index.html
├── Routes/
│   └── web.js
├── tests/
│   └── workflow.test.cjs
├── .gitignore
├── AGENTS.md
├── AI_USAGE.md
├── index.html
├── markdown.md
├── README.md
├── REQUIREMENTS.md
└── Rule.md
```

### Mã nguồn và kiểm thử

| Thành phần | Vai trò trong bản demo |
| --- | --- |
| [Examples/index.html](Examples/index.html) và [journal.css](Examples/journal.css) | Biểu mẫu và danh sách buổi học |
| [journal.js](Examples/journal.js) và [workflow.js](Examples/workflow.js) | Lưu dữ liệu, kiểm tra khoảng giờ và cộng thời lượng |
| [Config/config.js](Config/config.js) và [Routes/web.js](Routes/web.js) | Danh mục bài thực hành và đường dẫn |
| [exercises/](exercises/) và [assets/](assets/) | Bài tập độc lập và tài nguyên dùng chung |
| [fixtures.json](Examples/fixtures.json) và [workflow.test.cjs](tests/workflow.test.cjs) | Dữ liệu thử và kiểm thử logic tính giờ |

Chạy bộ kiểm thử bằng Node.js từ thư mục gốc.

```sh
node --test tests/workflow.test.cjs
```

Xem [tiêu chí kiểm tra bản demo](REQUIREMENTS.md), [các bước thử trên trình duyệt](Examples/README.md) và [quy tắc làm việc](AGENTS.md).

Xem thêm [Rule.md](Rule.md) và [AI_USAGE.md](AI_USAGE.md) để tra cứu quy tắc và nhật ký sử dụng AI.

Theo dõi phần trăm hoàn thành của từng thành viên trong [markdown.md](markdown.md).
