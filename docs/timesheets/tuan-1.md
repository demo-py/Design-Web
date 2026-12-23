# Timesheets – Đối chiếu yêu cầu tuần 1

**Mốc đối chiếu ngày 23/12/2026.** Nhánh nhóm [Design-Web tại 0525c81](https://github.com/demo-py/Design-Web/tree/0525c81cf6931a4cc89a72a765a6d6363e19db2b) có bài [Nhật ký học tập](../../Examples/README.md). [WD-01 đến WD-06](../../REQUIREMENTS.md) áp dụng cho bản web tĩnh. Đề [Timesheets của ERP.Core tại 1cc701c](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/Modules/Timesheets/REQUIREMENTS.md) dùng Laravel và có tiêu chí riêng. Không dùng kết quả kiểm thử WD để đánh dấu đạt TSH.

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
| FR-01 / MF-01 / AC-01 | TV2 | Có dòng 09:00–10:00. Chặn 09:59–10:45, nhận 10:00–10:45. Chặn giờ âm, kỳ khóa và nhiệm vụ ngoài phân công. |
| FR-02 / MF-02 / AC-02 | TV2 | Hai thẻ cùng dừng một bộ đếm. Sau khi xác nhận, truy vấn theo mã lần chạy chỉ có một dòng. |
| FR-03 / MF-03 / AC-03 | TV1 | Nộp 2 giờ và 1 giờ. Quản lý trả lại dòng 1 giờ có lý do. Báo cáo chỉ cộng 2 giờ. Chặn duyệt phiên bản cũ. |
| FR-04 / MF-04 / AC-04 | TV3 | Xin sửa 8 giờ đã lập hóa đơn xuống 6 giờ. Sau duyệt vẫn truy được 8 giờ gốc, lý do, phiếu và hóa đơn. |
| FR-05 / MF-05 / AC-05 | TV3 | Chuyển 2 giờ có tính phí và giữ 1 giờ nội bộ. Gửi lại không tăng số giờ. Thiếu phản hồi phải giữ chờ đối soát. |
| FR-06 / MF-06 / AC-06 | TV4 | Hai việc trùng tên, một việc hết quyền. Loại việc hết quyền. Đề xuất được chọn chỉ điền việc và dự án trên nháp. |
| FR-07 / MF-07 / AC-07 | TV5 | Ghi chú có thông tin mật và việc đang làm. Mô tả phải có nguồn, giữ trạng thái, không lộ bí mật và chờ người duyệt. |

## Các quyết định còn mở tại G0

| Người chuẩn bị | Cần hỏi và ghi lại căn cứ | Ảnh hưởng |
| --- | --- | --- |
| TV1 | Kỳ theo tuần hay tháng, số cấp duyệt, quyền khóa và mở lại, sửa sau nộp | Trạng thái và quyền duyệt |
| TV2 | Đơn vị thời gian, làm tròn, giới hạn giờ, ca qua ngày và bộ đếm đồng thời | Kiểm tra đầu vào, tính thời lượng |
| TV3 | Nguồn đơn giá, phiên bản áp dụng, xử lý điều chỉnh sau hóa đơn | Đối soát với Invoicing |
| TV4 | Quyền khai thác ghi chú và phân công, dữ liệu ứng viên, máy huấn luyện | Ít nhất 500 ngữ cảnh, 2.000 ứng viên, 5.000 cặp có nhãn, 100 ngữ cảnh kiểm thử, 30% mẫu âm khó |
| TV5 | Nguồn cặp ghi chú và mô tả, người chấm, quy tắc ẩn dữ liệu nhạy cảm | Ít nhất 500 cặp đã duyệt, 100 đầu vào kiểm thử, 20% trường hợp kiểm thử thiếu hoặc mâu thuẫn nguồn |

Ghi người duyệt, ngày và liên kết quyết định khi có xác nhận. Không mặc định đã qua G0 hoặc G1. Mỗi chức năng AI cần đánh giá độc lập theo [chuẩn nghiệm thu](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/AI_REQUIREMENTS_STANDARD.md). Dữ liệu giả cho kiểm thử không thay thế dữ liệu huấn luyện.
