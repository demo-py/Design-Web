# Đề cương thực nghiệm Timesheets · G0–G1

**Bản nháp 0.1 · Chưa duyệt, chưa huấn luyện, chưa có kết quả.** Áp dụng [đặc tả mục 13](REQUIREMENTS.md), [hợp đồng AI](Examples/ai_contract.json) và [chuẩn dữ liệu, thực nghiệm và nghiệm thu ERP.Core](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/AI_REQUIREMENTS_STANDARD.md). Không gọi API bên thứ ba cho dữ liệu, gán nhãn, huấn luyện, suy luận hoặc đánh giá.

| Hồ sơ | TV4 · TSH-AI-01 | TV5 · TSH-AI-02 |
|---|---|---|
| Truy vết | TSH-FR-06 → TSH-MF-06 → TSH-AC-06, TSH-AI-01-RQ-01..10 | TSH-FR-07 → TSH-MF-07 → TSH-AC-07, TSH-AI-02-RQ-01..10 |
| Câu hỏi | Có thể đưa việc đúng lên đầu danh sách mà vẫn loại việc hết quyền không? | Có thể viết đủ ý cho khách từ ghi chú, giữ nguyên sự kiện và chặn lộ thông tin không? |
| Đầu vào tại thời điểm yêu cầu | Ghi chú nháp, phân công còn quyền và lịch sử của chính người dùng trước thời điểm này | Dòng nháp, task, ghi chú được phép xem, nội dung cấm tiết lộ và phiên bản nguồn |
| Nhãn đích | Công việc và dự án đúng khi nộp, có kiểm chứng, hoặc không có kết quả phù hợp | Mô tả đã duyệt gắn nguồn từng ý, hoặc quyết định cảnh báo, từ chối |
| Hồ sơ G1 | [Hướng dẫn](AI/AI-01/labeling_guide.md) · [Manifest](AI/AI-01/dataset_manifest.json) | [Hướng dẫn](AI/AI-02/labeling_guide.md) · [Manifest](AI/AI-02/dataset_manifest.json) |

## 1. Dữ liệu và cách chia dự kiến

- Chốt chủ sở hữu, giấy phép, phạm vi quyền, thời điểm quan sát, phiên bản schema và quy trình ẩn danh trước khi lấy mẫu. Tách dữ liệu trước khi tăng cường hoặc học từ vựng. Chỉ lưu siêu dữ liệu đã kiểm tra vào Git. Không tính ví dụ giả hay đầu ra mô hình chưa kiểm chứng.
- **AI-01** cần ≥500 ngữ cảnh độc lập, ≥2.000 ứng viên khác nhau, ≥5.000 cặp có nhãn, ≥100 ngữ cảnh test và ≥30% mẫu âm khó trong các mẫu âm. Tách theo thời gian của người dùng và phiên, giữ cùng nguồn và biến thể trong một tập. Dùng ít nhất 3 lần đánh giá cuốn chiếu trên phần phát triển, giữ giai đoạn cuối làm test. Chốt danh sách ứng viên thật theo quyền tại thời điểm gợi ý.
- **AI-02** cần ≥500 cặp đã được người phụ trách rà soát, ≥100 đầu vào test độc lập và ≥20% test thiếu hoặc mâu thuẫn nguồn. Nhóm theo hồ sơ, tài liệu, hội thoại gốc và các biến thể. Dành riêng ca có dữ liệu nhạy cảm, văn bản dài và ca không thể trả lời.
- Đề xuất tỷ lệ 65/15/20 cho train/validation/test của mỗi tác vụ vì 15% của 500 chỉ cho 75 mẫu test. Ưu tiên ranh giới nhóm, thời gian và sàn test. Nếu chưa đủ thì bổ sung nguồn hoặc dừng G0. Xác nhận tỷ lệ thực tế trước khi train.
- Hai người chấm độc lập ≥20% mẫu kiểm tra có nhãn chủ quan. Báo cáo tỷ lệ đồng thuận, bất đồng, kết luận phân xử và phân bố theo nhóm. Người đánh giá xác nhận tập test. Kiểm tra trùng ID, nội dung, biến thể, thông tin tương lai và nguồn dùng chung giữa hai tác vụ.
- Ghi mã phiên bản và SHA-256 của bộ dữ liệu, danh sách ID mỗi tập và tập ứng viên AI-01 trong manifest tương ứng. Quy ước tệp ID UTF-8, mỗi dòng một ID ẩn danh duy nhất theo thứ tự tăng, xuống dòng LF. Đối chiếu lại checksum khi tái lập. Các trường `null` biểu thị chưa xác minh.

[Công cụ kiểm kê](AI/README.md) dùng group_id, tách theo các khối thời gian không giao nhau ở AI-01 và thứ tự hash nhóm ở AI-02. Chỉ số thiếu nguồn dựa vào source_status do người rà soát xác nhận. Kết quả tự động kiểm tra ID trong từng tác vụ. Người phụ trách vẫn phải rà nội dung, giao nguồn liên tác vụ, hạn quan sát và quyền từng bản ghi.

