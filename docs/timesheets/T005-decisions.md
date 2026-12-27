# T005 · Hồ sơ chốt nghiệp vụ Timesheets

**Trạng thái** người dùng đã đồng ý 8 phương án đề xuất ngày 27/12/2026 trong cuộc trao đổi với Codex. T005 còn mở cho các xác nhận nghiệp vụ và tích hợp được liệt kê bên dưới.

## Căn cứ

- [Đặc tả Timesheets](../../Modules/Timesheets/REQUIREMENTS.md), mục 5–8 và 12–13.
- [Quy tắc thiết kế tuần 1](../../Modules/Timesheets/CUSTOMIZATION.md) và [ERD](../../Modules/Timesheets/docs/erd.md).
- [T007 và T012 · Hợp đồng tích hợp](../../Modules/Timesheets/docs/integrations.md). T007 đã đối chiếu mã nền, ba chủ nguồn còn chờ xác nhận.
- [Quy trình điều chỉnh](../../Modules/Timesheets/docs/corrections.md), [báo cáo mẫu](../../Modules/Timesheets/docs/report-sample.md) và [đề cương AI](../../Modules/Timesheets/experiment_protocol.md).
- Kiểm thử Timesheets trong Docker cách ly đạt 51/51 và 19/19 với SQLite và dữ liệu giả. Kết quả này chưa xác nhận API liên phân hệ.

## 1. Các quyết định cần chốt tại G0

Các mã dưới đây lấy từ [đặc tả của thầy](../../Modules/Timesheets/REQUIREMENTS.md). T005 là mã công việc của nhóm. Các lựa chọn cụ thể là đề xuất triển khai, cần người có thẩm quyền xác nhận trước khi áp dụng nghiệp vụ thật.

### Ghi nhận lựa chọn của người dùng

Ngày 27/12/2026, người dùng trả lời “Tui đồng ý” với cả 8 phương án đã trình bày. Đây là xác nhận lựa chọn thiết kế của nhóm trong cuộc trao đổi với Codex. Các xác nhận nguồn và tích hợp vẫn theo mục 4.

| Mục | Mã yêu cầu | Phương án đã đồng ý |
| --- | --- | --- |
| 1 | TSH-RQ-CORE-01 | Chỉ ghi giờ cho việc được phân công, đúng doanh nghiệp và còn quyền. |
| 2 | TSH-RQ-CORE-01 / TSH-RQ-CORE-03 | Kỳ thứ Hai đến Chủ nhật theo múi giờ doanh nghiệp, tối đa 12 giờ/ngày. Ca qua đêm tính vào ngày bắt đầu. |
| 3 | TSH-RQ-CORE-02 | Chặn giờ trùng, cho phép giờ liền kề. Timer làm tròn lên bội 15 phút, mỗi người chỉ chạy một timer. |
| 4 | TSH-RQ-CORE-03 | Duyệt một cấp theo dự án. Quản lý không tự duyệt. Trả lại phải ghi lý do. |
| 5 | TSH-RQ-CORE-04 | Giờ đã duyệt hoặc xuất hóa đơn chỉ điều chỉnh bằng phiếu, giữ bản gốc. |
| 6 | TSH-RQ-CORE-05 | Chỉ bàn giao giờ tính phí đã duyệt. Gửi lặp không tính hai lần. Thiếu phản hồi thì chờ đối soát. |
| 7 | TSH-AI-01-RQ-04 / TSH-AI-01-RQ-08 | AI-01 gợi ý tối đa 3 công việc còn quyền, có nguồn. Người dùng tự nhập hoặc xác nhận thời lượng. |
| 8 | TSH-AI-02-RQ-04 / TSH-AI-02-RQ-08 | AI-02 sinh mô tả có nguồn, chặn thông tin mật và cần người có quyền duyệt trước khi gửi khách. |

Ngày 27/12/2026, người dùng báo TV5 (Võ Hoàng Hải Yến) đã đồng ý mục 8 về AI-02. Đây là phản hồi được người dùng thuật lại. Chưa có liên kết phản hồi trực tiếp hoặc bằng chứng G1; TV5 vẫn cần cung cấp hồ sơ dữ liệu và rà soát chéo theo mục 3.

