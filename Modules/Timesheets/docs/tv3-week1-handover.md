# Bàn giao TV3 – Tuần 1

Phan Trần Vi Vi phụ trách T011–T015 theo phân công nhóm. Các mã T là mã nội bộ. Mã TSH là mã yêu cầu của giảng viên.

| Mã nhóm | Mã yêu cầu | Sản phẩm và cách kiểm tra |
| --- | --- | --- |
| T011 | TSH-MF-04 / TSH-RQ-CORE-04 | [Quy trình điều chỉnh](corrections.md), API yêu cầu, duyệt và từ chối có lý do. Kiểm tra chủ sở hữu, phiên bản, giới hạn phút và trạng thái hóa đơn. |
| T012 | TSH-MF-05 / TSH-RQ-CORE-05 | [Hợp đồng Invoicing](invoicing-contract.md), giữ mã yêu cầu, phiên bản giá, fingerprint và nguồn dòng. Người dùng báo chủ Invoicing đã xác nhận. Cần đính kèm bằng chứng và kiểm thử kết nối thật. |
| T013 | TSH-RQ-CORE-04 / TSH-AC-04 | [Migration](../Database/Migrations) và [dịch vụ](../Services/BillingReconciliationService.php). Kiểm thử giữ nguyên bản gốc, chống lặp phiếu và chờ đối soát hóa đơn. |
| T014 | TSH-RQ-CORE-05 / TSH-AC-05 | Migration đợt và dòng tính phí, dịch vụ giữ chỗ và kiểm tra quyền. Kiểm thử loại giờ nội bộ, gửi lại và từ chối nội dung thay đổi. |
| T015 | TSH-MF-03 / TSH-MF-05 / TSH-AC-03 / TSH-AC-05 | [Báo cáo mẫu](report-sample.md), API tổng hợp theo dự án, tách giờ hiệu lực, đã chuyển, đang giữ chỗ và còn có thể bàn giao. API chỉ trả số liệu tổng hợp, không xuất ghi chú riêng. |

Xem [rà soát T011 và T012](t011-t012-review.md) để tra bằng chứng và phần còn chờ.

Xem [kết quả rà soát kỹ thuật AI-02 của TV5](tv3-ai02-cross-review.md) cho T025. TV3 cần xác nhận các nhận xét trước khi chốt.

## Kết quả kiểm tra

`Tests/BillingAndCorrectionTest.php` kiểm tra dịch vụ và HTTP trên cơ sở dữ liệu cách ly. Chạy từ ERP.Core bằng `php Modules/Timesheets/Tests/BillingAndCorrectionTest.php`. Lệnh `Tests/docker/test-tv3.ps1` chạy lại trên MySQL 8.4 và PostgreSQL 16 với tham số `-Framework` trỏ tới ERP.Core thử nghiệm. Không gọi hệ thống Invoicing thật.

Lượt kiểm tra bản làm việc đạt 51/51 trên SQLite, MySQL và PostgreSQL. Kiểm tra HTTP Invoicing dùng phản hồi giả lập. Người dùng đã đồng ý 8 quy tắc T011 và sửa mục 2 theo [quy trình](corrections.md). Sáu quy tắc T015 được người dùng đồng ý, xem [báo cáo mẫu](report-sample.md).

## API nội bộ

Các đường dẫn dưới `/modules/timesheets` cần đăng nhập và quyền `access Timesheets`. Quyền duyệt và xem báo cáo còn được kiểm tra theo doanh nghiệp, dự án.

| Phương thức | Đường dẫn | Dữ liệu |
| --- | --- | --- |
| POST | `/companies/{company}/entries/{entry}/corrections` | `entry_version`, `delta_minutes`, `reason`, `request_id` UUID |
| POST | `/companies/{company}/corrections/{correction}/approve` | `version` |
| POST | `/companies/{company}/corrections/{correction}/reject` | `version`, `reason` |
| GET | `/companies/{company}/projects/{project}/periods/{period}/report` | Số liệu tổng hợp theo kỳ |
| POST | `/companies/{company}/projects/{project}/billing-batches/{batch}/send` | Gửi đợt đã lưu qua InvoicingClient khi được cấu hình |

Các POST dùng phiên đăng nhập và CSRF của Laravel. Tạo đợt và chốt đơn giá qua dịch vụ phía máy chủ. Điểm gửi kiểm tra quyền export và reconcile theo doanh nghiệp, dự án.

## Việc cần xác nhận

- Người dùng đã đồng ý 6 quy tắc T015. API hiện chỉ trả số liệu. Luồng xuất mô tả khách hàng cần dùng bản đã duyệt và kiểm tra quyền khi được tích hợp.
- Người dùng báo chủ Invoicing đã xác nhận hợp đồng. Cần lưu biên bản nếu có. Tích hợp API thật và chứng từ bù vẫn chờ endpoint, thông tin xác thực và hợp đồng phía Invoicing.
- Các kiểm thử hợp đồng đạt chưa thay thế nghiệm thu tích hợp thực tế. TV3 cập nhật liên kết bằng chứng khi có xác nhận.
