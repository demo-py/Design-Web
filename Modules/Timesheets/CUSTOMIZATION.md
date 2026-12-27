# Timesheets · Khai báo tùy chỉnh Tuần 1

**TSH-FR-01..07 · T002–T015.** Nhóm lấy cấu hình Odoo của trường do người phụ trách cung cấp làm căn cứ thiết kế. Các giá trị này áp dụng cho bài làm của nhóm. Chưa có biên bản phê duyệt G0, hợp đồng xác nhận từ các phân hệ hoặc dữ liệu nghiệm thu G1.

## Thông số tham chiếu đã chốt cho thiết kế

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

[verify.php](Tests/verify.php) đạt **51/51** sau khi tách tài nguyên giao diện, [approval-access.php](Tests/approval-access.php) đạt **19/19** trên SQLite trong bộ nhớ. Bản tuần 1 có 43 kiểm tra. Laravel nhận 3 route nghiệp vụ, 8 route thực hành và 1 route tài nguyên. [Ma trận kiểm thử](Tests/test-matrix.md) ghi phạm vi thử. Chưa nghiệm thu xuyên suốt TSH-MF-01 đến TSH-MF-07.

Đặt phần bổ sung vào cây ERP.Core, giữ thư mục Examples của giảng viên, chạy migration, kiểm tra đăng nhập và ca 09:00–10:00, 09:59–10:45, 10:00–10:45. Thử thêm thời lượng âm, bản cũ, quyền bị thu hồi, kỳ khóa, tải lại và gửi lặp. Chạy lại với hai kết nối đồng thời trên MySQL, PostgreSQL và SQL Server trước khi nghiệm thu. Sao lưu trước khi triển khai. Trên môi trường trống có thể chạy down riêng cho migration mới để gỡ bảng theo thứ tự phụ thuộc. Khi đã có dữ liệu phải sao lưu, kiểm tra phục hồi và phối hợp Leader trước khi gỡ.
