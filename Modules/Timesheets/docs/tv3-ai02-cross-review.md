# TV3 · Rà soát chéo AI-02 · T025

**Phụ trách** Phan Trần Vi Vi (TV3). **Đối tượng** hồ sơ TV5 tại
[4246a7c](https://github.com/demo-py/Design-Web/commit/4246a7c).
**Kết quả T025** người dùng xác nhận TV3 đã rà soát chéo ngày 27/12/2026. Hồ sơ chuẩn bị có thể dùng để tiếp tục rà soát; còn các điểm cần làm rõ trước khi chốt G0/G1.

## Kết quả đối chiếu

| Hạng mục | Nhận xét của lượt rà soát này | Việc cần TV5 bổ sung |
| --- | --- | --- |
| T021 · Nguồn | TweetSumm và nguồn tweet là ứng viên. E2E thuộc miền nhà hàng nên không tính vào cặp chuẩn. Báo cáo nêu 650 hội thoại và hai SHA-256. | Đối chiếu số bản ghi CSV bằng trình đọc CSV và hash trên kho riêng; xác minh quyền từng nguồn và phạm vi tệp LICENSE. Chưa truy cập được kho D: của TV5. |
| T022 · Thực nghiệm | Có hai baseline, hai ablation và ngưỡng đánh giá. | Làm rõ cách thực hiện ablation trong môi trường thử riêng, giữ bộ chặn tiết lộ khi vận hành. Lưu tham chiếu quyết định G0 và người duyệt. |
| T023 · Nhãn | Hướng dẫn có trạng thái nguồn, quyết định, nhóm và yêu cầu ẩn danh. | Dùng trường `claim_spans` đúng schema khi xuất dữ liệu. Rà soát thủ công từng mẫu. |
| T024 · G1 | Báo cáo nêu 0 cặp đã duyệt, 0 đầu vào test. | Chuẩn bị tối thiểu 500 cặp đã duyệt, 100 đầu vào test độc lập và ≥20% test thiếu hoặc mâu thuẫn nguồn. Chấm đôi ≥20% test, kiểm tra trùng nhóm và nguồn chung với AI-01. |
| T025 · Hồ sơ | Manifest mới ở gốc repo; manifest trong module còn chờ. Bản ở gốc ghi G0 approved nhưng `decision_ref` trống. Hai báo cáo lặp nội dung và còn dấu trích dẫn dạng `[cite: ...]`. | Hợp nhất vào manifest trong module sau khi có quyết định có thể truy vết. Gộp báo cáo và bỏ dấu trích dẫn thừa. |

## Phạm vi xác minh

Đã đọc tài liệu và chạy 8 kiểm thử Python của nhánh TV5 trong lượt rà soát có AI hỗ trợ. Người dùng xác nhận Vi Vi đã xác nhận T025 trong cuộc trao đổi ngày 27/12/2026. Kết quả công cụ chưa xác minh được dữ liệu thô và giấy phép. Liên kết biên bản rà soát hoặc quyết định G0 chưa có trong hồ sơ. Xác nhận T025 ở phạm vi rà soát tài liệu; các nhận xét còn mở trong bảng vẫn cần xử lý trước khi chốt G0/G1.
