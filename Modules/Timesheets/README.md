# Timesheets · Bảng chấm công theo dự án

## 1. Giới thiệu

Timesheets là phân hệ của ERP.Core giúp nhân viên ghi giờ theo dự án và công việc, quản lý kiểm tra giờ trong phạm vi được phân quyền, và chuẩn bị dữ liệu tổng hợp cho tính phí. Phân hệ hướng tới lưu lịch sử điều chỉnh và hỗ trợ AI có bước xác nhận của con người.

Bản hiện tại có giao diện bảng giờ cá nhân, ghi giờ thủ công, kiểm tra trùng giờ và kỳ khóa, cùng API nộp, duyệt, điều chỉnh, báo cáo và gửi đợt tính phí. API nộp giờ đối chiếu lịch Planning đã đồng bộ. Kết nối nguồn thật, Invoicing thật, giao diện bộ đếm và các chức năng AI còn cần hoàn thiện theo [đặc tả](REQUIREMENTS.md). Xem [ma trận kiểm thử](Tests/test-matrix.md) và [báo cáo tuần 1](../../markdown.md) để biết phạm vi đã kiểm chứng.

Tài liệu bàn giao gồm [T006 · giao diện](docs/t006-ui-flow.md), [T007 · hợp đồng nguồn](docs/t007-source-contract.md) và [T010 · kiểm thử](docs/t010-test-handover.md).

## 2. Yêu cầu và phụ thuộc

- Git và kết nối mạng để lấy mã nguồn, cài thư viện.
- PHP 8.3 trở lên phù hợp ràng buộc `^8.3` của ERP.Core, Composer 2 và Laravel 13 theo `composer.lock` của ERP.Core.
- Các extension PHP do Composer yêu cầu và `pdo_sqlite` cho bản chạy thử bên dưới. Dùng `composer check-platform-reqs` để kiểm tra môi trường đã cài.
- Python 3.10 trở lên cho công cụ kiểm tra dữ liệu AI.
- Docker và Docker Compose nếu chạy bộ kiểm thử tích hợp MySQL/PostgreSQL. Cần môi trường shell có `sh` và `tar` cho kịch bản Docker.

Module nằm trong `Modules/Timesheets/` và cần ERP.Core để chạy Laravel. Repo nhóm không chứa toàn bộ ứng dụng ERP.Core hay mật khẩu cơ sở dữ liệu.

## 3. Cài đặt và chạy thử

Ví dụ dùng PowerShell, PHP và Composer trên máy. Tạo thư mục làm việc mới, đặt hai repo cạnh nhau. Nhánh bên dưới chứa bản đang phát triển, có thể dùng `main` sau khi nhóm đã hợp nhất.

~~~powershell
git clone --branch main https://github.com/demo-py/Design-Web.git
git clone https://github.com/ChienNguyensrdn/project-php-hk1-2026.git
git -C project-php-hk1-2026 checkout --detach 1cc701cd7e665cac809556e568fd24106a5cdff3
Set-Location Design-Web
~~~

Từ gốc repo nhóm, tạo bản ERP thử riêng. `.timesheets-test/` được bỏ qua trong Git. Các lệnh chỉ dùng SQLite cục bộ và không cần chép `.env` của người khác.

