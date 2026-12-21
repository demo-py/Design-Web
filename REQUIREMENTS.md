# Yêu cầu thực hành Web Design

## Mục tiêu và phạm vi

Sinh viên dùng trang chủ để tìm bài HTML, CSS và biểu mẫu. Nhật ký học tập là bài thực hành tổng hợp về bố cục, kiểm tra dữ liệu và cập nhật DOM. Người học có thể dùng toàn bộ giao diện trên một trình duyệt, không cần tài khoản.

Mẫu Timesheets cung cấp ý tưởng tách cấu hình, đường dẫn, ví dụ và dữ liệu thử. Một dòng giờ công được chuyển thành một buổi học gắn với một bài thực hành. Các phần duyệt công, hóa đơn, phân quyền ERP, hàng đợi và huấn luyện AI nằm ngoài phạm vi bài web tĩnh này.

## Chức năng và tiêu chí kiểm tra

| Mã | Thao tác | Kết quả cần đạt |
| --- | --- | --- |
| WD-01 | Mở trang chủ, nhập `bieu mau`, xóa từ khóa | Chỉ còn bài Biểu mẫu HTML, sau đó hiện lại toàn bộ danh mục. Từ khóa không khớp có thông báo. |
| WD-02 | Mở từng bài rồi bấm Web Design | Đúng bài, tải được tài nguyên và quay về trang chủ. |
| WD-03 | Thử để trống email, sau đó nhập họ tên và email hợp lệ trong bài biểu mẫu | Trình duyệt chặn trường thiếu. Dữ liệu hợp lệ chỉ tạo thông báo tại chỗ. |
| WD-04 | Chọn ngày và ghi một buổi học | Hiển thị tên bài, giờ, ghi chú và tổng thời gian trong ngày. Tải lại và chọn cùng ngày vẫn thấy dữ liệu đã lưu. |
| WD-05 | Thêm buổi trùng giờ, liền giờ hoặc có giờ kết thúc sớm hơn | Từ chối giờ trùng và thời lượng không dương. Cho phép hai buổi liền nhau. |
| WD-06 | Sửa giờ, hủy sửa, xóa hoặc chuyển ngày | Khi sửa, bỏ qua chính buổi đang sửa lúc kiểm tra trùng. Hủy giữ nguyên dữ liệu. Xóa cần xác nhận. Tổng chỉ tính ngày được chọn. |

## Dữ liệu và giới hạn

- Mỗi buổi có ngày cục bộ `day` dạng YYYY-MM-DD, mã bài `lesson`, giờ `start` và `end` dạng HH:mm, cùng `note` tối đa 120 ký tự.
- Tính đến phút trong một ngày. Hai khoảng giao nhau khi giờ bắt đầu của mỗi khoảng đứng trước giờ kết thúc của khoảng kia. Áp dụng cho mọi bài cùng ngày.
- Nhật ký dùng khóa `web-design.study-log.v1` trong localStorage. Không đồng bộ giữa thiết bị hoặc địa chỉ web. Nếu trình duyệt chặn lưu, phải báo lỗi. Nếu dữ liệu đã thay đổi ở thẻ khác, yêu cầu tải lại trước khi ghi.
- Biểu mẫu và nhật ký chỉ dùng dữ liệu thực hành. Không nhập thông tin nhạy cảm.

## Kiểm tra giao diện

Kiểm tra ở chiều rộng điện thoại và máy tính. Di chuyển bằng Tab qua điều hướng, ô tìm kiếm, liên kết bài và biểu mẫu. Đảm bảo nhìn thấy vùng focus, đọc được nhãn, không tràn ngang và có thể sửa lỗi nhập liệu. Xem [hướng dẫn chạy thử nhật ký](Examples/README.md) và [bộ dữ liệu thử](Examples/fixtures.json).