| Mã | Lựa chọn đề xuất và căn cứ | Người chuẩn bị | Cần xác nhận |
| --- | --- | --- | --- |
| TSH-RQ-CORE-01 | Máy chủ chỉ cho ghi việc được phân công còn hiệu lực, đúng người và doanh nghiệp, phân biệt giờ tính phí và nội bộ. Chặn kỳ khóa và giờ trùng. Đề xuất tối đa 720 phút/ngày, ca qua ngày tính vào ngày bắt đầu. | TV2 | Employees và Project xác nhận ánh xạ tài khoản, quyền thu hồi. Chủ nghiệp vụ chốt múi giờ, giới hạn ngày và quyền mở kỳ. |
| TSH-RQ-CORE-02 | Timer dùng giờ máy chủ, dừng lặp chỉ tạo một bản nháp. Cho khoảng giờ liền kề. Đề xuất một timer đang chạy mỗi người và làm tròn lên 15 phút, người dùng xác nhận. | TV2 | TV1 và chủ nghiệp vụ chốt chính sách timer, làm tròn và xử lý mất mạng. |
| TSH-RQ-CORE-03 | Đề xuất kỳ thứ Hai–Chủ nhật và một cấp duyệt theo dự án. Cấm tự duyệt, kiểm tra quyền và phiên bản, trả lại phải có lý do. | TV1 | Chủ nghiệp vụ chốt kỳ, số cấp, quyền duyệt thay và sửa sau nộp. |
| TSH-RQ-CORE-04 | Giữ bản gốc đã duyệt hoặc xuất hóa đơn. Tạo phiếu điều chỉnh có lý do, liên kết phiên bản và chứng từ gốc. | TV3 | TV1 và Invoicing xác nhận cách phát hành chứng từ bù sau hóa đơn. |
| TSH-RQ-CORE-05 | Chỉ bàn giao giờ tính phí đã duyệt, có hợp đồng và phiên bản đơn giá. Gửi lại cùng mã, thiếu phản hồi giữ chờ đối soát. | TV3 | Invoicing xác nhận nguồn đơn giá, mã đối soát và xử lý lỗi một phần. |
| TSH-AI-01-RQ-04 | AI-01 gợi ý tối đa ba công việc còn quyền, có nguồn và từ chối khi thiếu căn cứ. Theo TSH-AI-01-RQ-08, chỉ điền project/task vào nháp sau xác nhận, kiểm tra quyền, phiên bản và nháp trùng. Người dùng tự nhập thời lượng. | TV4 | TV2 xác nhận đầu vào giao diện, chủ dữ liệu xác nhận quyền và nhãn. |
| TSH-AI-02-RQ-04 | AI-02 đề nghị mô tả có nguồn từng ý và cảnh báo thiếu chứng cứ, chặn dữ liệu nhạy cảm. Theo TSH-AI-02-RQ-08, người có quyền duyệt trước khi bàn giao, không tự thay đổi giờ hoặc trạng thái. | TV5 | TV3 xác nhận điểm nhận mô tả, chủ dữ liệu xác nhận quyền xuất cho khách. |

### Nội dung cần khóa trước huấn luyện

| Hạng mục | AI-01 · TV4 | AI-02 · TV5 |
| --- | --- | --- |
| Nguồn và nhãn | Ghi chú, phân công còn quyền và lịch sử trước thời điểm dự đoán. Nhãn là công việc được chọn khi nộp và kiểm chứng. | Cặp ghi chú–mô tả đã duyệt, nguồn từng ý và nhãn thiếu hoặc mâu thuẫn. |
| Đối chứng | BM25 và công việc dùng gần nhất còn quyền. | Mẫu theo trường và mô hình nền chưa tinh chỉnh. |
| Chia tập | Theo thời gian và nhóm nguồn, giữ giai đoạn cuối cho test. | Theo nhóm hồ sơ và tài liệu gốc, giữ biến thể cùng tập. |
| Chỉ số đề xuất | NDCG@5 ≥ 0,65, Recall@5 ≥ 0,80. | Đủ ý trên ≥80% đầu vào có thể trả lời, ≥95% mệnh đề được nguồn hỗ trợ, ≥90% ca thiếu nguồn được cảnh báo hoặc từ chối đúng. |
| Quyết định còn thiếu | Chủ nguồn, quyền sử dụng, model và giấy phép, phần cứng, ngân sách, người chấm và ngưỡng từ chối. | Chủ nguồn, quyền sử dụng và ẩn danh, model và giấy phép, phần cứng, ngân sách, rubric và người duyệt. |

