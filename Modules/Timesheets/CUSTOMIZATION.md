# Timesheets · Khai báo tùy chỉnh ERP.Core

## Hồ sơ khai báo theo mục 4 của hướng dẫn giảng viên

- **Mã thay đổi / phụ trách** — TSH-FR-01..07, T001–T025 là mã phân công nhóm. TV1 Ngô Kha Tuấn Tú tổng hợp; TV2 Huỳnh Lục Hoài Bảo phụ trách ghi giờ và cầu nối nguồn; TV3 Phan Trần Vi Vi phụ trách điều chỉnh, báo cáo và Invoicing; TV4 Nguyễn Tường Văn phụ trách AI-01; TV5 Võ Hoàng Hải Yến phụ trách AI-02. Xem [bảng bàn giao](../../markdown.md).
- **Mã liên quan** — TSH-FR-01..07, TSH-MF-01..07, TSH-AC-01..07, TSH-RQ-CORE-01..05 và TSH-AI-01/02-RQ-01..10. Bảng truy vết phía dưới và [đặc tả](REQUIREMENTS.md) phân biệt từng luồng.
- **Nguồn nghiệp vụ** — [Đặc tả Timesheets](REQUIREMENTS.md) mục 11–13 và [sổ nguồn ERP.Core](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/REFERENCE_SOURCES.md) tại bản `1cc701c`. ERPNext Timesheet, tài liệu trực tuyến đối chiếu 15/12/2026, [ERPNEXT-TIME](https://docs.frappe.io/erpnext/timesheets) hỗ trợ ghi giờ theo task/project và giờ tính phí. [ERPNEXT-AMEND](https://docs.frappe.io/erpnext/edit-submitted-document) hỗ trợ nguyên tắc sửa chứng từ đã nộp có kiểm soát. [D365-TIME](https://learn.microsoft.com/en-us/dynamics365/project-operations/time/copilot-in-time-entry) và [D365-TIME-FAQ](https://learn.microsoft.com/en-us/dynamics365/project-operations/responsible-ai/copilot-in-time-entry-faqs) tham khảo gợi ý nháp và mô tả có người kiểm tra. Các nguồn này không xác nhận thay chính sách nội bộ.
- **Giữ nguyên / cần xác nhận** — Giữ đặc tả, ví dụ và cơ chế module của ERP.Core. Chính sách một cấp duyệt, 12 giờ/ngày, ca đêm, làm tròn 15 phút và điều chỉnh sau hóa đơn là phương án thiết kế nhóm. Xem [T005](../../docs/timesheets/T005-decisions.md) và [hồ sơ T007](../../docs/timesheets/t007-technical-review.md). Chủ nguồn và G0 còn cần xác nhận.
- **Phạm vi đợt này** — Đã có ghi giờ thủ công, nộp và duyệt qua API, phiếu điều chỉnh, báo cáo, gửi đợt Invoicing và đầu nhận sự kiện nguồn. Timer hiện có bảng và chính sách thời gian; API start/stop, giao diện timer và nhắc việc chưa hoàn tất. AI mới có đề cương, manifest nháp và công cụ kiểm kê. Chưa có model tự huấn luyện hay nghiệm thu G0–G4.
- **Route và kiểm soát** — [Routes/web.php](Routes/web.php) đặt tiền tố `/modules/timesheets` và tên `modules.timesheets.`. ERP.Core cung cấp middleware web, CSRF và module.active. Các tuyến yêu cầu đăng nhập và `access Timesheets`.

| Method và đường dẫn sau tiền tố | Tên sau tiền tố | Đầu vào, kết quả và lỗi chính |
| --- | --- | --- |
| GET / | index | `day` tùy chọn dạng YYYY-MM-DD, hiển thị giờ của người đăng nhập. Ngày sai 422. |
| GET /assets/{file} | assets.show | Chỉ nhận timesheets.css hoặc timesheets.js. Tệp khác 404. |
| POST /entries | entries.store | day, assignment dạng id:version, start/end HH:mm, description, billable, request_id UUID. Lưu nháp rồi chuyển về ngày đã chọn. Kiểm tra quyền, trùng, kỳ và phiên bản. |
| POST /sources/{source}/{company}/events | sources.events | Sự kiện có schema_version, event_id, company_ref, source_ref, source_version, occurred_at, correlation_id, type, payload. Trả status; sai quyền 403, xung đột 409. |
| POST /companies/{company}/periods/{period}/submit | submissions.store | request_id và entries gồm id, version, reason tùy chọn. Trả kết quả nộp; chặn dữ liệu hoặc lịch không hợp lệ. |
| POST /submission-lines/{line}/approve | approve | version. Trả trạng thái và phiên bản; 403 khi sai quyền, 409 khi xung đột. |
| POST /companies/{company}/entries/{entry}/corrections | corrections.request | entry_version, delta_minutes, reason, request_id. Trả phiếu điều chỉnh. |
| POST /companies/{company}/corrections/{correction}/approve | corrections.approve | version. Trả phiếu đã xử lý hoặc đang đối soát. |
| POST /companies/{company}/corrections/{correction}/reject | corrections.reject | version, reason. Trả phiếu từ chối. |
| GET /companies/{company}/projects/{project}/periods/{period}/report | report | Trả tổng phút trong phạm vi dự án, không trả ghi chú riêng. |
| POST /companies/{company}/projects/{project}/billing-batches/{batch}/send | billing-batches.send | Chỉ gửi đợt đã lưu. Trả pending_confirmation hoặc confirmed; 503 khi chưa cấu hình, 502 khi phản hồi lỗi. |

- **Vai trò và phạm vi** — Nhân viên chỉ ghi, nộp và đề nghị sửa giờ của mình. Quản lý cần `approve Timesheets {company}/{project}`, khác người gửi và còn quyền nguồn khi đã đồng bộ. Người tổng hợp cần `report Timesheets {company}/{project}`; gửi đợt cần cả `export` và `reconcile` theo cùng phạm vi. Tài khoản đồng bộ cần `sync Timesheets {source} {company}`. Cấp quyền qua quản trị ERP.Core, không tự cấp cho mọi tài khoản.
- **Dữ liệu và khóa** — [ERD](docs/erd.md) mô tả 11 bảng tsh_ và khóa, chỉ mục, trạng thái. Timesheets sở hữu phân công chiếu, kỳ, dòng giờ, sự kiện, timer, lần nộp, dòng nộp, phiếu điều chỉnh, đợt và dòng tính phí, trạng thái nguồn. Employees, Project, Planning và Invoicing sở hữu dữ liệu nguồn tương ứng. Bảng users thuộc lõi.
- **Migration và phục hồi** — [Migrations](Database/Migrations) gồm 11 tệp, bổ sung trạng thái nguồn, đối chiếu Planning và phiên bản hóa đơn. Sao lưu và kiểm tra dữ liệu cũ trước nâng cấp. [Docker smoke](docs/docker-smoke.md) thử hoàn tác theo đường dẫn module trên DB cách ly và đối chiếu bảng lõi. Khôi phục dữ liệu thật cần kế hoạch sao lưu được Leader duyệt.
- **Service, sự kiện và tính lặp** — [DraftEntries](Services/DraftEntries.php), [SubmissionService](Services/SubmissionService.php), [SourceBridge](Services/SourceBridge.php) và [BillingReconciliationService](Services/BillingReconciliationService.php) dùng giao dịch, khóa và phiên bản. Sự kiện nguồn trùng nội dung được bỏ qua. Gửi hóa đơn lại dùng cùng request_id; chỉ xác nhận khi từng dòng và phiên bản khớp. Chưa có job gửi nhắc hoặc hàng đợi AI.
- **Config và tích hợp** — [Config/invoicing.php](Config/invoicing.php) mặc định tắt kết nối. Chỉ bật sau khi chốt hợp đồng, dùng TIMESHEETS_INVOICING_ENABLED, TIMESHEETS_INVOICING_ENDPOINT (HTTPS) và TIMESHEETS_INVOICING_TOKEN qua môi trường bảo mật. Timeout mặc định 10 giây, không theo redirect. [Hợp đồng nguồn và hóa đơn](docs/integrations.md) ghi phạm vi đề xuất. Chưa kiểm thử API thật hoặc chứng từ bù.
- **Kiểm thử và vận hành** — [Ma trận](Tests/test-matrix.md) ánh xạ AC và ca thử. [Kết quả Docker](docs/docker-smoke.md) ghi phạm vi kiểm tra, 11 migration và rollback MySQL/PostgreSQL. Bản `9880a3a` đạt SQLite 51/51, quyền 19/19, T007 24/24, mô phỏng 26/26 và TV3 58/58; TV3 đạt 58/58 trên MySQL và PostgreSQL. Chưa nghiệm thu xuyên phân hệ hoặc tải đồng thời.
- **AI** — [Đề cương](experiment_protocol.md) nêu nhãn, baseline, ablation, metric, môi trường nội bộ và kiểm tra rò rỉ riêng cho hai tác vụ. [AI-01](AI/AI-01/dataset_manifest.json) và [AI-02](AI/AI-02/dataset_manifest.json) còn draft, G0/G1 pending. Chưa có quyền huấn luyện, checkpoint hay kết quả G2–G4. Không dùng API mô hình bên thứ ba để thay huấn luyện.
- **Review / Leader / PR** — TV1 Ngô Kha Tuấn Tú tổng hợp. TV2 đã rà soát kỹ thuật T007 theo thông tin nhóm. Người review và Leader tích hợp vào repo gốc, số PR và ngày phê duyệt còn chờ xác nhận. Git nhóm là nơi bàn giao, chưa có bằng chứng PR vào repo thầy. Cần Leader kiểm tra quyền hosting và kết quả tích hợp trước khi chốt.

Hồ sơ này mô tả hiện trạng sau triển khai. Chưa có bằng chứng thời điểm khai báo trước khi viết code cho mọi thay đổi. Khi làm tiếp, bổ sung khai báo và review trước khi sửa.

**TSH-FR-01..07 · T002–T015.** Nhóm lấy cấu hình Odoo của trường do người phụ trách cung cấp làm căn cứ thiết kế. Các giá trị này áp dụng cho bài làm của nhóm. Chưa có biên bản phê duyệt G0, hợp đồng xác nhận từ các phân hệ hoặc dữ liệu nghiệm thu G1.

## Thông số tham chiếu cho thiết kế nội bộ

| Phạm vi | Quy tắc | Ví dụ và ranh giới |
|---|---|---|
| Kỳ chấm công | Từ thứ Hai đến hết Chủ nhật, theo ngày địa phương của doanh nghiệp. Bản thử dùng Asia/Ho_Chi_Minh. | 21–27/12/2026 là một kỳ. Mỗi doanh nghiệp có đúng một kỳ mở phủ ngày ghi. |
| Thời lượng | Hiển thị giờ và phút. Lưu phút nguyên. Tối đa 12 giờ (720 phút) cho mỗi người trên ngày bắt đầu, cộng mọi dự án và loại giờ. | Nhập tay không làm tròn. Từ chối tổng vượt trần sau khi làm tròn timer. |
| Ca đêm | Toàn bộ giờ tính vào ngày và kỳ bắt đầu. Mốc kết thúc nhỏ hơn mốc đầu biểu thị ngày kế tiếp. Hai mốc bằng nhau không hợp lệ. | Chủ nhật 23:00–01:00 có 120 phút ở Chủ nhật. Kiểm tra trùng cả ngày liền trước và sau. |
| Bộ đếm | Tối đa một timer đang chạy mỗi người, kể cả khi mở nhiều tab. Lấy mốc máy chủ. Lần chạy có thời lượng dương tính ít nhất 15 phút, làm tròn lên bội 15 phút. | 1 giây và 900 giây đều tính 15 phút, 901 giây tính 30 phút. Giữ hai mốc gốc và số phút tính. Không tự tạo dòng khi chưa xác nhận. |
| Nhắc việc | Lấy ngày cuối tuần (Chủ nhật) làm mốc. Nhắc nhân viên chưa nộp sau 1 ngày, nhắc người còn dòng chờ duyệt sau 3 ngày, tính theo ngày lịch. | Kỳ trên nhắc nộp thứ Hai 28/12, nhắc duyệt thứ Tư 30/12. Chống gửi lặp theo kỳ, người, loại nhắc. Chưa triển khai tác vụ gửi. |
| Duyệt | Phương án kỹ thuật một cấp theo dự án. Quản lý không tự duyệt. Kiểm tra quyền tại thời điểm ra quyết định, khóa dòng và so phiên bản. | Chờ chủ nghiệp vụ xác nhận số cấp, người khóa/mở kỳ, xử lý ngoài lịch và điều chỉnh sau hóa đơn. |

## Đối chiếu Planning khi nộp giờ

API nộp giờ kiểm tra phân công và lịch đã đồng bộ theo doanh nghiệp. Lịch thiếu phạm vi hoặc sai múi giờ giữ chờ. Giờ ngoài lịch cần giải trình. Khi duyệt, hệ thống kiểm tra lại quyền quản lý và phiên bản lịch. Lịch thay đổi cần đối soát. Cầu nối hiện được thử với sự kiện cách ly. Chủ nguồn cần xác nhận hợp đồng và cung cấp đầu gửi thật theo [hướng dẫn tích hợp](docs/integrations.md).

## Phạm vi thay đổi và bàn giao

- TV1 quản lý [ERD](docs/erd.md), quyền và kỳ. TV2 phụ trách timer, nhập giờ và [bộ thử](Tests/test-matrix.md). TV3 phụ trách [tích hợp](docs/integrations.md), [điều chỉnh](docs/corrections.md) và [báo cáo](docs/report-sample.md). TV4–TV5 theo [hướng dẫn kiểm kê AI](AI/README.md).
- TSH-MF-03 bổ sung POST `/modules/timesheets/submission-lines/{line}/approve`, tên `modules.timesheets.approve`. Yêu cầu phiên đăng nhập, CSRF, module bật, quyền truy cập và quyền quản lý đúng doanh nghiệp/dự án. Chỉ nhận `version` của dòng nộp. Trả JSON 200, chưa đăng nhập 401, thiếu quyền 403, không có dòng 404, xung đột 409, dữ liệu sai 422. Không có màn hình duyệt hoặc gửi thông báo ở giai đoạn này.
- Module có 11 tệp migration tạo 11 bảng. Các migration mới bổ sung trạng thái nguồn và đối chiếu Planning. Phục hồi theo thứ tự ngược trên môi trường thử. Trước khi nâng cấp dữ liệu thật cần sao lưu, kiểm tra kỳ cũ không đủ bảy ngày, dòng trùng và tổng vượt 720 phút. Không tự chia lại kỳ hoặc sửa hóa đơn. Không bổ sung secret, queue hay API bên ngoài.

## 12 quy tắc nghiệp vụ cốt lõi

Mỗi số ở cột luồng liên kết các mã FR, MF, AC cùng số với tiền tố TSH. Luồng 01–05 dùng RQ-CORE cùng số ở mục 12. Luồng 06–07 dùng lần lượt TSH-AI-01 và TSH-AI-02, mỗi chức năng có RQ-01 đến RQ-10.

| Mã | Luồng | Quy tắc và ca chấp nhận | Bằng chứng hoặc việc cần làm |
|---|---|---|---|
| TSH-FR-01..07 | 01–07 | Phân hệ phải bật, máy chủ kiểm quyền và phạm vi doanh nghiệp. Nhân viên ghi giờ cá nhân, quản lý duyệt dự án phụ trách, người tổng hợp chỉ xuất trong phạm vi được cấp. | Đã thử khách 401, thiếu quyền 403, tắt module 404, cách ly hai người. Đã chặn sai công ty, sai dự án và tự duyệt. Cần thử quyền xuất. |
| TSH-RQ-CORE-01 | 01 | Chỉ ghi công việc được phân công còn hiệu lực đúng ngày. Từ chối phân công người khác, bị thu hồi hoặc cũ phiên bản. | Đã thử 403 và 409 trên dữ liệu giả. Cần đồng bộ Project, Employees và chốt quyền đọc sau thu hồi. |
| TSH-RQ-CORE-01 / TSH-RQ-CORE-03 | 01, 03 | Phải xác định duy nhất kỳ mở theo ngày và doanh nghiệp khi ghi. Kỳ khóa hoặc không xác định thì từ chối. | Đã thử khóa và thiếu kỳ. Cần thử hai kỳ phủ nhau, chốt quyền mở lại. |
| TSH-RQ-CORE-01 / TSH-RQ-CORE-02 | 01, 02 | Tuân thủ trần 720 phút, ca đêm và làm tròn theo bảng thông số. | Chờ kết nối lịch thật và quy trình giải trình ngoài lịch. |
| TSH-RQ-CORE-01 / TSH-RQ-CORE-02 | 01, 02 | Không chồng giờ của cùng người, kể cả khác task. Cho phép liền kề. Phát hiện timer chưa dừng khi ghi hoặc gửi. | Đã thử 09:59 trùng và 10:00 liền kề với 09:00–10:00. Cần thử đồng thời và timer. |
| TSH-RQ-CORE-02 / TSH-RQ-CORE-05 | 01–05 | Gửi lại cùng mã và nội dung không tạo tác động lần hai. Cùng mã khác nội dung phải báo xung đột. Thay đổi và sự kiện đi cùng giao dịch. | TSH-MF-01 đã thử gửi lặp, 409 và đếm số dòng/sự kiện. Cần thử lỗi giữa giao dịch và các luồng còn lại. |
| TSH-RQ-CORE-02 | 02 | Mỗi người tối đa một lần chạy đang mở. Liên kết một dòng với một lần chạy. | Có thiết kế lưu, ràng buộc và kiểm thử. Giao diện và luồng chuyển thành dòng nháp thuộc giai đoạn sau. |
| TSH-RQ-CORE-03 | 03 | Nộp theo kỳ lưu ảnh chụp dữ liệu và phiên bản. Duyệt từng dòng, trả lại có lý do, loại bản duyệt cũ khi hồ sơ thay đổi hoặc chặn sửa theo chính sách. | Chờ chốt cấp duyệt. Thử nộp 2 giờ và 1 giờ, trả 1 giờ, tổng đã duyệt còn 2 giờ. |
| TSH-RQ-CORE-04 | 04 | Giờ đã duyệt, khóa hoặc xuất hóa đơn chỉ điều chỉnh qua phiếu có lý do, phiên bản, giờ gốc và tham chiếu liên quan. | Có [thiết kế](docs/corrections.md), chờ xác nhận sau hóa đơn. Thử giảm 8 xuống 6 giờ và truy vết lại 8 giờ gốc. |
| TSH-RQ-CORE-05 | 05 | Tách giờ nội bộ và giờ tính phí. Chỉ chuyển phần đã duyệt, đúng hợp đồng, có phiên bản đơn giá. Khóa phần đã chuyển, thiếu phản hồi giữ chờ đối soát. | Có cờ tính phí và tổng ngày. Chưa nối Invoicing. Thử gửi lại 2 giờ tính phí cùng 1 giờ nội bộ, chỉ bàn giao 2 giờ một lần. |
| TSH-AI-01-RQ-04 / TSH-AI-01-RQ-08 | 06 | AI chỉ gợi ý tối đa 3 công việc còn quyền, kèm nguồn phân công. Khi thiếu căn cứ thì từ chối. Xác nhận lại quyền và phiên bản trước khi người dùng điền dự án, task trên nháp. | Chưa có mô hình. Thử hai task trùng tên, một task hết quyền. Không tự điền số giờ. |
| TSH-AI-02-RQ-04 / TSH-AI-02-RQ-08 | 07 | Mô tả cho khách phải có nguồn, không lộ dữ liệu nội bộ, không đổi giờ hoặc trạng thái. Thiếu nguồn phải cảnh báo. Người có quyền duyệt trước khi bàn giao. | Chưa có mô hình. Thử ghi chú nhạy cảm kèm việc đang làm, chặn rò rỉ và câu khẳng định đã xong. |

## Truy vết và quyết định G0

- [Ma trận dự kiến](../../docs/timesheets/tuan-1.md) liên kết người phụ trách với ca thử. TV1 chuẩn bị duyệt kỳ, TV2 ghi giờ và timer, TV3 điều chỉnh và bàn giao, TV4 và TV5 phụ trách hai tác vụ AI.
- Theo mục 11 của đặc tả, dùng ERPNEXT-TIME cho ghi giờ, timer và bàn giao, đối chiếu thêm nguồn từng luồng tại mục đó. ERPNEXT-AMEND hỗ trợ nguyên tắc điều chỉnh. Mục 13 và [hợp đồng AI](Examples/ai_contract.json) dẫn D365-TIME và D365-TIME-FAQ. Phiên bản, mục và URL tra theo [sổ nguồn ERP.Core](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/REFERENCE_SOURCES.md). Không suy ra chính sách phê duyệt nội bộ từ phần mềm tham khảo.
- Mỗi quyết định còn chờ cần ghi mã TSH, lựa chọn, căn cứ, chủ nghiệp vụ, người duyệt, ngày và liên kết bằng chứng. Người rà soát, Leader và PR nhóm hiện chưa xác nhận.
- [Đề cương thực nghiệm](experiment_protocol.md) ghi điều kiện G0/G1, hai nguồn nhãn, quyền khai thác, ngưỡng và kế hoạch kiểm định. Chưa chạy huấn luyện hay mở quyền sử dụng dữ liệu.

## TSH-FR-01 – Ghi giờ thủ công theo công việc

**Tuần 1, TV2 phụ trách, TV1 rà soát dữ liệu và TV3 kiểm tra giờ trùng.** Đây là đề xuất phân công. Chưa có xác nhận G0 hay phê duyệt tích hợp.

## Phạm vi và nguồn

[TSH-MF-01, TSH-RQ-CORE-01 và TSH-AC-01](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Timesheets/REQUIREMENTS.md#L242-L254) quy định kiểm tra phân công, kỳ và thời lượng. [ERPNext Timesheet](https://docs.frappe.io/erpnext/timesheets) là nguồn tham khảo cho ghi giờ theo dự án, công việc và loại giờ tính phí. Tích hợp qua cơ chế quét module của ERP.Core tại `1cc701c`.

Ghi nháp, tra cứu và cộng giờ theo ngày bắt đầu của người đăng nhập. Tính theo quy tắc ở đầu tài liệu. Chưa tính tiền, chưa có tự động nộp, đối soát hóa đơn hoặc nguồn lịch thật.

## Giao diện và kiểm soát

- GET `/modules/timesheets?day=YYYY-MM-DD` (modules.timesheets.index) hiển thị phân công còn hiệu lực và dòng của người dùng theo ngày. Giữ nguyên nhóm route examples.
- POST `/modules/timesheets/entries` (modules.timesheets.entries.store) nhận mã phân công, phiên bản, ngày, giờ đầu/cuối, mô tả, cờ tính phí và UUID yêu cầu. Máy chủ xác định chủ sở hữu, doanh nghiệp, kỳ, công việc, số phút, trạng thái và phiên bản. Thành công quay lại đúng ngày. Lỗi trường nhập trả về form hoặc 422 JSON. Sai quyền 403, tắt module 404, xung đột phiên bản hoặc khóa yêu cầu 409.
- Cả hai tuyến dùng web, module.active, auth và can:access Timesheets. Theo dõi bản ghi bằng user_id và phân công thuộc doanh nghiệp tương ứng. Cùng khóa và nội dung chỉ tạo một dòng và một nhật ký. Khóa hàng người dùng trong giao dịch để tuần tự hóa hai lần ghi giờ của một người, kể cả khi khác công việc.
- Bốn bảng nền trong [ERD 11 bảng Timesheets](docs/erd.md), không sửa bảng lõi. `tsh_assignments` lưu tham chiếu doanh nghiệp, nhân viên, dự án, công việc và thời hạn từ nguồn phân công. `tsh_periods` lưu khoảng ngày và trạng thái. `tsh_entries` có khóa duy nhất theo người dùng và UUID, chỉ mục theo ngày. `tsh_events` ghi lần tạo và phiên bản. Không nhận dữ liệu nguồn từ trình duyệt. Nếu thiếu phân công hoặc không xác định duy nhất kỳ mở thì không ghi.
- Cần đối soát nguồn thật với Project, Employees, Planning và cơ chế đồng bộ quyền trước khi vận hành. Chỉ nạp dữ liệu minh họa ở môi trường thử. Không gọi API ngoài, không thêm hàng đợi hay mô hình AI trong thay đổi này. TSH-MF-06 và TSH-MF-07 chờ G0, G1 và bằng chứng huấn luyện theo chuẩn AI.

## Triển khai và kiểm tra

[verify.php](Tests/verify.php) đạt **51/51** sau khi tách tài nguyên giao diện, [approval-access.php](Tests/approval-access.php) đạt **19/19** trên SQLite trong bộ nhớ. Bản tuần 1 ban đầu có 43 kiểm tra. Danh sách tuyến hiện tại nằm trong bảng khai báo ở đầu file; tuyến thực hành được đăng ký riêng. [Ma trận kiểm thử](Tests/test-matrix.md) ghi phạm vi thử. Chưa nghiệm thu xuyên suốt TSH-MF-01 đến TSH-MF-07.

Đặt phần bổ sung vào cây ERP.Core, giữ thư mục Examples của giảng viên, chạy migration, kiểm tra đăng nhập và ca 09:00–10:00, 09:59–10:45, 10:00–10:45. Thử thêm thời lượng âm, bản cũ, quyền bị thu hồi, kỳ khóa, tải lại và gửi lặp. Chạy lại với hai kết nối đồng thời trên MySQL, PostgreSQL và SQL Server trước khi nghiệm thu. Sao lưu trước khi triển khai. Trên môi trường trống có thể chạy down riêng cho migration mới để gỡ bảng theo thứ tự phụ thuộc. Khi đã có dữ liệu phải sao lưu, kiểm tra phục hồi và phối hợp Leader trước khi gỡ.
- TSH-AI-01 (TSH-FR-06, TSH-MF-06, TSH-AC-06), TV4: thêm AI/AI-01/ai01.py gồm baseline, đánh giá và code train. Train và encoder chưa chạy thử; chưa có dữ liệu thật và checkpoint.
