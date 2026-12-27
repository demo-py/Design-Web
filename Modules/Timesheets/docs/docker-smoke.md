# T001 · Kiểm thử Docker ngày 23/12/2026

Phần log và các số liệu T001 bên dưới lưu kết quả lịch sử ngày 23/12, khi module có 7 migration và 10 bảng. Hiện module có 11 migration và 11 bảng. Xem mục rà soát cuối file cho kết quả hiện tại.

**Đạt trên MySQL 8.4.13 và PostgreSQL 16.16.** Chạy từ nhánh `feat/timesheets-week1` của nhóm, dùng mã nền `5f35237` và bộ kiểm thử T001 trong cùng bản cập nhật với báo cáo này. Không dùng dữ liệu huấn luyện, không gắn thư mục cơ sở dữ liệu của người dùng vào container.

| Hệ quản trị | verify.php | approval-access.php | Migration và rollback | Đăng nhập HTTP và ghi giờ |
|---|---:|---:|---|---|
| MySQL 8.4.13 | 43/43 | 19/19 | 10 → 0 bảng tsh_ | Đạt |
| PostgreSQL 16.16 | 43/43 | 19/19 | 10 → 0 bảng tsh_ | Đạt |

Có 62 kiểm tra trên mỗi hệ, tổng 124 lượt chạy. **7 tệp migration tạo 10 bảng**. Tệp 000001 tạo bốn bảng nền. Sáu tệp tiếp theo lần lượt tạo timer, đơn nộp, dòng nộp, điều chỉnh, đợt tính phí và dòng tính phí.

## Môi trường thực thi

Kiểm tra ban đầu bằng `docker info` và `docker compose version` trên Windows trả về các thông số sau.

```text
desktop-linux
docker-desktop | Docker Desktop | 29.10.2 | 8180113408
Docker Compose version v5.8.1
```

Ổ C hết chỗ khi tải image, Docker Desktop báo lỗi I/O. Nhóm chạy lại trên Docker Engine độc lập trong WSL 2 tạm trên ổ D. Nhật ký bên dưới ghi đúng phiên bản của môi trường thực thi. Mạng Compose nội bộ, không công bố cổng. Hai thư mục dữ liệu DB nằm trên tmpfs. ERP dùng Laravel từ `.timesheets-test` của nhóm, không sao chép .env, SQLite, dữ liệu AI hay bản xem trước Tuần 2.

Sau kiểm thử đã gỡ môi trường WSL tạm trên ổ D, khởi động lại Docker Desktop và dọn ba image mới tải trên máy chính (mysql:8.4, postgres:16-alpine, alpine:3.22). Docker Desktop phản hồi lại với Engine 29.10.2 và Compose 5.8.1. Nên kiểm tra dung lượng trống trước khi tải lại image.

## Cách chạy lại

Từ gốc repo nhóm trong Linux hoặc WSL có Docker Compose, shell POSIX, tar, od và base64, chuẩn bị runtime ERP.Core có vendor theo [README](../README.md). Chạy lệnh sau với Docker Engine còn đủ chỗ.

```sh
sh Modules/Timesheets/Tests/docker/smoke.sh
```

[Script](../Tests/docker/smoke.sh) sinh tên dự án và mật khẩu tạm, chạy [Compose](../Tests/docker/compose.yaml), chờ DB sẵn sàng và nạp mã nhóm. Mỗi hệ có ba database riêng.

- `tsh_smoke_verify` và `tsh_smoke_access` khởi đầu trống. [Bootstrap](../Tests/bootstrap.php) kiểm tra driver PDO và truy vấn tên DB thực, chạy migration lõi, tạo 10 bảng, chạy từng bộ test, gỡ 10 bảng theo thứ tự ngược và kiểm tra bảng users vẫn còn. Trên MySQL phải giới hạn danh sách bảng theo schema hiện tại để tránh đếm lẫn các DB khác. Không đặt TSH_SMOKE_DRIVER thì các lệnh PHP độc lập vẫn dùng SQLite trong bộ nhớ.
- `tsh_smoke_app` dùng `php artisan migrate --force`, fixture hai nhân viên và hai dự án. [Kiểm tra HTTP](../Tests/docker/http.sh) xác minh khách bị chuyển hướng, đăng nhập có CSRF, hiển thị cả hai dự án, POST 09:00–10:00 và đọc lại mô tả cùng tổng một giờ. Với 8 migration của module, chạy `php artisan migrate:rollback --step=8 --force`. Không in thông tin đăng nhập.
- Lệnh tự gọi `docker compose down --volumes --rmi local` trong phạm vi dự án thử. Không chạy lệnh dọn toàn máy.

