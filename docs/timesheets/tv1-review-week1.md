# Rà soát tuần 1 của TV1

Số liệu 11/11 TV3 trong báo cáo này thuộc mốc rà soát trước. Bản `9880a3a` đạt 58/58 trên SQLite, MySQL và PostgreSQL. Xem [kết quả kiểm thử mới](../../Modules/Timesheets/docs/docker-smoke.md). Phạm vi xác nhận nguồn và G0/G1 giữ nguyên trạng thái chờ.

Đối chiếu bản main fb2a7e3 và hồ sơ T005/T007 ở nhánh feat/timesheets-t005-t007-verification ngày 27/12/2026. Đây là rà soát nội bộ trên mã và dữ liệu thử.

T001–T025 là mã phân công của nhóm. Mã yêu cầu chính thức tương ứng được liệt kê trong [báo cáo thành viên](../../markdown.md). Một đầu việc có thể đối chiếu nhiều mã của thầy.

## T005

Phạm vi đối chiếu gồm TSH-RQ-CORE-01 đến TSH-RQ-CORE-05, TSH-AI-01-RQ-04, TSH-AI-01-RQ-08, TSH-AI-02-RQ-04 và TSH-AI-02-RQ-08.

Đã ghi nhận 8 lựa chọn người dùng đồng ý và phản hồi TV5 cho mục 8 theo lời người dùng. [Hồ sơ](T005-decisions.md) giữ riêng những xác nhận còn thiếu. Chưa có xác nhận của các chủ nguồn hoặc phê duyệt đầy đủ kế hoạch AI tại G0.

Kiểm thử hồ sơ đạt 29/29 cùng bộ thử Python hiện có. Lệnh audit_t005.py --require-approved trả mã 2 vì các dòng xác nhận và G0 còn chờ. G1 được theo dõi riêng.

## T007

Phạm vi đối chiếu gồm TSH-MF-01, TSH-MF-03, TSH-MF-05 và TSH-RQ-CORE-01, TSH-RQ-CORE-03, TSH-RQ-CORE-05.

Đã đối chiếu [hợp đồng](../../Modules/Timesheets/docs/integrations.md) với đặc tả nguồn và bảng hiện có.

| Nguồn | Đối chiếu nội bộ | Còn cần xác nhận |
| --- | --- | --- |
| Employees | Ánh xạ nhân viên, tài khoản và doanh nghiệp được mô tả. | Khóa duy nhất, ngày nghỉ và thu hồi quyền. |
| Project | Phân công, phiên bản và quyền quản lý được mô tả. | Khóa nguồn ổn định, quyền theo thời hạn và sự kiện thật. |
| Planning | Có đề xuất so lịch công bố theo múi giờ và ca qua ngày. | Nguồn lịch, nghỉ phép và cách xử lý ngoài lịch. |

Công cụ hợp đồng chạy ngoại tuyến và bộ mô phỏng Laravel đạt 26/26 trên ba hệ DB. TV2 đã xác nhận theo thông tin nhóm, TV1 chốt hoàn thành rà soát T007 tuần 1. Tích hợp với ba chủ nguồn còn chờ phiên bản hợp đồng, người xác nhận, ngày và bằng chứng kiểm thử thật.

## T011–T015

| Mã nhóm | Mã yêu cầu đối chiếu | Kết quả rà soát TV1 | Còn thiếu |
| --- | --- | --- | --- |
| T011 | TSH-MF-04 / TSH-RQ-CORE-04 | Quy trình điều chỉnh khớp lựa chọn mục 5 của T005. Giữ bản gốc và chờ đối soát khi đã xuất hóa đơn. | Xác nhận cách phát hành và lưu chứng từ bù. |
| T012 | TSH-MF-05 / TSH-RQ-CORE-05 | Hợp đồng đề xuất có mã yêu cầu, phiên bản đơn giá và xử lý gửi lặp. | Bên Invoicing xác nhận hợp đồng và phản hồi thật. |
| T013 | TSH-RQ-CORE-04 / TSH-AC-04 | Các ca thử điều chỉnh và giữ bản gốc đạt. | Kiểm chứng luồng ứng dụng và đối soát thật. |
| T014 | TSH-RQ-CORE-05 / TSH-AC-05 | Các ca thử lọc giờ nội bộ và chống gửi trùng đạt. | Kết nối, xác thực phản hồi Invoicing thật. |
| T015 | TSH-MF-05 / TSH-AC-05 | Báo cáo mẫu đúng 180 = 60 + 120 phút, 120 − 90 = 30 phút. Hàm tổng hợp đã qua ca thử. | TV5 rà soát quyền xuất và nội dung gửi khách; xác nhận nguồn đối soát. |

## G0/G1

| Mốc | AI-01 | AI-02 |
| --- | --- | --- |
| G0 | Chờ chốt nguồn, quyền, model, tài nguyên, đối chứng, ngưỡng và người duyệt với TV4. | Chờ chốt nguồn, quyền xuất, ẩn danh, model, tài nguyên, đối chứng và người chấm với TV5. |
| G1 | Chờ số liệu thật, 500 ngữ cảnh, 2.000 ứng viên, 5.000 cặp, 100 ngữ cảnh test, tỷ lệ âm khó và bằng chứng chống rò rỉ. | Chờ 500 cặp đã duyệt, 100 đầu vào test độc lập, ít nhất 20% test thiếu hoặc mâu thuẫn nguồn và bằng chứng chống rò rỉ. |

Đồng ý mục 8 của T005 chưa xác nhận dữ liệu hoặc cho phép huấn luyện. Cần manifest và bằng chứng rà soát chéo của hai TV.

## Kiểm thử trên bản rà soát

- Python 29/29 đạt, cổng T005 yêu cầu phê duyệt trả mã 2.
- Docker SQLite đạt 51/51 Timesheets, 19/19 phân quyền và 11/11 TV3.
- TV3 đạt 11/11 trên MySQL 8.4.13 và PostgreSQL 16.16. Dùng dữ liệu thử cách ly, chưa gọi Invoicing thật.
