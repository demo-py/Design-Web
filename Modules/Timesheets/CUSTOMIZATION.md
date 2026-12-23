# Timesheets · Khai báo tùy chỉnh Tuần 1

**Mã TSH-W1-01 · G0 đang chờ duyệt · G1 chưa có dữ liệu xác nhận.** Phần chạy thử chỉ gồm ghi giờ nháp của MF-01. Các quy tắc bên dưới là cách nhóm đánh số để rà soát [đặc tả](REQUIREMENTS.md) mục 3–8, 11–13. Cột cuối phân biệt phần đã kiểm tra với yêu cầu còn mở.

## 12 quy tắc nghiệp vụ cốt lõi

Mỗi số ở cột luồng liên kết các mã FR, MF, AC cùng số với tiền tố TSH. Luồng 01–05 dùng RQ-CORE cùng số ở mục 12. Luồng 06–07 dùng lần lượt TSH-AI-01 và TSH-AI-02, mỗi chức năng có RQ-01 đến RQ-10.

| Mã | Luồng | Quy tắc và ca chấp nhận | Bằng chứng hoặc việc cần làm |
|---|---|---|---|
| BR-01 | 01–07 | Phân hệ phải bật, máy chủ kiểm quyền và phạm vi doanh nghiệp. Nhân viên ghi giờ cá nhân, quản lý duyệt dự án phụ trách, người tổng hợp chỉ xuất trong phạm vi được cấp. | Đã thử khách 401, thiếu quyền 403, tắt module 404, cách ly hai người. Cần thử đa doanh nghiệp và quyền quản lý, xuất. |
| BR-02 | 01 | Chỉ ghi công việc được phân công còn hiệu lực đúng ngày. Từ chối phân công người khác, bị thu hồi hoặc cũ phiên bản. | Đã thử 403 và 409 trên dữ liệu giả. Cần đồng bộ Project, Employees và chốt quyền đọc sau thu hồi. |
| BR-03 | 01, 03 | Phải xác định duy nhất kỳ mở theo ngày và doanh nghiệp khi ghi. Kỳ khóa hoặc không xác định thì từ chối. | Đã thử khóa và thiếu kỳ. Cần thử hai kỳ phủ nhau, chốt chu kỳ và quyền mở lại. |
| BR-04 | 01, 02 | Thời lượng dương, kiểm tra múi giờ, khoảng làm việc và giới hạn. Tách giờ thực tế khỏi Planning, yêu cầu lý do khi ngoài lịch. | Đã thử giờ âm, bằng 0 và giờ sai. Chờ chốt qua ngày, làm tròn, giới hạn và kết nối lịch. |
| BR-05 | 01, 02 | Không chồng giờ của cùng người, kể cả khác task. Cho phép liền kề. Phát hiện timer chưa dừng khi ghi hoặc gửi. | Đã thử 09:59 trùng và 10:00 liền kề với 09:00–10:00. Cần thử đồng thời và timer. |
| BR-06 | 01–05 | Gửi lại cùng mã và nội dung không tạo tác động lần hai. Cùng mã khác nội dung phải báo xung đột. Thay đổi và sự kiện đi cùng giao dịch. | MF-01 đã thử gửi lặp, 409 và đếm số dòng/sự kiện. Cần thử lỗi giữa giao dịch và các luồng còn lại. |
| BR-07 | 02 | Gắn dòng với mã lần chạy. Hai tab dừng hoặc gửi lại sau mất mạng chỉ có một dòng nháp. | Chưa triển khai. Cần chốt có cho phép nhiều timer đồng thời hay không. |
| BR-08 | 03 | Nộp theo kỳ lưu ảnh chụp dữ liệu và phiên bản. Duyệt từng dòng, trả lại có lý do, loại bản duyệt cũ khi hồ sơ thay đổi hoặc chặn sửa theo chính sách. | Chờ chốt cấp duyệt. Thử nộp 2 giờ và 1 giờ, trả 1 giờ, tổng đã duyệt còn 2 giờ. |
| BR-09 | 04 | Giờ đã duyệt, khóa hoặc xuất hóa đơn chỉ điều chỉnh qua phiếu có lý do, phiên bản, giờ gốc và tham chiếu liên quan. | Chờ quy trình sau hóa đơn. Thử giảm 8 xuống 6 giờ và truy vết lại 8 giờ gốc. |
| BR-10 | 05 | Tách giờ nội bộ và giờ tính phí. Chỉ chuyển phần đã duyệt, đúng hợp đồng, có phiên bản đơn giá. Khóa phần đã chuyển, thiếu phản hồi giữ chờ đối soát. | Có cờ tính phí và tổng ngày. Chưa nối Invoicing. Thử gửi lại 2 giờ tính phí cùng 1 giờ nội bộ, chỉ bàn giao 2 giờ một lần. |
| BR-11 | 06 | AI chỉ gợi ý tối đa 3 công việc còn quyền, kèm nguồn phân công. Khi thiếu căn cứ thì từ chối. Xác nhận lại quyền và phiên bản trước khi người dùng điền dự án, task trên nháp. | Chưa có mô hình. Thử hai task trùng tên, một task hết quyền. Không tự điền số giờ. |
| BR-12 | 07 | Mô tả cho khách phải có nguồn, không lộ dữ liệu nội bộ, không đổi giờ hoặc trạng thái. Thiếu nguồn phải cảnh báo. Người có quyền duyệt trước khi bàn giao. | Chưa có mô hình. Thử ghi chú nhạy cảm kèm việc đang làm, chặn rò rỉ và câu khẳng định đã xong. |

