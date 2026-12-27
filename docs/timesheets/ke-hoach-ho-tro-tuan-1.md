# Kế hoạch hỗ trợ hoàn thành tuần 1

## Mục tiêu và cách tính

Cả nhóm hướng tới 25/25 đầu việc có bằng chứng bàn giao. Giữ người phụ trách chính theo [phân công](../../markdown.md), bổ sung người hỗ trợ cho T005 và T016–T024. TV2 và TV3 đã chốt phần tuần 1 của mình, có thể hỗ trợ song song. Tiến độ chỉ tăng khi đầu việc tương ứng đủ bằng chứng.

Đối chiếu mục 13 của [đặc tả Timesheets](../../Modules/Timesheets/REQUIREMENTS.md) và [chuẩn AI của giảng viên](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/AI_REQUIREMENTS_STANDARD.md). G0 và G1 của mỗi tác vụ được xét riêng. Nếu thiếu nguồn được phép dùng, ghi rõ trở ngại và xin quyết định bằng văn bản trước khi huấn luyện.

## Phân công hỗ trợ

| Thành viên | Trách nhiệm chính | Sản phẩm cần bàn giao |
| --- | --- | --- |
| TV1 · Ngô Kha Tuấn Tú | T005, điều phối và tổng hợp G0/G1. Thu nhận quyết định về quyền dữ liệu, chính sách nghiệp vụ, ngân sách, model, ngưỡng và người duyệt. | Biên bản có người duyệt, ngày, phiên bản và liên kết bằng chứng; bảng tiến độ cập nhật. Quyết định của Leader/chủ nhiệm phải có căn cứ thực tế. |
| TV2 · Huỳnh Lục Hoài Bảo | Hỗ trợ TV4 ở T016, T017, T019. Kiểm tra ánh xạ ghi chú, người dùng, dự án, công việc và quyền tại thời điểm yêu cầu; hỗ trợ kiểm kê và kiểm tra rò rỉ. | Báo cáo nguồn được phép dùng, ánh xạ, thống kê và kết quả công cụ. Bàn giao để TV4 kiểm tra. |
| TV3 · Phan Trần Vi Vi | Hỗ trợ TV5 ở T021, T023, T024. Rà soát căn cứ từng ý của mô tả, ẩn danh, trường hợp thiếu hoặc mâu thuẫn và liên kết với luồng gửi khách. | Biên bản rà soát và số liệu mẫu đã duyệt. Chấm độc lập các mẫu mình chưa tạo; chuyển bất đồng cho người thứ ba. |
| TV4 · Nguyễn Tường Văn | Chủ trì T016–T020, AI-01. Phối hợp TV2 về nguồn và kiểm kê, TV5 rà soát chéo. | Manifest AI-01, hướng dẫn và nhãn có căn cứ, thống kê chia tập, đề cương và biên bản rà soát. |
| TV5 · Võ Hoàng Hải Yến | Chủ trì T021–T025, AI-02. Phối hợp TV3 về nguồn và nhãn, TV4 rà soát chéo. Rà soát AI-01 theo thỏa thuận với TV4. | Manifest AI-02, hướng dẫn và cặp dữ liệu đã duyệt, thống kê chia tập, đề cương và biên bản rà soát. |

## Việc theo mã

