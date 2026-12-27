# Nhật ký sử dụng AI

Tài liệu ghi lại các lần dùng AI để hỗ trợ dự án Design-Web. Khi sử dụng AI, người thực hiện ghi mục đích, phần được hỗ trợ và cách kiểm tra kết quả.

## Các lần hỗ trợ

| Phạm vi | Hỗ trợ của AI | Kiểm tra |
| --- | --- | --- |
| Cấu trúc dự án | Chuyển cách tổ chức Timesheets thành các thư mục HTML, CSS và JavaScript cho môn Web Design. | Đối chiếu đường dẫn trong bản xuất Git. |
| Bản demo ghi giờ | Hỗ trợ viết giao diện, logic kiểm tra trùng giờ và tính tổng thời lượng. | Chạy 11 ca kiểm thử logic và thử thao tác trên Edge ở các chiều rộng 320–1280 px. |
| Tài liệu | Hỗ trợ viết README, mô tả luồng Timesheets và cây thư mục. | Đối chiếu với đặc tả tham khảo và các tệp trong repo. |
| TSH-MF-01 tuần 1 | Hỗ trợ thiết kế bảng, giao diện Blade, kiểm tra quyền, ghi nháp theo giao dịch và viết ca thử. | Kiểm tra bằng Laravel với SQLite, Chrome ở 320, 390 và 1280 px qua bộ thử cục bộ. Chờ kiểm tra đồng thời, dữ liệu phân công thật và ba hệ quản trị đích. |
| TSH Tuần 1 · Hợp nhất và G0–G1 | AI hỗ trợ đối chiếu nguồn, chuẩn hóa controller, soạn 12 quy tắc, protocol và hồ sơ nhãn cho hai tác vụ. | Đối chiếu 6 tệp mẫu bằng SHA-256, chạy 27 kiểm tra SQLite và kiểm tra 10 route. Chưa có dữ liệu huấn luyện hoặc phê duyệt G0–G1. |
| TSH Tuần 1 · T002–T025 | AI hỗ trợ đặc tả, ERD, 6 migration, kiểm soát giờ và quyền, fixture, bộ thử và công cụ kiểm kê. | 43 + 19 kiểm tra Laravel trên SQLite, 8 kiểm thử Python. SQL Server LocalDB chạy DDL hai chiều. MySQL và PostgreSQL mới sinh SQL. Không điền số liệu AI giả, cần chủ dữ liệu và nhóm rà soát. |
| TSH Tuần 1 · T001 | AI hỗ trợ dựng môi trường Compose biệt lập, kiểm tra kết nối PDO, đăng nhập HTTP và cập nhật báo cáo. | [Bằng chứng](Modules/Timesheets/docs/docker-smoke.md) gồm 43 + 19 kiểm tra trên mỗi hệ MySQL và PostgreSQL, hoàn tác 10 bảng và dọn tài nguyên thử. Chưa thử tải đồng thời. |

| TSH · Cấu trúc thư mục | AI hỗ trợ cập nhật cây thư mục và chú thích trong README. | Đối chiếu 83 tệp được Git theo dõi và kiểm tra diff. |

| TSH · Cây thư mục | AI hỗ trợ bỏ chú thích trong cây thư mục README. | Kiểm tra diff, giữ nguyên tên thư mục và tệp. |

| TSH · Dọn cấu trúc | AI hỗ trợ bỏ phần Web Design ở gốc, cập nhật quy tắc và chú thích cây Timesheets trong README. | Đối chiếu 57 tệp trong cây, kiểm tra liên kết Markdown nội bộ và chạy 8 kiểm thử Python. Chưa chạy lại Laravel. |

| TSH · Rà soát README | AI hỗ trợ đối chiếu đặc tả giảng viên, cập nhật README và ghi trạng thái tuần 1. | Kiểm tra nguồn, cây tệp, liên kết và 8 kiểm thử Python trong ba lượt. Chưa chạy lại Laravel hoặc Docker. |

| TSH · Giao diện cá nhân | AI hỗ trợ thiết kế lịch tuần, thẻ tổng giờ và bố cục nhập giờ tham khảo Odoo Timesheets. | Laravel SQLite đạt 47/47 và 19/19. Kiểm tra Chrome ở 1440 và 390 px, điều hướng tuần và tràn ngang. |

| TSH · Tách tài nguyên giao diện | AI hỗ trợ tách HTML Blade, CSS, JavaScript và thêm xem trước thời lượng. | Laravel SQLite đạt 51/51 và 19/19, gồm kiểm tra quyền truy cập tài nguyên. |

| TSH · Tách Blade | AI hỗ trợ chia trang chính thành các phần điều hướng, lịch tuần, tổng giờ, biểu mẫu và nhật ký. | Đối chiếu cây tệp và kiểm tra lại Laravel, trình duyệt trên Docker. |

| TSH · Hướng dẫn README | AI hỗ trợ làm rõ cây tệp ở gốc và viết hướng dẫn cài đặt, sử dụng module. | Đối chiếu 64 tệp, liên kết nội bộ và 8 kiểm thử Python. Chưa chạy lại PHP hoặc Docker trong lần này. |

