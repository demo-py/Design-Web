# Điều chỉnh giờ T011 và T013

TV3 đề xuất quy trình TSH-MF-04, TV1 kiểm tra. Trạng thái chờ xác nhận của chủ nghiệp vụ và Invoicing.

1. Nhân viên chọn dòng của mình đã duyệt hoặc khóa và nhập số phút đề nghị cùng lý do bắt buộc. Máy chủ lấy entry_id, entry_version, original_minutes và invoice_ref từ hồ sơ có quyền. delta_minutes = số mới − số gốc, khác 0. Cấm số âm ở kết quả, trùng giờ hoặc tổng vượt 720 phút theo ngày bắt đầu.
2. Tạo tsh_corrections trạng thái pending. Cùng người và request_id với cùng nội dung trả lại phiếu cũ. Mã dùng cho nội dung khác trả 409. Không sửa hay xóa dòng gốc. Khóa hồ sơ và chặn hai phiếu mở trên cùng phiên bản.
3. Quản lý đúng doanh nghiệp và dự án, khác người gửi, kiểm tra quyền và phiên bản mới nhất. Không đủ quyền trả 403. Nếu đã thay đổi trả 409. Từ chối ghi lý do, người và thời điểm vào lịch sử. Sau khi chấp thuận ghi approved, giữ quyết định và tăng version. Không cho người tổng hợp tự thay quyết định.
4. Chưa lập hóa đơn thì áp dụng chênh lệch vào báo cáo kế tiếp một lần duy nhất theo mã phiếu, chuyển applied. Đã bàn giao thì chuyển reconciling. Người tổng hợp yêu cầu Invoicing phát hành điều chỉnh có tham chiếu hóa đơn cũ. Mất phản hồi phải tra cứu cùng mã. Chỉ chuyển applied sau xác nhận. Lưu sự kiện và mã đối soát. Không tự mở khóa kỳ hoặc sửa giá cũ.
5. Báo cáo tách giờ gốc, chênh lệch đã áp dụng, chờ đối soát và tổng hiệu lực. Trả lại hay từ chối không thay đổi tổng. Giữ tham chiếu giữa phiếu, phiên bản gốc, chứng từ bù và kết quả xử lý.

## Ca nghiệm thu

Hóa đơn INV8 có 480 phút. Đề nghị giảm còn 360 phút do trùng thời gian, tạo phiếu −120 phút. Duyệt khi INV8 đã phát hành thì số gốc vẫn là 480. Sau xác nhận chứng từ bù, số hiệu lực là 360. Gửi lại cùng yêu cầu vẫn là 360. Dùng phiên bản cũ bị chặn. Chưa xác nhận chính sách phát hành chứng từ bù nên chỉ mô phỏng trong kiểm thử.
