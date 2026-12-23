# Kiểm kê trước G1 · T016–T025

TV4 quản lý AI-01 và TV5 quản lý AI-02. Hai người kiểm tra chéo. Chạy bằng Python 3.10 trở lên, chỉ dùng thư viện chuẩn, không gọi mạng. Hai chương trình dùng chung [prepare.py](prepare.py). Không lấy dữ liệu từ Tests, Examples hay màn hình demo.

## Hợp đồng đầu vào

1. Sau khi được cấp quyền, xuất dữ liệu đã ẩn danh ra kho riêng ngoài repo. JSONL UTF-8, mỗi dòng một object có đúng các trường trong `dataset.schema` của manifest tương ứng. ID là mã mờ ASCII tối đa 128 ký tự, phân biệt hoa thường. Không đưa email, văn bản nguồn hoặc tên thật vào ID. Thời gian `as_of` theo ISO 8601 với T và múi giờ. Mỗi dòng cần `review_ref`. Nhãn `unknown` chờ rà soát, bị loại khỏi mẫu sạch.
2. AI-01 dùng một cặp ngữ cảnh và ứng viên cho mỗi dòng. Ứng viên duy nhất theo (project_ref, task_ref). Các cặp cùng ngữ cảnh phải cùng người, mốc thời gian, nhóm, ghi chú và no_match. Chỉ âm mới có thể là âm khó. Đối chiếu quyền, danh mục đầy đủ, lịch sử trước cutoff và nhãn tương lai theo [hướng dẫn](AI-01/labeling_guide.md) trước khi xuất.
3. AI-02 dùng input_id duy nhất. `source_status` bắt buộc, nhận `ok`, `missing` hoặc `conflicting`. Người rà soát xác định tình trạng nguồn, độc lập với quyết định. Ca không có nguồn dùng mảng rỗng và missing. Mỗi ý dẫn chứng phải trỏ vào nguồn đã khai báo, khoảng Unicode nửa mở. answer cần comment_ref và đủ ý có nguồn. Mọi dòng phải có redaction_checked bằng true. Xem [hướng dẫn](AI-02/labeling_guide.md).
4. Gán cùng group_id cho phiên, hồ sơ gốc và mọi biến thể trước khi xuất. Chương trình từ chối trùng cặp, ID đầu vào, một nguồn thuộc nhiều nhóm, dấu thời gian sai hoặc ít hơn ba khối tách biệt. Không thể suy ra hai nội dung tương đương đã bị cấp mã khác nhau. TV4 và TV5 phải rà lại bản dịch, văn bản gần trùng, quyền thực, nguồn chung giữa hai tác vụ và khoảng ký tự trên tài liệu gốc.

## Chạy từ repo nhóm

Đặt biến môi trường TSH_AI01 và TSH_AI02 trỏ đến hai tệp riêng đã được phép dùng. Thay mã phiên bản theo lần xuất. Mặc định chỉ in thống kê, không ghi tệp.

```powershell
python -B Modules/Timesheets/Tests/test_prepare.py
python -B Modules/Timesheets/AI/AI-01/prepare_dataset.py "$env:TSH_AI01" --version v1
python -B Modules/Timesheets/AI/AI-02/prepare_dataset.py "$env:TSH_AI02" --version v1
```

Để lưu số liệu thật, điền thông tin `source` trong bản nháp, gồm mã chủ sở hữu, quyền, lý do truy cập, kỳ, ngày lấy, múi giờ, lưu giữ và biên bản ẩn danh. Sau đó chạy lại lệnh tương ứng với `--write`. Cờ này chỉ dùng khi đã kiểm tra nguồn thực. Công cụ không xác minh được chữ ký và không tự cấp quyền huấn luyện. Dữ liệu thay đổi cần phiên bản mới và không được tái dùng bằng chứng duyệt cũ.

- Mã thoát 0 khi đủ các ngưỡng số lượng. Mã 2 khi còn thiếu, xem below_minimum. Nếu có --write, vẫn ghi số đo thật với trạng thái insufficient. Mã 1 khi lỗi dữ liệu hoặc không thể chia an toàn, không thay manifest.
- AI-01 ghép các khoảng thời gian nhóm giao nhau rồi chia từ cũ đến mới theo UTC. AI-02 xếp nhóm theo SHA-256 của group_id. Mục tiêu 65/15/20 theo số ngữ cảnh hoặc đầu vào, ưu tiên không cắt nhóm và giữ đủ test khi có thể. Không đổi thứ tự theo nhãn để đạt sàn.
- Tính tỷ lệ âm khó trên tổng âm đã gán nhãn, null khi không có âm. AI-02 chỉ tính cặp có comment_ref vào reviewed_pairs. Chia số đầu vào test thiếu hoặc mâu thuẫn nguồn cho toàn bộ đầu vào test sạch, gồm cả ca từ chối không có mô tả. Cần kiểm tra thêm tính độc lập của các biến thể trước khi công nhận sàn.
- SHA-256 dữ liệu tính trên byte gốc. Hash tập ứng viên dùng danh sách project_ref, ký tự tab, task_ref. Mọi danh sách được loại trùng, sắp tăng, UTF-8 và LF cuối từng dòng. `.prepared/<sha256>/` giữ train.ids, validation.ids, test.ids và audit.json. Lọc dữ liệu sạch theo các ID này, không đưa nhãn unknown vào huấn luyện. Lưu tệp riêng ở kho nội bộ trước khi bàn giao.
- Manifest chỉ lưu thống kê và tham chiếu. Không đưa nguồn, danh sách ID hay phân xử riêng tư lên Git. Còn cần rà soát chéo hai tác vụ, đánh giá cuốn chiếu AI-01, chấm đôi, phân xử và ký G0/G1 theo [protocol](../experiment_protocol.md).