## Trích log lần chạy sạch

Thời gian UTC tương ứng 23:44:35–23:45:12 giờ Việt Nam. Log rút gọn giữ dòng đầu và cuối của từng lượt Artisan, kết quả PDO, HTTP và dọn dẹp. Ba số đếm cuối là tài nguyên còn lại trong Docker Engine tạm.

```text
28.3.3 linux x86_64
Docker Compose version v2.36.2
Project tshw1-ea59b910b5b3
Wed Dec 23 16:44:35 UTC 2026
 Network tshw1-ea59b910b5b3_default  Created
 Container tshw1-ea59b910b5b3-pgsql-1  Healthy
 Container tshw1-ea59b910b5b3-mysql-1  Healthy
 Container tshw1-ea59b910b5b3-erp-1  Healthy
 Container tshw1-ea59b910b5b3-mysql-1  Healthy
 Container tshw1-ea59b910b5b3-pgsql-1  Healthy
pgsql-1  | 2026-12-23 16:44:36.824 UTC [42] LOG:  database system is ready to accept connections
pgsql-1  | 2026-12-23 16:44:37.070 UTC [1] LOG:  database system is ready to accept connections
mysql-1  | 2026-12-23T16:44:42.442906Z 0 [System] [MY-010931] [Server] /usr/sbin/mysqld: ready for connections. Version: '8.4.13'  socket: '/var/run/mysqld/mysqld.sock'  port: 3306  MySQL Community Server - GPL.
Laravel Framework 13.46.0
PHP 8.4.27 (cli) (built: Oct 22 2026 12:27:15) (NTS)
=== mysql verify ===
PDO mysql 8.4.13 database=tsh_smoke_verify
OK  all module migrations up (7 files, 10 tables)
OK  all module migrations down (0 tsh_ tables, users retained)
43 checks passed.
=== mysql approval-access ===
PDO mysql 8.4.13 database=tsh_smoke_access
OK  all module migrations up (7 files, 10 tables)
OK  all module migrations down (0 tsh_ tables, users retained)
19 checks passed.
=== pgsql verify ===
PDO pgsql 16.16 database=tsh_smoke_verify
OK  all module migrations up (7 files, 10 tables)
OK  all module migrations down (0 tsh_ tables, users retained)
43 checks passed.
=== pgsql approval-access ===
PDO pgsql 16.16 database=tsh_smoke_access
OK  all module migrations up (7 files, 10 tables)
OK  all module migrations down (0 tsh_ tables, users retained)
19 checks passed.
=== mysql tsh_smoke_app ===
  2026_12_23_000001_create_timesheet_drafts ..................... 78.43ms DONE
  2026_12_23_000007_create_tsh_billing_lines .................... 28.59ms DONE
mysql /modules/timesheets HTTP 302
mysql /login HTTP 200
mysql /login HTTP 302
mysql /modules/timesheets HTTP 200
mysql /modules/timesheets/entries HTTP 302
mysql /modules/timesheets HTTP 200
mysql login, CSRF, two projects and 60-minute draft OK
  2026_12_23_000007_create_tsh_billing_lines ..................... 6.75ms DONE
  2026_12_23_000001_create_timesheet_drafts ..................... 11.37ms DONE
=== pgsql tsh_smoke_app ===
  2026_12_23_000001_create_timesheet_drafts ..................... 21.81ms DONE
  2026_12_23_000007_create_tsh_billing_lines ..................... 6.95ms DONE
pgsql /modules/timesheets HTTP 302
pgsql /login HTTP 200
pgsql /login HTTP 302
pgsql /modules/timesheets HTTP 200
pgsql /modules/timesheets/entries HTTP 302
pgsql /modules/timesheets HTTP 200
pgsql login, CSRF, two projects and 60-minute draft OK
  2026_12_23_000007_create_tsh_billing_lines ..................... 8.71ms DONE
  2026_12_23_000001_create_timesheet_drafts ..................... 12.75ms DONE
Wed Dec 23 16:45:12 UTC 2026
T001 smoke passed
 Container tshw1-ea59b910b5b3-erp-1  Removed
 Container tshw1-ea59b910b5b3-pgsql-1  Removed
 Container tshw1-ea59b910b5b3-mysql-1  Removed
 Network tshw1-ea59b910b5b3_default  Removed
containers=0 volumes=0 networks=0
```

