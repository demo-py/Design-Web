# Rà soát T011 và T012 – Tuần 1

## T011 – Điều chỉnh sau duyệt hoặc hóa đơn

Đối chiếu TSH-MF-04, TSH-RQ-CORE-04 và TSH-AC-04 với [T005](../../../docs/timesheets/T005-decisions.md) và [quy trình](corrections.md).

| Kiểm tra | Kết quả kỹ thuật |
| --- | --- |
| Giữ dòng gốc | Phiếu lưu chênh lệch riêng, không sửa số phút trên dòng đã duyệt. |
| Quyền và phiên bản | Người gửi không tự duyệt. Người duyệt phải có quyền đúng doanh nghiệp và dự án. Phiên bản cũ bị từ chối. |
| Lý do và từ chối | Phiếu yêu cầu có lý do. Từ chối lưu lý do, người và thời điểm. |
| Đã xuất hóa đơn | Ca 480 → 360 phút giữ nguyên 480 phút gốc và chuyển phiếu −120 sang reconciling. Chưa cộng chênh lệch đang chờ vào tổng hiệu lực. |

Các ca nằm trong [BillingAndCorrectionTest.php](../Tests/BillingAndCorrectionTest.php). Hóa đơn trong ca thử là mô phỏng. Chưa có luồng nhận chứng từ bù thật để chuyển phiếu sang applied. Phiếu hiện điều chỉnh số phút, cần chốt quy tắc khoảng giờ nếu muốn sửa mốc bắt đầu/kết thúc.

Người dùng đã đồng ý 8 quy tắc T011 ngày 27/12/2026 và bổ sung mục 2. Thời lượng hiệu lực sau điều chỉnh phải lớn hơn 0. Dịch vụ kiểm tra khi gửi và khi duyệt. Xem [quy tắc đã đồng ý](corrections.md). Luồng chứng từ bù thực tế vẫn chờ Invoicing.

Đối chiếu nhánh TV3 ghi nhận ba điểm phù hợp T005: quyền duyệt khác người gửi, giữ dòng gốc và chuyển phiếu đã có hóa đơn sang `reconciling`. Tham khảo [quy trình](corrections.md) và [hồ sơ bàn giao](tv3-week1-handover.md). Xác nhận chứng từ bù cần được lưu riêng khi Invoicing cung cấp luồng thật.

## T012 – Hợp đồng Invoicing

Đối chiếu TSH-MF-05, TSH-RQ-CORE-05 và TSH-AC-05 với [hợp đồng](invoicing-contract.md).

| Hạng mục | Kết quả |
| --- | --- |
| Nguồn và phạm vi | Chỉ lấy dòng đã duyệt hoặc khóa, có tính phí, đúng doanh nghiệp, dự án và kỳ. |
| Đơn giá | Lưu đơn giá và phiên bản tại đợt bàn giao. Cần nguồn hợp đồng thật để xác minh giá. |
| Chống trùng | Cùng request_id và nội dung trả lại đợt cũ. Thay nội dung với cùng mã bị từ chối. |
| Phản hồi | Client kiểm tra mã yêu cầu, doanh nghiệp, dự án và mã hóa đơn trước khi xác nhận. Timeout hoặc lỗi HTTP giữ trạng thái chờ. |
| Xác nhận nghiệp vụ | Người dùng báo đã được phía Invoicing xác nhận các nguyên tắc. Chưa có liên kết biên bản hoặc người xác nhận cụ thể. |

Payload HTTP đề xuất có mã allocation, dòng nộp, dòng giờ và phiên bản nguồn. Các trường bổ sung cần đối chiếu với endpoint thật. Kiểm thử HTTP hiện dùng phản hồi giả lập. Chưa xác minh tích hợp hai phân hệ trong môi trường thật.

Đã bổ sung điểm gửi có xác thực cho đợt đã lưu. Quyền xuất và đối soát được kiểm tra phía máy chủ. Ca thử kiểm tra từ chối sai quyền, lỗi cấu hình, lỗi bên nhận và gửi lại. T012 tuần 1 ghi nhận hợp đồng theo xác nhận của người dùng. Kết nối thật thuộc phần tích hợp tiếp theo.

## Bàn giao

Chạy `php Modules/Timesheets/Tests/BillingAndCorrectionTest.php` từ ERP.Core thử nghiệm. Dùng `Tests/docker/test-tv3.ps1 -Framework <đường-dẫn-ERP.Core>` để chạy MySQL và PostgreSQL. Lưu kết quả cùng xác nhận của TV1 và chủ Invoicing trong hồ sơ bàn giao.
