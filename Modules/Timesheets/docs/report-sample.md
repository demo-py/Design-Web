# Báo cáo mẫu T015

Kỳ 21–27/12/2026, doanh nghiệp C1, đơn vị phút. Các dòng là ví dụ thiết kế, không phải dữ liệu AI hoặc kết quả vận hành. Dùng quyền xem theo dự án. TV1 đối chiếu số đã duyệt, TV5 kiểm tra văn bản xuất khách, TV3 tổng hợp.

| Dòng | Dự án | Trạng thái | Đã duyệt | Nội bộ đã duyệt | Tính phí đã duyệt | Đã chuyển | Còn tính phí | Mô tả đã duyệt cho khách |
|---|---|---|---:|---:|---:|---:|---:|---|
| E1 | P1 | Duyệt | 120 | 0 | 120 | 90 | 30 | Kiểm thử giỏ hàng. |
| E2 | P2 | Duyệt | 60 | 60 | 0 | 0 | 0 | Không xuất |
| E3 | P1 | Trả lại 45 phút | 0 | 0 | 0 | 0 | 0 | Không xuất |
| E4 | P2 | Nháp 30 phút | 0 | 0 | 0 | 0 | 0 | Không xuất |
| Tổng | | | 180 | 60 | 120 | 90 | 30 | |

Chỉ dùng phiên bản được duyệt còn hiệu lực từ tsh_submission_lines. Ghép theo entry_id và phiên bản, cộng delta_minutes đã applied đúng một lần theo loại giờ. Không cộng nhiều lần khi có nhiều đợt. Nhóm tsh_billing_lines theo allocation_id đã confirmed trước khi ghép. Đợt đang chờ phản hồi không tính là đã chuyển và vẫn giữ chỗ, không cho gửi mới.

Nếu có giờ giữ chỗ, báo cáo hiển thị riêng số phút reserved và số phút còn có thể bàn giao. Số phút còn có thể bàn giao được tính theo từng dòng sau khi trừ confirmed và reserved. Dòng vượt giờ hiệu lực được báo chênh lệch đối soát, không bù trừ với dòng khác.

Kiểm tra 180 = 60 + 120, 120 − 90 = 30. Không cộng thêm cột đã chuyển vào tổng duyệt. Nếu tổng đã chuyển vượt giờ hiệu lực, hiển thị chênh lệch để đối soát. Mô tả phải có mã nguồn, phiên bản, người duyệt và quyền xuất. Chưa có bản duyệt thì để trống, không dùng ghi chú riêng thay thế.

TV3 đã đối chiếu phép tính và API tổng hợp. Nhánh TV3 ghi TV1 và TV5 đã xác nhận mẫu ngày 27/12/2026. Cần lưu liên kết bằng chứng xác nhận, gồm quyền xuất và nguồn của mô tả khách hàng. API tổng hợp hiện không trả văn bản ghi chú hay mô tả khách hàng. Quy tắc đối soát chứng từ bù với Invoicing còn cần kiểm thử thực tế.

## Tách chênh lệch T011

API trả phút gốc `original_minutes`, chênh lệch đã áp dụng `applied_correction_minutes`, chênh lệch đang chờ `pending_correction_minutes` và phút hiệu lực `effective_minutes`. Chênh lệch đang chờ gồm phiếu chờ duyệt hoặc chờ đối soát, chưa cộng vào hiệu lực.

| Ví dụ | Gốc | Đã áp dụng | Đang chờ | Hiệu lực |
| --- | ---: | ---: | ---: | ---: |
| Giảm 120 phút, chờ đối soát | 480 | 0 | -120 | 480 |
| Sau xác nhận chứng từ bù (kịch bản dự kiến) | 480 | -120 | 0 | 360 |

Luồng nhận chứng từ bù thật chưa được triển khai.

## Quy tắc T015 đã được người dùng đồng ý

Ghi nhận 27/12/2026 theo cuộc trao đổi nhóm.

1. Chỉ tổng hợp giờ đã duyệt hoặc khóa. Giờ nháp và trả lại không được tính.
2. Tách giờ nội bộ và giờ tính phí.
3. Hiển thị riêng giờ đã chuyển Invoicing, giờ đang giữ chỗ và giờ còn có thể bàn giao.
4. Tách phút gốc, chênh lệch đã áp dụng, chênh lệch đang chờ và phút hiệu lực.
5. Chỉ người có quyền đúng doanh nghiệp và dự án được xem báo cáo.
6. Mô tả gửi khách phải có nguồn, được duyệt và được phép xuất. Không dùng ghi chú nội bộ thay thế. API tổng hợp hiện chỉ trả số liệu.
