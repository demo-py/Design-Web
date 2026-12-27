# Kế hoạch hỗ trợ tuần 1 và chuyển tiếp tuần 2

## Phạm vi

Theo [báo cáo phân công](../../markdown.md), tuần 1 tập trung bàn giao, rà soát 16 sản phẩm đã có bằng chứng. Đây là phân công tiếp nhận đề xuất. Thành viên cần xác nhận bàn giao trước khi ghi nhận 100% cá nhân. Chín mã còn mở chuyển sang tuần 2. Việc hoàn thành phạm vi tuần 1 không đồng nghĩa nghiệm thu toàn bộ Timesheets hoặc đạt G0/G1.

## Tuần 1 · 16 sản phẩm

| Thành viên | Mã tiếp nhận | Việc bàn giao |
| --- | --- | --- |
| TV1 · Ngô Kha Tuấn Tú | T001–T004 | Tổng hợp đặc tả, thiết kế dữ liệu, migration và bằng chứng phân quyền. |
| TV2 · Huỳnh Lục Hoài Bảo | T006–T008 | Bàn giao giao diện, rà soát hợp đồng nguồn và lưu giờ thủ công. |
| TV3 · Phan Trần Vi Vi | T011–T013 | Bàn giao quy tắc điều chỉnh, hợp đồng Invoicing và cấu trúc phiếu. |
| TV4 · Nguyễn Tường Văn | T009, T010, T023 | Bàn giao chính sách thời gian, ma trận kiểm thử và hướng dẫn nhãn AI-02. |
| TV5 · Võ Hoàng Hải Yến | T014, T015, T025 | Bàn giao cấu trúc tính phí, báo cáo và rà soát chéo tài liệu AI-02. |

Các tài liệu chi tiết nằm ở [T006](../../Modules/Timesheets/docs/t006-ui-flow.md), [T007](../../Modules/Timesheets/docs/t007-source-contract.md) và [T010](../../Modules/Timesheets/docs/t010-test-handover.md). T007 có cầu nối Timesheets đạt 24/24 với dữ liệu thử và bộ mô phỏng đạt 26/26. Kết nối nguồn thật còn chờ. T010 còn kịch bản timer chờ triển khai.

## Tuần 2 · 9 mã chuyển tiếp

| Phụ trách | Mã | Việc tiếp theo |
| --- | --- | --- |
| TV1 | T005 | Tổng hợp 8 lựa chọn nội bộ, thu thập quyết định còn mở và bằng chứng G0/G1 riêng cho từng AI. |
| TV4 | T016–T020 | Xác minh quyền nguồn AI-01, hoàn thiện manifest, gán nhãn, kiểm kê, chia tập và đề cương. |
| TV5 | T021, T022, T024 | Xác minh quyền nguồn AI-02, hoàn thiện đề cương, gán nhãn, kiểm kê và chia tập. |

TV2 theo dõi xác nhận hợp đồng, đầu gửi và kiểm thử kết nối thật với Employees, Project, Planning. TV2 hỗ trợ TV4 rà nguồn và quyền phân công. TV3 hỗ trợ TV5 rà căn cứ mô tả và trường hợp thiếu nguồn. TV4 và TV5 rà soát chéo. Ghi rõ người rà soát, ngày, phiên bản và nhận xét đã xử lý.

## Điều kiện kiểm tra dữ liệu

Đối chiếu [đặc tả Timesheets](../../Modules/Timesheets/REQUIREMENTS.md) và [chuẩn AI của giảng viên](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/AI_REQUIREMENTS_STANDARD.md).

- AI-01 cần 500 ngữ cảnh độc lập, 2.000 ứng viên khác nhau, 5.000 cặp có nhãn, 100 ngữ cảnh kiểm thử và ít nhất 30% mẫu âm khó trong tổng mẫu âm. Kiểm tra chia tập theo thời gian và nhóm.
- AI-02 cần 500 cặp đã duyệt, 100 đầu vào kiểm thử độc lập và ít nhất 20% đầu vào kiểm thử thiếu hoặc mâu thuẫn nguồn.
- Rà soát độc lập ít nhất 20% mẫu có nhãn chủ quan và ghi cách phân xử bất đồng. Xác minh quyền sử dụng, ẩn danh và kiểm tra rò rỉ trước khi chốt G1.
- Lưu dữ liệu nhạy cảm ở kho được cấp quyền ngoài Git. Manifest và công cụ kiểm kê chưa thay thế bằng chứng quyền sử dụng hay dữ liệu đạt sàn.

Xem [hướng dẫn dữ liệu](../../Modules/Timesheets/AI/README.md) và [đề cương thực nghiệm](../../Modules/Timesheets/experiment_protocol.md). Chỉ chốt G0/G1 khi có đủ bằng chứng theo từng tác vụ.