| Mã | Phụ trách / hỗ trợ | Điều kiện bàn giao |
| --- | --- | --- |
| T005 | TV1 / TV2–TV5 | Lưu 8 lựa chọn nghiệp vụ và các quyết định còn mở, người có thẩm quyền, ngày và bằng chứng G0. Tách G1 của từng AI. |
| T016 | TV4 / TV2 | Nêu nguồn ghi chú, lịch sử phân công và căn cứ quyền sử dụng AI-01. |
| T017 | TV4 / TV2, TV1 | Hoàn thiện manifest nguồn, thời điểm quan sát, tài nguyên, quyền và kế hoạch thực nghiệm AI-01. |
| T018 | TV4 / TV5 | Gán nhãn positive, negative, hard negative, unknown theo bằng chứng; giữ riêng trường hợp thiếu căn cứ. |
| T019 | TV4 / TV2 | Chạy kiểm kê AI-01, ghi hash, chia tập theo thời gian và nhóm, kiểm tra trùng và rò rỉ. |
| T020 | TV4 / TV5, TV1 | Hoàn thiện đề cương AI-01, đối chứng, ablation, ngưỡng, tài nguyên và rà soát chéo. |
| T021 | TV5 / TV3, TV1 | Xác minh nguồn ghi chú–mô tả, quyền dùng và phạm vi ẩn danh AI-02. |
| T022 | TV5 / TV3, TV1 | Hoàn thiện đề cương AI-02, hai baseline, hai ablation, tiêu chí và người duyệt. |
| T023 | TV5 / TV3 | Giữ hướng dẫn nhãn đã đạt, kiểm tra áp dụng với nguồn và ca khó. |
| T024 | TV5 / TV3, TV4 | Kiểm kê AI-02, chấm đôi độc lập, phân xử, chia tập và kiểm tra rò rỉ. |
| T025 | TV5 / TV4, TV3 | Lưu rà soát chéo và xử lý nhận xét. T025 đã có xác nhận rà soát tài liệu của TV3; rà soát G1 vẫn theo dõi riêng. |

## Thứ tự thực hiện

1. TV1 tập hợp quyết định G0 cùng TV4, TV5. Xác minh quyền, nguồn, ngân sách, tài nguyên, phương pháp và ngưỡng trước khi huấn luyện. TV2 và TV3 hỗ trợ rà soát hợp đồng dữ liệu.
2. TV4 và TV2 chuẩn bị AI-01 từ nguồn được phép dùng. Sàn gồm 500 ngữ cảnh độc lập, 2.000 ứng viên khác nhau, 5.000 cặp có nhãn, 100 ngữ cảnh test và ít nhất 30% mẫu âm khó trong tổng mẫu âm.
3. TV5 và TV3 chuẩn bị AI-02 từ nguồn được phép dùng. Sàn gồm 500 cặp đã duyệt, 100 đầu vào test độc lập và ít nhất 20% đầu vào test thiếu hoặc mâu thuẫn nguồn.
4. TV4 và TV5 rà soát chéo. Mỗi tác vụ cần hai người chấm độc lập ít nhất 20% mẫu kiểm thử có nhãn chủ quan. Người thứ ba phân xử bất đồng. Không để người tạo nhãn tự chấm lại như một người độc lập.
5. TV1 kiểm tra manifest, phiên bản, hash, phân bố, kết quả chia tập, kiểm tra rò rỉ và biên bản. Chỉ cập nhật 100% cho mã đã đạt tiêu chí. Nếu chưa đủ dữ liệu hoặc quyền, ghi số thực và phần còn thiếu.

## Lưu ý bàn giao

- Dữ liệu thật, danh sách ID và biên bản chứa thông tin riêng tư lưu ở kho được cấp quyền ngoài Git. Git chỉ lưu siêu dữ liệu và tham chiếu an toàn.
- TweetSumm hoặc dữ liệu công khai chỉ là nguồn ứng viên cho AI-02. Cần kiểm tra quyền và tính phù hợp với nghiệp vụ, tạo hoặc xác minh cặp ghi chú–mô tả đã duyệt.
- Công cụ kiểm kê không tự cấp quyền hay thay thế người rà soát. Không tạo nhãn giả để đủ số lượng. Thời gian hoàn thành phụ thuộc nguồn và người xác nhận.
- Xem [hướng dẫn kiểm kê](../../Modules/Timesheets/AI/README.md) và [đề cương thực nghiệm](../../Modules/Timesheets/experiment_protocol.md) để chạy công cụ và kiểm tra kết quả.