~~~powershell
$ErrorActionPreference = 'Stop'
$src = (Resolve-Path ../project-php-hk1-2026).Path
$erp = './.timesheets-test'
if (Test-Path $erp) { throw 'Thư mục thử đã tồn tại. Hãy dùng thư mục làm việc mới.' }
New-Item -ItemType Directory -Path $erp | Out-Null
foreach ($item in @('app','bootstrap','config','database','public','resources','routes','storage','artisan','composer.json','composer.lock','CUSTOMIZATION_GUIDE.md','AI_REQUIREMENTS_STANDARD.md')) {
    Copy-Item -LiteralPath "$src/$item" -Destination $erp -Recurse
}
New-Item -ItemType Directory -Path "$erp/Modules" | Out-Null
Copy-Item -LiteralPath ./Modules/Timesheets -Destination "$erp/Modules" -Recurse
New-Item -ItemType File -Path "$erp/database/database.sqlite" | Out-Null
$sqlite = (Resolve-Path "$erp/database/database.sqlite").Path.Replace('\','/')
# ERP.Core chưa khai báo SQLite. Chỉ thêm kết nối vào bản thử riêng.
$dbConfig = (Resolve-Path "$erp/config/database.php").Path
$config = [System.IO.File]::ReadAllText($dbConfig)
$marker = "'connections'=>["
if (!$config.Contains($marker)) { throw 'Cấu hình kết nối ERP.Core đã thay đổi.' }
$sqliteConfig = "'connections'=>['sqlite'=>['driver'=>'sqlite','database'=>env('DB_DATABASE'),'prefix'=>'','foreign_key_constraints'=>true],"
[System.IO.File]::WriteAllText($dbConfig, $config.Replace($marker, $sqliteConfig))
$envText = @'
APP_NAME=Timesheets
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8196
DB_CONNECTION=sqlite
DB_DATABASE="__SQLITE__"
SESSION_DRIVER=file
CACHE_STORE=array
QUEUE_CONNECTION=sync
LOG_CHANNEL=stderr
'@
[System.IO.File]::WriteAllText((Join-Path (Resolve-Path $erp).Path '.env'), $envText.Replace('__SQLITE__', $sqlite))
composer install --working-dir=$erp --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Composer install thất bại.' }
Push-Location $erp
try {
    php artisan key:generate
    if ($LASTEXITCODE -ne 0) { throw 'Tạo APP_KEY thất bại.' }
    php artisan migrate --force
    if ($LASTEXITCODE -ne 0) { throw 'Migration thất bại.' }
    php Modules/Timesheets/Tests/seed-local.php
    if ($LASTEXITCODE -ne 0) { throw 'Tạo dữ liệu thử thất bại.' }
    php artisan serve --host=127.0.0.1 --port=8196
} finally { Pop-Location }
~~~

Mở [bảng giờ cá nhân](http://127.0.0.1:8196/modules/timesheets), đăng nhập bằng email và mật khẩu thử do lệnh seed in ra. Dừng máy chủ bằng Ctrl+C. Chỉ chạy seed trên cơ sở dữ liệu thử riêng. Mỗi lần seed tạo thêm tài khoản và dữ liệu mẫu.

Nếu sửa module, đồng bộ lại vào bản thử trước khi chạy. Khi xóa hoặc đổi tên tệp, dùng môi trường thử mới để tránh giữ mã cũ. Không commit `.env`, SQLite, thư mục vendor hay thông tin đăng nhập.

## 4. Cách dùng và kiểm tra

1. Chọn ngày trong tuần hiện tại, dự án và công việc được phân công.
2. Ghi 09:00–10:00, chọn có thể tính phí và lưu.
3. Thử nhập 09:59–10:45 cho công việc khác. Hệ thống phải báo trùng.
4. Đổi thành 10:00–10:45 và chọn nội bộ. Tổng ngày phải là 1 giờ 45 phút.

Từ gốc repo nhóm, chạy kiểm tra Python.

~~~powershell
python -B -m unittest discover -s Modules/Timesheets/Tests -p test_prepare.py
~~~

Sau khi đồng bộ module vào `.timesheets-test/Modules/Timesheets`, chạy kiểm thử PHP từ bản ERP thử.

~~~powershell
Push-Location ./.timesheets-test
try {
    php Modules/Timesheets/Tests/verify.php
    if ($LASTEXITCODE -ne 0) { throw 'verify.php thất bại.' }
    php Modules/Timesheets/Tests/approval-access.php
    if ($LASTEXITCODE -ne 0) { throw 'approval-access.php thất bại.' }
    php artisan route:list --path=modules/timesheets
} finally { Pop-Location }
~~~

Các bộ thử hiện dự kiến báo `51 checks passed.` và `19 checks passed.`. Xem [hướng dẫn Docker và kết quả trước đây](docs/docker-smoke.md) cùng [kịch bản Docker](Tests/docker/smoke.sh). Chạy kịch bản từ gốc repo trong shell phù hợp sau khi đã cài thư viện vào `.timesheets-test/`. Kịch bản tạo và dọn tài nguyên Docker thử riêng, cần đủ dung lượng tải image.

## 5. Cấu trúc và tài liệu

### Kết nối Invoicing

[InvoicingClient.php](Services/InvoicingClient.php) gửi đợt giờ đã giữ chỗ qua HTTPS và chỉ ghi nhận hóa đơn khi phản hồi khớp mã yêu cầu, doanh nghiệp và dự án. [Cấu hình](Config/invoicing.php) mặc định tắt. Hợp đồng HTTP hiện là đề xuất, cần đối chiếu với Invoicing thật trước khi bật.

Trong `.env` của ERP.Core, cấu hình các biến sau bằng thông tin do bên Invoicing cấp. Không commit token hoặc `.env`.

~~~dotenv
TIMESHEETS_INVOICING_ENABLED=true
TIMESHEETS_INVOICING_ENDPOINT=https://invoicing.example.test/api/timesheet-batches
TIMESHEETS_INVOICING_TOKEN=replace-with-secret
~~~

Địa chỉ trên là ví dụ. Chỉ bật khi có endpoint HTTPS và token thật. Nếu dùng cache cấu hình, nạp lại bằng `php artisan config:clear` trong môi trường thử.

Từ mã nghiệp vụ, lấy `Modules\Timesheets\Services\InvoicingClient` qua dependency injection hoặc `app()`, rồi gọi `$client->sendBatch($company, $project, $batchId, $actor)`. Đợt phải được tạo trước bằng `handoffBillableHours`. Người gọi cần quyền `export Timesheets {company}/{project}` và `reconcile Timesheets {company}/{project}`. Khi lỗi hoặc timeout, giữ đợt chờ đối soát và dùng lại cùng `request_id` khi thử lại.

Chạy `php Modules/Timesheets/Tests/BillingAndCorrectionTest.php` từ ERP.Core để kiểm thử hợp đồng bằng HTTP giả lập. Xem [hợp đồng Invoicing](docs/invoicing-contract.md) cho định dạng yêu cầu và phản hồi. Kiểm thử thật cần Invoicing đang chạy.

Với T007, chạy `php Modules/Timesheets/Tests/SourceBridgeTest.php` từ ERP.Core để kiểm tra cầu nối và đối chiếu Planning trong SQLite biệt lập. [Hướng dẫn tích hợp](docs/integrations.md) mô tả quyền, sự kiện và API nộp giờ. [Hồ sơ T007](../../docs/timesheets/t007-technical-review.md) ghi kết quả và các giới hạn còn mở. Cần đầu gửi từ Employees, Project và Planning để xác minh kết nối thật.

- [Routes](Routes/web.php), [controllers](Http/Controllers/EntryController.php), [services](Services/) xử lý yêu cầu và nghiệp vụ.
- [Giao diện Blade](Resources/views/) gồm trang ngày và các phần giao diện. [CSS](Resources/assets/css/timesheets.css) và [JavaScript](Resources/assets/js/timesheets.js) quản lý trình bày và xem trước thời lượng.
- [Migrations](Database/Migrations/) tạo bảng dữ liệu. [ERD](docs/erd.md) mô tả quan hệ.
- [Đặc tả](REQUIREMENTS.md), [quy tắc tùy chỉnh](CUSTOMIZATION.md), [tích hợp](docs/integrations.md) và [điều chỉnh giờ](docs/corrections.md) giải thích nghiệp vụ.
- [AI](AI/README.md) hướng dẫn chuẩn bị dữ liệu AI-01 và AI-02. [Đề cương thực nghiệm](experiment_protocol.md) ghi các mốc G0–G1. Dữ liệu riêng cần được kiểm tra quyền sử dụng trước khi xử lý.
- [Ma trận kiểm thử](Tests/test-matrix.md), [ví dụ](Examples/README.md) và [mẫu báo cáo](docs/report-sample.md) hỗ trợ kiểm chứng.
- [README gốc](../../README.md) có cây tệp toàn repo. [Quy tắc làm việc](../../AGENTS.md) và [nhật ký AI](../../AI_USAGE.md) hướng dẫn đóng góp.

## 6. Tác giả, liên hệ và giấy phép

Nhóm Timesheets duy trì module. Xem [phân công và tiến độ](../../docs/timesheets/tuan-1.md) để biết người phụ trách từng phần. Góp ý qua [Issues](https://github.com/demo-py/Design-Web/issues) hoặc gửi pull request để nhóm rà soát.

Mã nền ERP.Core có [tệp LICENSE Apache 2.0](https://github.com/ChienNguyensrdn/project-php-hk1-2026/blob/1cc701cd7e665cac809556e568fd24106a5cdff3/LICENSE). Repo nhóm chưa có tệp giấy phép riêng. Hãy xác nhận với nhóm về quyền sử dụng phần đóng góp trước khi phân phối và giữ thông báo bản quyền của mã nền.