## Ghi nhận lần sử dụng tiếp theo

| TSH · Rà soát tuần 1 của TV1 | AI hỗ trợ đối chiếu T005, T007, T011–T015, tổng hợp G0/G1 và cập nhật báo cáo dự thảo. | Python đạt 29/29; Docker SQLite đạt 51/51, 19/19 và 11/11 TV3. TV3 đạt 11/11 trên MySQL và PostgreSQL. Các xác nhận còn thiếu được ghi riêng. |

| TSH · Rà soát TV3 | AI hỗ trợ sửa truy vấn điều chỉnh, bàn giao và báo cáo theo schema hiện tại. | Docker SQLite đạt 51/51, 19/19 và 11/11. Bộ TV3 đạt 11/11 trên MySQL 8.4.13 và PostgreSQL 16.16. Chưa xác minh API Invoicing thật. |

Thêm một dòng vào bảng trên cho mỗi thay đổi có sử dụng AI. Ghi rõ phần cần người phụ trách kiểm tra nếu chưa thể xác minh kết quả. Tránh đưa mật khẩu, dữ liệu cá nhân và nội dung nội bộ vào nhật ký.

## T012 · Client Invoicing

AI hỗ trợ viết client HTTPS, cấu hình mặc định tắt, cập nhật tài liệu và kiểm thử hợp đồng. Kiểm tra bằng Docker trên SQLite, MySQL, PostgreSQL với HTTP giả lập. Cần xác minh hợp đồng và kết nối với Invoicing thật trước khi bật.

## TSH · TV3 rà soát T011–T015 và T025

AI hỗ trợ bổ sung ca điều chỉnh sau hóa đơn, rà soát báo cáo và đối chiếu hồ sơ AI-02 của TV5. Docker đạt 38/38 trên SQLite, MySQL và PostgreSQL. Chưa xác minh Invoicing thật, dữ liệu riêng của TV5 hoặc chữ ký xác nhận.

## TSH · T012 và T025

AI hỗ trợ thêm điểm gửi Invoicing có kiểm tra quyền, thử lỗi và gửi lại. Docker đạt 46/46 trên SQLite, MySQL và PostgreSQL với HTTP giả lập. Người dùng xác nhận Vi Vi đã rà soát T025. Kết nối Invoicing thật và quyết định G0/G1 vẫn cần bằng chứng riêng.

## TSH · T011 rà soát nghiệp vụ

AI hỗ trợ ghi nhận người dùng đồng ý 8 quy tắc và sửa mục 2. Dịch vụ chặn thời lượng sau điều chỉnh bằng 0 hoặc âm khi gửi và duyệt. Báo cáo tách phút gốc, chênh lệch đã áp dụng, chờ và hiệu lực. Docker đạt 51/51 trên SQLite, MySQL và PostgreSQL.

## TSH · T015 xác nhận báo cáo

AI hỗ trợ đối chiếu API và báo cáo mẫu, ghi nhận người dùng đồng ý 6 quy tắc và cập nhật tiến độ tuần 1. API tổng hợp chỉ trả số liệu theo quyền.

## TSH · T007 rà soát kỹ thuật

AI hỗ trợ đối chiếu đặc tả Employees, Project, Planning và kiểm tra hợp đồng tham chiếu. Python đạt 29/29, Docker SQLite đạt 51/51 và 19/19. Bộ mô phỏng Laravel T007 đạt 26/26 trên SQLite, MySQL và PostgreSQL. Xác nhận của chủ nguồn và kết nối thật vẫn cần thực hiện.

## TSH · Kế hoạch hỗ trợ tuần 1

AI hỗ trợ tổng hợp tiến độ và đề xuất phân công hỗ trợ T005, T016–T025. Kế hoạch giữ nguyên người phụ trách chính và ghi điều kiện bàn giao. Chưa có xác nhận hoàn thành mới cho các đầu việc còn mở.

## TSH · Đồng bộ tài liệu kiểm thử

AI hỗ trợ cập nhật số liệu theo kết quả rà soát bản `9880a3a`, phân biệt log lịch sử với kết quả hiện tại và ghi rõ giới hạn của script rollback. Thay đổi chỉ thuộc tài liệu, không thay đổi nghiệp vụ hoặc trạng thái G0/G1.

AI hỗ trợ sửa script Docker để hoàn tác theo đường dẫn Timesheets và kiểm tra bảng, migration lõi trước và sau. Docker Compose smoke đạt trên MySQL 8.4.13 và PostgreSQL 16.16, dùng cơ sở dữ liệu thử cách ly.

## TSH · Hoàn thiện khai báo custom

AI hỗ trợ đối chiếu mục 4 của hướng dẫn ERP.Core và bổ sung hồ sơ CUSTOMIZATION.md theo mã hiện có. Người review, PR và phê duyệt nguồn còn chờ Leader xác nhận.