TV4 và TV5 đối chiếu [đề cương](../../Modules/Timesheets/experiment_protocol.md), ghi cấu hình, ngân sách, giới hạn tài nguyên và người duyệt tại G0. G1 cần số liệu, quyền, hash, tập ID và kiểm tra rò rỉ thực tế theo từng manifest. Chưa có các bằng chứng này.

### Rà soát nội bộ với main ngày 27/12/2026

Đối chiếu bản main fb2a7e3 với 8 lựa chọn ở trên. Kết quả kiểm tra kỹ thuật không thay thế xác nhận của chủ nguồn.

| Mục | Kết quả rà soát |
| --- | --- |
| 1 | DraftEntries kiểm tra phân công, kỳ và giờ trùng trên dữ liệu thử. Còn thiếu ánh xạ và thu hồi quyền từ Employees/Project thật. |
| 2 | TimePolicy có kỳ thứ Hai–Chủ nhật và trần 720 phút. Múi giờ theo doanh nghiệp và quyền mở kỳ cần xác nhận với chủ nguồn. |
| 3 | Có phép làm tròn trong TimePolicy và kiểm tra giờ trùng khi ghi. Luồng timer chạy/dừng và đồng bộ nhiều tab chưa được nghiệm thu xuyên suốt. |
| 4 | Có tuyến duyệt từng dòng kiểm tra quyền và phiên bản. Luồng nộp, trả lại và duyệt thay còn cần kiểm chứng theo chính sách đã chọn. |
| 5 | Dịch vụ TV3 giữ bản gốc và tạo phiếu điều chỉnh. Phiếu sau hóa đơn còn chờ đối soát chứng từ bù thật. |
| 6 | Dịch vụ TV3 kiểm tra giờ tính phí và gửi lặp trên cơ sở dữ liệu thử. Hợp đồng và phản hồi Invoicing thật còn chờ xác nhận. |
| 7 | TV4 có hướng dẫn và công cụ kiểm kê. Chưa có mô hình hoặc dữ liệu được duyệt để xác nhận gợi ý trên dữ liệu thật. |
| 8 | TV5 được báo đã đồng ý lựa chọn thiết kế. Chưa có bằng chứng mô hình hoặc dữ liệu AI-02 đạt G1 và kiểm tra quyền xuất thực tế. |

Chạy lại Docker SQLite đạt 51/51 kiểm tra Timesheets, 19/19 kiểm tra quyền và 11/11 kiểm tra TV3. Nhánh hồ sơ có 29/29 kiểm thử Python đạt. TV1 có thể ghi nhận 8 lựa chọn nội bộ đã đồng ý; cần TV2 theo dõi T007, TV3 theo dõi Invoicing và TV4–TV5 bổ sung hồ sơ G0/G1. Chưa đánh dấu G0/G1 hoặc T005 đạt toàn bộ khi các xác nhận ở mục 4 còn thiếu.

Số 11/11 ở trên thuộc mốc rà soát trước. Bản `9880a3a` đạt 58/58 kiểm tra TV3 trên SQLite, MySQL và PostgreSQL. Lệnh yêu cầu phê duyệt T005 vẫn trả mã 2 do còn các mục chờ xác nhận.

## 2. Ma trận nghiệm thu để TV1 điều phối

