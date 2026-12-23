# TSH-AI-01 · Gán nhãn gợi ý công việc

**Bản nháp 0.1 · TV4 chuẩn bị.** Xem [manifest](dataset_manifest.json) và [protocol](../../experiment_protocol.md). Chưa có quyền thu thập được xác nhận. Chỉ ghi mã giả danh và tham chiếu nội bộ trong dữ liệu được phép xử lý. Không lưu dữ liệu gốc vào Git.

## Đơn vị và thời điểm

Mỗi dòng là một cặp `context_id` và `task_ref` thuộc dự án và phân công cụ thể. Lưu phiên bản phân công qua `assignment_ref`. Cố định `as_of` ở lúc yêu cầu gợi ý, chỉ sử dụng ghi chú hiện có và lịch sử trước thời điểm này của chính người dùng. Dùng bản nộp đã được xác nhận sau đó làm căn cứ chấm. Ghi hạn quan sát vào `label_horizon` trước khi lấy mẫu.

1. Kiểm tra doanh nghiệp, quyền và thời hạn phân công ở thời điểm yêu cầu. Loại task không được phép khỏi tập ứng viên, ghi lý do trong thống kê loại trừ. Bản ghi bị khóa phải dừng ở kiểm tra nghiệp vụ.
2. So ghi chú với công việc thực sự được chọn khi nộp và bằng chứng nguồn. Không dùng điểm mô hình làm nhãn.
3. Gán nhãn theo bảng. Lưu mã đánh giá vào `review_ref`. Nếu phiên bản nguồn thay đổi, chuyển cho người rà soát.
4. Chỉ đánh dấu `no_match=true` ở cấp ngữ cảnh khi đã xác minh không có task phù hợp trong tập hợp lệ. Nếu chưa đủ bằng chứng, để `null`. Các dòng cùng ngữ cảnh phải nhất quán.

| Nhãn | Khi sử dụng | Ca minh họa giả |
|---|---|---|
| `positive` | Task hợp lệ có căn cứ xác nhận khi nộp | Công việc sửa giỏ hàng của dự án A trùng nội dung đã nộp. |
| `negative` | Được phép xem và có bằng chứng không phù hợp | Một nhiệm vụ kiểm kho khác hẳn công việc sửa giỏ hàng. |
| `negative` với `hard_negative=true` | Mẫu âm dễ nhầm do tên gần giống hoặc khác dự án | Cùng tên sửa giỏ hàng ở dự án B, có quyền nhưng đã xác minh sai dự án. |
| `unknown` | Thiếu căn cứ, chưa nộp, hoặc chỉ biết người dùng không chọn | Ghi chú chung chung về sửa lỗi, không có hồ sơ xác nhận. Tách khỏi cặp đã gán nhãn dùng chấm điểm. |

## Rà soát G1

- Chốt tập ứng viên thực tế cho từng ngữ cảnh. Có người dùng mới, không khớp, ghi chú thiếu, việc nội bộ, task cùng tên và trường hợp kết hợp hết hạn với trùng tên. Thử từ chối với kỳ khóa riêng.
- Đếm riêng ngữ cảnh, ứng viên duy nhất, cặp có nhãn và số âm khó chia tổng mẫu âm. Không tính task hết quyền là mẫu âm khó. Kiểm tra sàn ở `requirements`.
- Hai người gán độc lập tối thiểu 20% mẫu kiểm tra. Tỷ lệ đồng thuận bằng số nhãn trùng chia số nhãn được hai người chấm trước phân xử. Ghi riêng bất đồng về độ khó và no-match. Người thứ ba rà lại nguồn, lưu quyết định và ký xác nhận test.
- Giữ một ngữ cảnh và biến thể trong cùng tập, tách theo thời gian người dùng và phiên. Kiểm tra không đưa lựa chọn khi nộp vào đặc trưng. Ghi thống kê, hash và kết quả rà soát thật vào manifest trước khi đề nghị duyệt.
