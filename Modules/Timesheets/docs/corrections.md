# Điều chỉnh giờ T011 và T013

TV3 đề xuất quy trình TSH-MF-04, TV1 kiểm tra. Có API yêu cầu, duyệt và từ chối phiếu. Trạng thái chờ xác nhận của chủ nghiệp vụ và Invoicing.

1. Nhân viên chọn dòng của mình đã duyệt hoặc khóa và nhập số phút đề nghị cùng lý do bắt buộc. Máy chủ lấy entry_id, entry_version, original_minutes và invoice_ref từ hồ sơ có quyền. delta_minutes = số mới − số gốc, khác 0. Cấm số âm ở kết quả hoặc tổng giờ đã duyệt vượt 720 phút theo ngày bắt đầu. Phiếu hiện chỉ điều chỉnh số phút. Kiểm tra trùng khoảng giờ sau điều chỉnh cần bổ sung dữ liệu khoảng giờ và quy tắc xác nhận.
2. Tạo tsh_corrections trạng thái pending. Cùng người và request_id với cùng nội dung trả lại phiếu cũ. Mã dùng cho nội dung khác trả 409. Không sửa hay xóa dòng gốc. Khóa hồ sơ và chặn hai phiếu mở trên cùng phiên bản.
3. Quản lý đúng doanh nghiệp và dự án, khác người gửi, kiểm tra quyền và phiên bản mới nhất. Không đủ quyền trả 403. Nếu đã thay đổi trả 409. Từ chối lưu lý do, người và thời điểm trên phiếu. Khi chấp thuận, kiểm tra lại tổng phút và trạng thái hóa đơn, tăng version. Không cho người tổng hợp tự thay quyết định.
4. Chưa lập hóa đơn thì áp dụng chênh lệch vào báo cáo kế tiếp một lần duy nhất theo mã phiếu, chuyển applied. Đã bàn giao thì chuyển reconciling. Người tổng hợp yêu cầu Invoicing phát hành điều chỉnh có tham chiếu hóa đơn cũ. Mất phản hồi phải tra cứu cùng mã. Chỉ chuyển applied sau xác nhận. Lưu sự kiện và mã đối soát. Không tự mở khóa kỳ hoặc sửa giá cũ.
5. Báo cáo tách giờ gốc, chênh lệch đã áp dụng, chờ đối soát và tổng hiệu lực. Trả lại hay từ chối không thay đổi tổng. Giữ tham chiếu giữa phiếu, phiên bản gốc, chứng từ bù và kết quả xử lý.

## Ca nghiệm thu

Hóa đơn INV8 có 480 phút. Đề nghị giảm còn 360 phút do trùng thời gian, tạo phiếu −120 phút. Duyệt khi INV8 đã phát hành thì số gốc vẫn là 480. Sau xác nhận chứng từ bù, số hiệu lực là 360. Gửi lại cùng yêu cầu vẫn là 360. Dùng phiên bản cũ bị chặn. Chưa xác nhận chính sách phát hành chứng từ bù nên chỉ mô phỏng trong kiểm thử.

## Đề xuất G0 và quy tắc đối soát Invoicing (T011)

- **Ngày đề xuất:** 26/12/2026 | **Người đề xuất:** TV3 | **Rà soát:** Chờ TV1 xác nhận
- **Nguồn đơn giá & Phiên bản áp dụng:** Đơn giá lấy từ cấu hình hợp đồng theo dự án tại thời điểm lập đợt bàn giao (`allocation_id`) và lưu cố định cùng mã phiên bản giá (`rate_version`). Thiếu đơn giá thì chặn bàn giao và giữ ở hàng chờ.
- **Vòng đời xử lý điều chỉnh sau hóa đơn (`INV8`):**
  1. Nhân viên tạo phiếu điều chỉnh (`pending`) trên phiên bản mới nhất của dòng giờ gốc (`480 phút`, `delta_minutes = -120`).
  2. Quản lý có thẩm quyền (khác người gửi, đúng doanh nghiệp và dự án) phê duyệt. Nếu dòng gốc chưa lập hóa đơn, phiếu chuyển ngay sang `applied`.
  3. Nếu dòng gốc đã gắn `invoice_ref = INV8`, phiếu chuyển sang `reconciling` và đẩy yêu cầu phát hành chứng từ bù trừ sang `Invoicing` với `request_id` duy nhất.
  4. Khi nhận xác nhận chứng từ bù trừ từ `Invoicing`, phiếu chuyển sang `applied`. Báo cáo hiển thị tách bạch: **Giờ gốc (`480`)**, **Chênh lệch đã áp dụng (`-120`)**, **Tổng hiệu lực (`360`)**, kèm liên kết tới `INV8` và mã chứng từ bù trừ.
