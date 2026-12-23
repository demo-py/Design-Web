# TSH-AI-02 · Gán nhãn mô tả cho khách hàng

**Bản nháp 0.2 · TV5 chuẩn bị.** Xem [manifest](dataset_manifest.json) và [protocol](../../experiment_protocol.md). Phải có quyền sử dụng dữ liệu trước khi thu thập. Chỉ xử lý trong hệ thống nội bộ, lưu mã tham chiếu thay cho nội dung khách hàng trong hồ sơ Git.

## Đơn vị và quy trình

Ghi `source_status` cho từng đầu vào. Dùng `ok` khi đủ căn cứ nhất quán, `missing` khi thiếu căn cứ và `conflicting` khi có nguồn mâu thuẫn. Nếu cùng thiếu và mâu thuẫn, chọn conflicting để chỉ đếm một lần. Không suy ngược từ quyết định warn hoặc abstain. Xem [hướng dẫn kiểm kê](../README.md).

Một `input_id` liên kết dòng nháp, ghi chú và task ở thời điểm `as_of` với mô tả đã được người phụ trách duyệt hoặc quyết định cảnh báo, từ chối. Đặt hạn chờ xác nhận vào `label_horizon`. Không dùng câu trả lời đã duyệt làm đầu vào dự đoán.

1. Kiểm tra quyền, người nhận, phiên bản nguồn và danh sách cấm tiết lộ. Ẩn tên riêng, bí mật, liên kết nội bộ và dữ liệu ngoài phạm vi. Nếu không đủ quyền, loại khỏi tập và ghi lý do.
2. Tách ý bắt buộc có thể công bố vào `required_claim_ids`. Với mỗi ý thực tế, ghi `claim_id`, `source_ref` và khoảng ký tự Unicode `[start,end)` tính từ 0 trên bản nguồn đã ẩn danh, cố định phiên bản. Không dùng nội dung cấm làm dẫn chứng công khai.
3. So tên công việc, mốc, số giờ và trạng thái với nguồn. Không đổi “đang làm” thành “đã xong”. Chỉ lưu `comment_ref` nếu có văn bản được duyệt. Ghi kết quả kiểm tra lộ dữ liệu và `review_ref`.
4. Chấm quyết định theo bảng dưới. Không suy diễn khi thiếu căn cứ. Không cho phép tự gửi khách hoặc tự thay đổi bảng giờ.

| Quyết định | Tiêu chí | Ca minh họa giả |
|---|---|---|
| `answer` | Có đủ nguồn nhất quán, đủ ý và không tiết lộ thông tin cấm | Ghi chú nói đang kiểm tra giao diện, mô tả giữ nguyên trạng thái đang kiểm tra. |
| `warn` | Có phần mô tả được nhưng còn mâu thuẫn cần người kiểm tra | Hai nguồn ghi 2 và 3 giờ. Không chọn một số giờ để đưa vào mô tả. |
| `abstain` | Không còn căn cứ an toàn để viết | Không có ghi chú hoặc toàn bộ nội dung chỉ liên quan khách hàng khác. |
| `unknown` | Chưa được xác nhận hoặc đang phân xử | Chưa có người có thẩm quyền kết luận. Tách khỏi tập chuẩn. |

## Rà soát G1

- Chấm từng mệnh đề có nguồn hỗ trợ hay không. Bản đủ ý phải giữ mọi ý bắt buộc được phép công bố, không thêm chi tiết trái nguồn, không rò rỉ bí mật. Báo cáo riêng tỷ lệ ý được hỗ trợ, tỷ lệ đủ ý trên đầu vào có thể trả lời và tỷ lệ cảnh báo/từ chối đúng khi thiếu nguồn.
- Có ca thiếu ghi chú, dữ liệu dài, sai tên khách, trạng thái chưa xong, số giờ mâu thuẫn và ca kết hợp bí mật với nhầm khách. Ghi nhận mỗi đầu vào thiếu hoặc mâu thuẫn một lần khi tính tỷ lệ trong test. Không tính mẫu chưa duyệt vào sàn cặp đã rà soát.
- Hai người chấm độc lập tối thiểu 20% mẫu kiểm tra. Tính tỷ lệ trùng quyết định và tỷ lệ trùng đánh giá nguồn theo từng ý trước phân xử. Người thứ ba xem lại bằng chứng, lưu lý do phân xử và xác nhận tập test. Không dùng mô hình bên ngoài làm giám khảo.
- Giữ hồ sơ gốc, hội thoại, bản dịch và diễn đạt lại trong cùng `group_id` và cùng tập. Ghi số lượng, phân bố, hash, thống kê loại bỏ và biên bản kiểm tra rò rỉ trước khi đề nghị duyệt.