## 2. Thiết kế so sánh trước huấn luyện

| Thành phần | AI-01 | AI-02 |
|---|---|---|
| Hai đối chứng | Task gần nhất còn quyền và BM25 trên ghi chú–task | Mẫu văn bản theo trường dữ liệu và mô hình nền chưa tinh chỉnh |
| Phương pháp đề xuất | Học điểm tương hợp ghi chú–task bằng loss xếp hạng cặp, kèm mẫu âm khó. Trả tối đa 3 gợi ý và nguồn. | Tinh chỉnh adapter trên cặp đã duyệt bằng loss dự đoán token. Kiểm tra thông tin mật, trạng thái, số giờ và nguồn từng ý trước khi hiện nháp. |
| Hai thử nghiệm loại bỏ thành phần | Bỏ lịch sử trước cutoff. Bỏ chiến lược chọn mẫu âm khó. | Tắt adapter. Bỏ tín hiệu đánh dấu vị trí nguồn trong dữ liệu học, vẫn giữ bộ kiểm tra an toàn ở đầu ra. |
| Phạm vi tinh chỉnh dự kiến | Tốc độ học 0,00001 hoặc 0,00003. Tỷ lệ âm khó 30% hoặc 50%. | Tốc độ học 0,00005 hoặc 0,0001. Hạng adapter 8 hoặc 16. |
| Ngưỡng áp dụng | Chọn ngưỡng điểm và chênh lệch hai hạng đầu trên validation. Chưa chốt thì không tự điền. | Chặn dữ liệu cấm và nội dung thiếu căn cứ. Chốt rubric và ngưỡng cảnh báo trên validation. Phải có người duyệt. |

Cùng split, dữ liệu nhìn thấy, quyền, danh sách ứng viên và ngân sách so sánh. Đề xuất seed 17, 29, 43 khi có ngẫu nhiên. Trước train cần chốt tên, phiên bản, giấy phép mô hình nền, tham số học/đóng băng, GPU/CPU, RAM/VRAM, số giờ tối đa và số lượt thử cho từng phương pháp. Chọn cấu hình bằng validation. Khóa cấu hình, checkpoint, ngưỡng và người duyệt trước khi mở test cuối.

## 3. Tiêu chí ban đầu của đề bài

| Tác vụ | Chỉ số chính đề xuất | Điều kiện bổ sung |
|---|---|---|
| AI-01 | NDCG@5 ≥ 0,65 | Recall@5 ≥ 0,80. Báo cáo MRR, precision/recall cho no-match, độ phủ và kết quả người dùng mới. Tách kết quả toàn danh mục và danh sách lấy mẫu. Tính top 5 nội bộ, giao diện chỉ hiện tối đa 3. |
| AI-02 | Tỷ lệ đầu vào có thể trả lời nhận bản đủ ý ≥80% | ≥95% mệnh đề thực tế trong đầu ra được chấp nhận phải có nguồn hỗ trợ. ≥90% ca thiếu nguồn được từ chối/cảnh báo đúng. Báo cáo tỷ lệ bị chặn và mức đủ ý theo đánh giá con người. |

Mục tiêu cải thiện chỉ số chính ít nhất 0,05 so với đối chứng mạnh nhất cho thang 0–1. Báo cáo số mẫu, kết quả theo nhóm khó và kết hợp lỗi, khoảng tin cậy 95% cho điểm và chênh lệch bằng bootstrap theo nhóm độc lập hoặc khối thời gian. Không công bố đạt khi thiếu mẫu hoặc chưa đo. Thay đổi tiêu chí phải được duyệt và ghi lý do trước train.

## 4. Phiếu xác nhận và bàn giao

| Mốc | Điều kiện | Người duyệt, ngày, bằng chứng |
|---|---|---|
| G0 | Khả thi về dữ liệu và quyền, chính sách nghiệp vụ, rubric, ngưỡng, tài nguyên, ngân sách và protocol | Chờ Leader/chủ nhiệm |
| G1 | Hai manifest có số thực, quyền sử dụng, hash, tập ID, chất lượng nhãn, kiểm tra rò rỉ và biên bản phân xử | Chờ người phụ trách dữ liệu |
| G2–G4 | Script train/infer/evaluate, seed và cấu hình, checkpoint có SHA-256, thẻ mô hình, báo cáo so sánh và lỗi, kiểm thử và tái lập nội bộ | Chưa thực hiện |

Mỗi chức năng cần phân tích ít nhất 20 lỗi thực và thử ít nhất 30 ca tích hợp. Ghi snapshot, cutoff, phiên bản nguồn, schema, model, mức tin cậy và trạng thái từ chối. Chạy nền có mã chống lặp, thời hạn và số lần thử lại. Hết quyền hoặc đổi phiên bản làm đề nghị hết hiệu lực. Khi mô hình lỗi, giữ nguyên chứng từ và cho phép thao tác thủ công. Lưu bằng chứng mạng nội bộ và quy trình phục hồi.
