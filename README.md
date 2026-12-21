# Web Design

Website thực hành HTML, CSS và JavaScript thuần. [Trang chủ](index.html) có ba bài mẫu và ô tìm kiếm tiếng Việt. [Nhật ký học tập](Examples/index.html) cho phép ghi, sửa, xóa và cộng giờ học theo ngày.

## Chạy trên máy

Mở `index.html` trong trình duyệt có bật JavaScript. Để nhật ký dùng một địa chỉ ổn định, có thể mở thư mục gốc bằng Live Server hoặc chạy lệnh sau tại thư mục chứa README nếu máy có Python.

```sh
python -m http.server 8000 --bind 127.0.0.1
```

Truy cập [localhost](http://127.0.0.1:8000/). Nhật ký lưu trong trình duyệt theo địa chỉ đang dùng. Mở file trực tiếp và mở qua máy chủ có thể hiển thị hai nhật ký khác nhau.

## Cấu trúc

```text
Design-Web/
├── index.html             Trang chủ và tìm kiếm
├── Config/config.js       Danh mục bài học
├── Routes/web.js          Đường dẫn đến bài và hình minh họa
├── Examples/              Bài tổng hợp chuyển thể từ Timesheets
│   ├── index.html
│   ├── journal.css
│   ├── journal.js
│   ├── workflow.js
│   ├── fixtures.json
│   └── README.md
├── exercises/             Bài thực hành độc lập
│   ├── html-basics/
│   ├── css-basics/
│   └── forms/
├── assets/                CSS, JavaScript và ảnh dùng chung
├── docs/                  Tài liệu môn học
├── tests/                 Kiểm thử logic nhật ký
├── REQUIREMENTS.md        Phạm vi và tiêu chí kiểm tra
└── AGENTS.md              Quy tắc làm việc
```

## Thêm bài

1. Tạo `exercises/<ma-bai>/index.html` và đặt tài nguyên riêng trong cùng thư mục.
2. Thêm hình minh họa vào `assets/images/` và khai báo `id`, `title`, `description`, `artwork` trong [Config/config.js](Config/config.js). Dùng tên thư mục làm `id` và giữ mã này ổn định để tra cứu nhật ký cũ.
3. Cập nhật liên kết dự phòng trong `noscript` ở trang chủ. Kiểm tra đường dẫn quay về `../../index.html` và chọn thử bài mới trong nhật ký.

## Kiểm thử

Chạy `node --test tests/workflow.test.cjs` bằng Node.js có hỗ trợ trình chạy kiểm thử tích hợp. Việc mở website không cần cài gói npm.

Xem [yêu cầu và tiêu chí kiểm tra](REQUIREMENTS.md), [bài thực hành tổng hợp](Examples/README.md) và [quy tắc làm việc](AGENTS.md).