| Luồng | Phụ trách | Ca kiểm tra và kết quả mong đợi | Bằng chứng hiện có |
| --- | --- | --- | --- |
| TSH-MF-01 | TV2 | Lưu 09:00–10:00; chặn 09:59–10:45; nhận 10:00–10:45. Tổng 105 phút. | [Bộ thử](../../Modules/Timesheets/Tests/test-matrix.md) có ca dữ liệu giả. Cần xác nhận nguồn phân công thật. |
| TSH-MF-02 | TV2 | Hai tab dừng cùng timer chỉ tạo một dòng sau xác nhận. | Có quy tắc và ràng buộc lưu. Luồng timer xuyên suốt còn thiếu. |
| TSH-MF-03 | TV1 | Nộp 2 giờ và 1 giờ, duyệt 2 giờ, trả 1 giờ có lý do. Chặn tự duyệt và bản cũ. | Có kiểm thử quyền duyệt với hồ sơ tạo sẵn. Luồng nộp và trả lại còn thiếu. |
| TSH-MF-04 | TV3 | Điều chỉnh 8 giờ đã xuất hóa đơn xuống 6 giờ, truy lại bản gốc và chứng từ bù. | Có thiết kế và bảng lưu. Chờ xác nhận Invoicing và luồng xử lý. |
| TSH-MF-05 | TV3 | Chuyển 2 giờ tính phí, giữ 1 giờ nội bộ. Gửi lại không tăng giờ, thiếu phản hồi giữ chờ. | Có thiết kế hợp đồng. Chưa xác minh bàn giao thật. |
| TSH-MF-06 | TV4 | Hai việc trùng tên, một việc hết quyền. Chỉ gợi ý việc còn quyền hoặc từ chối khi thiếu căn cứ. | Có hướng dẫn nhãn và công cụ dữ liệu. Chưa có mô hình đạt đánh giá. |
| TSH-MF-07 | TV5 | Nguồn có thông tin mật và việc đang làm. Mô tả có dẫn nguồn, không lộ bí mật, không khẳng định đã xong. | Có hướng dẫn nhãn và công cụ dữ liệu. Chưa có mô hình đạt đánh giá. |

## 3. G0 và G1 cho hai chức năng AI

TV4 và TV5 chuẩn bị riêng từng bộ dữ liệu. TV1 tổng hợp tính khả thi và quyền sử dụng trước huấn luyện.

| Mốc | AI-01 | AI-02 |
| --- | --- | --- |
| G0 | Chốt nguồn ghi chú, phân công, thời điểm quan sát, nhãn, đối chứng BM25 và việc gần nhất. | Chốt nguồn cặp ghi chú–mô tả đã duyệt, người chấm, ẩn danh, đối chứng mẫu văn bản và mô hình nền. |
| G0 | Chốt model nền, giấy phép, máy, ngân sách, split, metric và ngưỡng theo đề cương. | Chốt model nền, giấy phép, máy, ngân sách, split, metric và ngưỡng theo đề cương. |
| G1 | Tối thiểu 500 ngữ cảnh, 2.000 ứng viên, 5.000 cặp có nhãn, 100 ngữ cảnh test, 30% mẫu âm khó trong mẫu âm. | Tối thiểu 500 cặp đã duyệt, 100 đầu vào test độc lập, 20% test thiếu hoặc mâu thuẫn nguồn. |
| G1 | Xác nhận quyền, manifest, hash, ID từng tập, kiểm tra rò rỉ và chấm đôi theo đề cương. | Xác nhận quyền, manifest, hash, ID từng tập, kiểm tra rò rỉ và chấm đôi theo đề cương. |
| Hiện trạng | Chờ G0/G1, manifest còn draft. | Chờ G0/G1, manifest còn draft. |

Ngưỡng và phương pháp đánh giá chi tiết theo [đề cương](../../Modules/Timesheets/experiment_protocol.md) và [chuẩn AI của thầy](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/AI_REQUIREMENTS_STANDARD.md). Chưa mở huấn luyện khi nguồn, quyền hoặc giao thức chưa được duyệt. Dữ liệu giả chỉ phục vụ kiểm thử phần mềm.