Giới hạn của lần chạy gồm kiểm tra HTTP qua curl, chưa đo tải đồng thời hay thử trình duyệt trên từng thiết bị. Kết quả chỉ xác nhận T001 và các ca trong [ma trận](../Tests/test-matrix.md). Phê duyệt G0–G1 và dữ liệu thật vẫn cần xác nhận riêng.
## Kiểm thử bổ sung TV3

Bộ kiểm thử BillingAndCorrectionTest.php đạt 11/11 trên SQLite, MySQL 8.4.13 và PostgreSQL 16.16 trong Docker. Mỗi hệ dùng cơ sở dữ liệu thử riêng và hoàn tác 10 bảng Timesheets sau kiểm tra.

Từ gốc repo, khi đã có image PHP timesheets-local-php:dev và bản ERP.Core có vendor, chạy PowerShell với đường dẫn ERP.Core của bạn.

```powershell
docker build -t timesheets-tv3-dbtest:local -f Modules/Timesheets/Tests/docker/Dockerfile.tv3 Modules/Timesheets/Tests/docker
./Modules/Timesheets/Tests/docker/test-tv3.ps1 -Framework "C:\duong-dan\ERP.Core"
```

Script tạo container MySQL và PostgreSQL trên mạng riêng, chạy kiểm thử rồi dọn container và mạng do script tạo. Kết quả xác minh truy vấn và các ca thử cục bộ. Chưa kiểm tra API Invoicing thật, chứng từ bù hoặc tải đồng thời.

### Rà soát trước khi tích hợp

Ba lượt chạy liên tiếp đạt trên cùng bản mã. Mỗi lượt gồm kiểm tra cú pháp PHP, 51/51 kiểm tra Timesheets, 19/19 kiểm tra phân quyền và 11/11 kiểm tra TV3 trên SQLite. Bộ TV3 đạt thêm 11/11 trên MySQL 8.4.13 và 11/11 trên PostgreSQL 16.16 trong mỗi lượt. Kết quả không xác nhận tích hợp Invoicing thật.

### Rà soát bản mã 9880a3a

Ba lượt Docker SQLite đều đạt 51/51 Timesheets, 19/19 phân quyền, 24/24 cầu nối T007, 26/26 mô phỏng nguồn và 58/58 điều chỉnh, hóa đơn. Python đạt 29/29 mỗi lượt. Kiểm tra bổ sung TV3 đạt 58/58 trên MySQL 8.4.13 và PostgreSQL 16.16. Các bộ thử dùng dữ liệu cách ly, chưa xác minh kết nối với các phân hệ thật.

Script smoke hiện dùng `migrate:rollback --path=Modules/Timesheets/Database/Migrations --force` trong cơ sở dữ liệu thử. Trước và sau khi hoàn tác, [bộ kiểm tra](../Tests/docker/assert-rollback.php) đối chiếu bảng và bản ghi migration lõi, đồng thời xác nhận không còn bảng `tsh_` hoặc migration Timesheets. Lần chạy Docker Compose trên MySQL 8.4.13 và PostgreSQL 16.16 đều hoàn tác 11 migration và giữ nguyên bảng, migration lõi. Artisan có thể báo `Migration not found` cho migration lõi vì đường dẫn rollback chỉ chứa Timesheets. Bộ kiểm tra xác minh các bản ghi lõi vẫn còn.
