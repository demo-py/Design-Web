# Bảng giờ cá nhân trên ERP.Core

Tuần 1 có bản thử **TSH-MF-01**, kiểm tra quyền duyệt MF-03, [ERD 10 bảng](docs/erd.md), [ma trận kiểm thử](Tests/test-matrix.md), [công cụ kiểm kê AI](AI/README.md) và [12 quy tắc nghiệp vụ](CUSTOMIZATION.md). Xem [đề cương G0–G1](experiment_protocol.md), [nhãn AI-01](AI/AI-01/labeling_guide.md) và [nhãn AI-02](AI/AI-02/labeling_guide.md). Các manifest là khung chưa có dữ liệu.

Nhóm giữ nguyên `Config/config.php`, `REQUIREMENTS.md` và bốn tệp `Examples/` từ [ERP.Core tại 1cc701c](https://github.com/ChienNguyensrdn/project-php-hk1-2026/tree/1cc701cd7e665cac809556e568fd24106a5cdff3). Các liên kết đi ra ngoài module trong tài liệu gốc được hiểu theo cây ERP.Core tại commit đó. Route chính mở bảng giờ cá nhân, bộ ví dụ vẫn nằm tại `/modules/timesheets/examples`. Nhóm chỉ lưu module và tài liệu của nhóm vào Git, không lưu bản sao môi trường Laravel.

## Cấu trúc giao diện

- [day.blade.php](Resources/views/day.blade.php) là trang chính, ghép các phần Blade và nạp CSS, JavaScript.
- [header.blade.php](Resources/views/header.blade.php) chứa thanh điều hướng.
- [week.blade.php](Resources/views/week.blade.php) hiển thị lịch tuần.
- [summary.blade.php](Resources/views/summary.blade.php) hiển thị tổng giờ trong ngày.
- [form.blade.php](Resources/views/form.blade.php) chứa biểu mẫu ghi giờ.
- [journal.blade.php](Resources/views/journal.blade.php) hiển thị nhật ký giờ công.
- [timesheets.css](Resources/assets/css/timesheets.css) chứa màu sắc, bố cục và quy tắc responsive.
- [timesheets.js](Resources/assets/js/timesheets.js) xem trước thời lượng khi nhập giờ. Máy chủ vẫn kiểm tra dữ liệu khi lưu.
- [AssetController.php](Http/Controllers/AssetController.php) phục vụ hai tệp tài nguyên qua route có kiểm tra quyền.

## Ghép vào bản phát triển riêng

Từ gốc repo nhóm, chạy trong PowerShell với PHP 8.3+, pdo_sqlite và Composer. Đặt bản nguồn ERP.Core chỉ đọc cạnh repo nhóm. Các lệnh sau tạo môi trường riêng trong thư mục nhóm đã được Git bỏ qua, không sao chép Git, tệp môi trường hay tài khoản. Nếu đã có môi trường, chuyển thẳng tới bước kiểm tra.

```powershell
$ErrorActionPreference = 'Stop'
if ((git remote get-url --push origin) -ne 'https://github.com/demo-py/Design-Web.git') { throw 'Sai repo nhóm.' }
$src = '../project-php-hk1-2026'
$erp = './.timesheets-test'
if (Test-Path $erp) { throw 'Môi trường đã có. Dùng bước kiểm tra.' }
New-Item -ItemType Directory -Path $erp | Out-Null
foreach ($item in @('app','bootstrap','config','database','public','resources','routes','storage','artisan','composer.json','composer.lock','CUSTOMIZATION_GUIDE.md','AI_REQUIREMENTS_STANDARD.md')) {
    Copy-Item -LiteralPath "$src/$item" -Destination $erp -Recurse
}
New-Item -ItemType Directory -Path "$erp/Modules" | Out-Null
composer install --working-dir=$erp --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Cài thư viện Laravel thất bại.' }
```

## Kiểm tra lại từ gốc repo nhóm

Đồng bộ module vào bản chạy thử mỗi lần sửa. Giữ dữ liệu thật ngoài repo và ngoài thư mục chạy thử. Chỉ chỉnh mã ở `Modules/Timesheets/` của nhóm. Dùng bản chạy thử mới nếu xóa hoặc đổi tên tệp để tránh giữ lại mã cũ.

```powershell
$ErrorActionPreference = 'Stop'
if ((git remote get-url --push origin) -ne 'https://github.com/demo-py/Design-Web.git') { throw 'Sai repo nhóm.' }
if (!(Test-Path ./.timesheets-test/vendor/autoload.php)) { throw 'Chưa có môi trường Laravel.' }
Copy-Item -LiteralPath ./Modules/Timesheets -Destination ./.timesheets-test/Modules -Recurse -Force
Push-Location ./.timesheets-test
try {
    php Modules/Timesheets/Tests/verify.php
    if ($LASTEXITCODE -ne 0) { throw 'Kiểm tra thất bại.' }
    php Modules/Timesheets/Tests/approval-access.php
    if ($LASTEXITCODE -ne 0) { throw 'Kiểm tra duyệt thất bại.' }
    php artisan route:list --path=modules/timesheets
} finally { Pop-Location }
```

Kết quả mong đợi là `51 checks passed.`, `19 checks passed.` và 12 route. Không cần seed hoặc migrate để chạy verify.

## Chạy thử giao diện

Chỉ thực hiện trong `.timesheets-test/` khi đã cấu hình cơ sở dữ liệu phát triển riêng. Dùng [hướng dẫn ERP.Core](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/README.md) để tạo `.env` cục bộ với APP_ENV=local, APP_KEY riêng và thông số DB. Không chia sẻ tệp này.

```sh
php artisan route:list --path=modules/timesheets
php artisan migrate
php Modules/Timesheets/Tests/seed-local.php
php artisan serve --host=127.0.0.1 --port=8196
```

Mở [/modules/timesheets](http://127.0.0.1:8196/modules/timesheets). Đăng nhập bằng tài khoản thử do lệnh seed vừa in. Mỗi lần chạy tạo hai tài khoản thử, ba phân công trên hai dự án, một kỳ mở tuần hiện tại và một kỳ khóa tuần trước. Chỉ chạy seed trên cơ sở dữ liệu thử riêng. Không có dữ liệu thử thì giao diện sẽ báo chưa có phân công. Bài thực hành ERP cũ vẫn ở `/modules/timesheets/examples`.

## Cách kiểm chứng

1. Chọn một ngày trong tuần hiện tại. Lưu công việc đầu tiên từ 09:00 đến 10:00, chọn có thể tính phí.
2. Thử lưu công việc khác từ 09:59 đến 10:45. Hệ thống phải báo trùng và giữ tổng một giờ.
3. Đổi thành 10:00–10:45, chọn nội bộ. Tổng ngày phải là 1 giờ 45 phút, trong đó 1 giờ có thể tính phí và 45 phút nội bộ.
4. Đổi sang ngày trống rồi quay lại. Chỉ hai dòng đã lưu xuất hiện ở ngày ban đầu.

Chạy `php Modules/Timesheets/Tests/verify.php` từ ERP.Core với extension pdo_sqlite. Bộ thử dùng SQLite trong bộ nhớ và tài khoản giả, không cần chạy seed trước. Các kiểm tra HTTP qua Laravel bao gồm quyền, phạm vi, phiên bản phân công, khoảng trùng, kỳ khóa, khóa gửi lặp, tổng giờ và hoàn tác migration. Bộ thử dùng môi trường testing, chưa xác minh CSRF qua máy chủ thực hoặc khóa đồng thời trên ba hệ quản trị yêu cầu.

Xem [khai báo thay đổi](CUSTOMIZATION.md) về các chính sách chưa chốt và phần tích hợp còn thiếu.