## 4. Biên bản xác nhận

TV1 điều phối việc xác nhận với TV2–TV5 và người có thẩm quyền của các nguồn. Bảng dưới theo dõi xác nhận nghiệp vụ và tích hợp còn cần bổ sung sau lựa chọn thiết kế ở mục 1. Ghi người duyệt, ngày và bằng chứng khi có. Các mục G0 cần được chốt trước khi huấn luyện và triển khai chính sách thật.

| Quyết định | Kết luận thực tế | Người duyệt | Ngày | Bằng chứng |
| --- | --- | --- | --- | --- |
| TSH-RQ-CORE-01 | Chờ xác nhận | Chưa có | Chưa có | Chưa có |
| TSH-RQ-CORE-02 | Chờ xác nhận | Chưa có | Chưa có | Chưa có |
| TSH-RQ-CORE-03 | Chờ xác nhận | Chưa có | Chưa có | Chưa có |
| TSH-RQ-CORE-04 | Chờ xác nhận | Chưa có | Chưa có | Chưa có |
| TSH-RQ-CORE-05 | Chờ xác nhận | Chưa có | Chưa có | Chưa có |
| TSH-AI-01-RQ-04 | Chờ xác nhận | Chưa có | Chưa có | Chưa có |
| TSH-AI-02-RQ-04 | Chờ xác nhận | Chưa có | Chưa có | Chưa có |
| G0 AI-01 | Chờ xác nhận | Chưa có | Chưa có | Chưa có |
| G0 AI-02 | Chờ xác nhận | Chưa có | Chưa có | Chưa có |
| G1 AI-01 | Chờ hồ sơ dữ liệu thật | Chưa có | Chưa có | Chưa có |
| G1 AI-02 | Chờ hồ sơ dữ liệu thật | Chưa có | Chưa có | Chưa có |

Nếu các phân hệ chưa có API, TV1 đề nghị thầy xác nhận phạm vi dùng hợp đồng đề xuất và dữ liệu thử, người phụ trách cùng thời điểm kiểm tra lại. Ghi riêng mục được chấp thuận và mục còn chờ. Chỉ chuyển T005 sang đạt khi có quyết định và bằng chứng xác nhận thực tế.

## 5. Công việc sau buổi rà soát

| Người phụ trách | Việc cần làm | Mốc đề xuất |
| --- | --- | --- |
| TV1 | Chủ trì chốt các mã yêu cầu ở mục 1, lưu biên bản, tổng hợp G0 và giao người xử lý từng mục chưa chốt. | Trước khi triển khai chính sách liên quan |
| TV2 | Lấy xác nhận Employees, Project, Planning theo phiếu T007. Bàn giao kết quả thử cho TV1. | Trước khi nối dữ liệu thật |
| TV3 | Xác nhận điều chỉnh, đơn giá và đối soát với Invoicing; đối chiếu mẫu báo cáo. | Trước khi bàn giao tính phí |
| TV4 | Chốt quyền nguồn, nhãn, tài nguyên, đối chứng và manifest AI-01 với TV5 rà soát. | G0 và G1 trước huấn luyện |
| TV5 | Chốt quyền xuất, ẩn danh, người chấm và manifest AI-02 với TV4 rà soát. | G0 và G1 trước huấn luyện |

Các mốc trên là đề xuất. TV1 ghi ngày cam kết và người nhận việc sau khi nhóm xác nhận.

## 6. Kiểm tra hồ sơ

Từ gốc repo, chạy:

~~~powershell
python -B Modules/Timesheets/Tests/audit_t005.py
python -B -m unittest discover -s Modules/Timesheets/Tests -p test_t005_record.py
python -B Modules/Timesheets/Tests/audit_t005.py --require-approved
~~~

Lệnh cuối trả mã 2 nếu các mã yêu cầu ở mục 1 hoặc G0 còn chờ. G1 theo dõi riêng. Công cụ kiểm tra tính đầy đủ của trường và ngày, không xác thực chữ ký hoặc quyền của người duyệt. TV1 cần kiểm tra bằng chứng gốc.
