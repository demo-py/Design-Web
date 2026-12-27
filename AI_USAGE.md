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

| TSH · T007 | AI hỗ trợ đối chiếu Employees, Project, Planning và bổ sung hợp đồng dữ liệu đề xuất. | Kiểm tra đặc tả, route và cấu trúc lưu Timesheets. Còn chờ chủ nguồn xác nhận và kiểm thử tích hợp thật. |

| TSH · T007 chạy lại | AI hỗ trợ chạy Timesheets trong Docker cách ly và lập phiếu bàn giao TV1. | SQLite thử đạt 51/51 và 19/19, có 12 route. Chưa có API nguồn và xác nhận của chủ nguồn. |

| TSH · T005 | AI hỗ trợ tổng hợp quyết định đề xuất và ma trận nghiệm thu từ hồ sơ T007. | Rà soát tài liệu và liên kết. Biên bản họp, phê duyệt G0/G1 và xác nhận của chủ nguồn còn chờ người phụ trách. |

| TSH · Kiểm chứng T005/T007 | AI hỗ trợ thêm kiểm tra hồ sơ quyết định và hợp đồng tham chiếu ngoại tuyến. | 29/29 kiểm thử Python, 51/51 và 19/19 trên Docker cách ly. Cổng phê duyệt trả 2 vì còn chờ xác nhận chủ nguồn và G0/G1. |

| TSH · Mã yêu cầu T005 | AI hỗ trợ đối chiếu đề xuất nghiệp vụ với mã trong đặc tả Timesheets của thầy và cập nhật công cụ kiểm tra. | Rà soát mã yêu cầu và chạy lại kiểm thử hồ sơ. Các lựa chọn chính sách vẫn chờ xác nhận. |

## Ghi nhận lần sử dụng tiếp theo

| TSH · Rà soát T005 | AI hỗ trợ đối chiếu 8 lựa chọn với mã nguồn main fb2a7e3 và ghi phần còn chờ xác nhận. | Docker SQLite đạt 51/51, 19/19, 11/11. Nhánh hồ sơ đạt 29/29 kiểm thử Python. Chưa xác minh nguồn và G1. |

| TSH · Phản hồi TV5 | AI hỗ trợ ghi nhận phản hồi TV5 về mục 8 T005 theo thông tin người dùng báo. | Chưa có liên kết phản hồi trực tiếp; G1 AI-02 vẫn chờ bằng chứng dữ liệu. |

| TSH · Ghi nhận T005 | AI hỗ trợ ghi lại 8 lựa chọn thiết kế người dùng đồng ý ngày 27/12/2026. | 29 kiểm thử Python đạt. Xác nhận nguồn và G0/G1 vẫn chờ theo hồ sơ T005. |

Thêm một dòng vào bảng trên cho mỗi thay đổi có sử dụng AI. Ghi rõ phần cần người phụ trách kiểm tra nếu chưa thể xác minh kết quả. Tránh đưa mật khẩu, dữ liệu cá nhân và nội dung nội bộ vào nhật ký.