## Truy vết và quyết định G0

- [Ma trận dự kiến](../../docs/timesheets/tuan-1.md) liên kết người phụ trách với ca thử. TV1 chuẩn bị duyệt kỳ, TV2 ghi giờ và timer, TV3 điều chỉnh và bàn giao, TV4 và TV5 phụ trách hai tác vụ AI.
- Theo mục 11 của đặc tả, dùng ERPNEXT-TIME cho ghi giờ, timer và bàn giao, đối chiếu thêm nguồn từng luồng tại mục đó. ERPNEXT-AMEND hỗ trợ nguyên tắc điều chỉnh. Mục 13 và [hợp đồng AI](Examples/ai_contract.json) dẫn D365-TIME và D365-TIME-FAQ. Phiên bản, mục và URL tra theo [sổ nguồn ERP.Core](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/REFERENCE_SOURCES.md). Không suy ra chính sách phê duyệt nội bộ từ phần mềm tham khảo.
- Mỗi quyết định còn chờ cần ghi mã BR, lựa chọn, căn cứ, chủ nghiệp vụ, người duyệt, ngày và liên kết bằng chứng. Người rà soát, Leader và PR nhóm hiện chưa xác nhận.
- [Đề cương thực nghiệm](experiment_protocol.md) ghi điều kiện G0/G1, hai nguồn nhãn, quyền khai thác, ngưỡng và kế hoạch kiểm định. Chưa chạy huấn luyện hay mở quyền sử dụng dữ liệu.

## TSH-FR-01 – Ghi giờ thủ công theo công việc

**Tuần 1, TV2 phụ trách, TV1 rà soát dữ liệu và TV3 kiểm tra giờ trùng.** Đây là đề xuất phân công. Chưa có xác nhận G0 hay phê duyệt tích hợp.

## Phạm vi và nguồn

[TSH-MF-01, TSH-RQ-CORE-01 và TSH-AC-01](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Timesheets/REQUIREMENTS.md#L242-L254) quy định kiểm tra phân công, kỳ và thời lượng. [ERPNext Timesheet](https://docs.frappe.io/erpnext/timesheets) là nguồn tham khảo cho ghi giờ theo dự án, công việc và loại giờ tính phí. Tích hợp qua cơ chế quét module của ERP.Core tại `1cc701c`.

Đợt đầu chỉ lưu nháp, tra cứu theo ngày và cộng giờ của chính người đăng nhập. Ghi nhận chính xác đến phút trong ngày theo múi giờ ứng dụng, chưa làm tròn hoặc tính tiền. Không hỗ trợ ca qua ngày. Chờ chốt tại G0 về lịch làm việc, giải trình ngoài lịch, giới hạn giờ, múi giờ khác, kỳ, đơn vị và chính sách làm tròn. Không mở nộp duyệt khi chưa xử lý các chính sách này.

## Giao diện và kiểm soát

- GET `/modules/timesheets?day=YYYY-MM-DD` (modules.timesheets.index) hiển thị phân công còn hiệu lực và dòng của người dùng theo ngày. Giữ nguyên nhóm route examples.
- POST `/modules/timesheets/entries` (modules.timesheets.entries.store) nhận mã phân công, phiên bản, ngày, giờ đầu/cuối, mô tả, cờ tính phí và UUID yêu cầu. Máy chủ xác định chủ sở hữu, doanh nghiệp, kỳ, công việc, số phút, trạng thái và phiên bản. Thành công quay lại đúng ngày. Lỗi trường nhập trả về form hoặc 422 JSON. Sai quyền 403, tắt module 404, xung đột phiên bản hoặc khóa yêu cầu 409.
- Cả hai tuyến dùng web, module.active, auth và can:access Timesheets. Theo dõi bản ghi bằng user_id và phân công thuộc doanh nghiệp tương ứng. Cùng khóa và nội dung chỉ tạo một dòng và một nhật ký. Khóa hàng người dùng trong giao dịch để tuần tự hóa hai lần ghi giờ của một người, kể cả khi khác công việc.
- Bốn bảng mới, không sửa bảng lõi. `tsh_assignments` lưu tham chiếu doanh nghiệp, nhân viên, dự án, công việc và thời hạn từ nguồn phân công. `tsh_periods` lưu khoảng ngày và trạng thái. `tsh_entries` có khóa duy nhất theo người dùng và UUID, chỉ mục theo ngày. `tsh_events` ghi lần tạo và phiên bản. Không nhận dữ liệu nguồn từ trình duyệt. Nếu thiếu phân công hoặc không xác định duy nhất kỳ mở thì không ghi.
- Cần đối soát nguồn thật với Project, Employees, Planning và cơ chế đồng bộ quyền trước khi vận hành. Chỉ nạp dữ liệu minh họa ở môi trường thử. Không gọi API ngoài, không thêm hàng đợi hay mô hình AI trong thay đổi này. MF-06 và MF-07 chờ G0, G1 và bằng chứng huấn luyện theo chuẩn AI.

## Triển khai và kiểm tra

Trên bản ghép thử trong thư mục nhóm, [verify.php](Tests/verify.php) đã đạt **27/27** kiểm tra với SQLite trong bộ nhớ. Laravel nhận 2 route nghiệp vụ và 8 route thực hành. Bộ thử bao phủ một phần AC-01 ở bước lưu nháp. Chưa xác nhận bước gửi duyệt, AC-02 đến AC-07, dữ liệu liên phân hệ, trình duyệt trên bản ghép mới hay tính đồng thời trên ba hệ quản trị.

Đặt phần bổ sung vào cây ERP.Core, giữ thư mục Examples của giảng viên, chạy migration, kiểm tra đăng nhập và ca 09:00–10:00, 09:59–10:45, 10:00–10:45. Thử thêm thời lượng âm, bản cũ, quyền bị thu hồi, kỳ khóa, tải lại và gửi lặp. Chạy lại với hai kết nối đồng thời trên MySQL, PostgreSQL và SQL Server trước khi nghiệm thu. Sao lưu trước khi triển khai. Trên môi trường trống có thể chạy down riêng cho migration mới để gỡ bảng theo thứ tự phụ thuộc. Khi đã có dữ liệu phải sao lưu, kiểm tra phục hồi và phối hợp Leader trước khi gỡ.
