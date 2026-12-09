# Open Source Gara

Ứng dụng quản lý garage ô tô dùng Laravel. Khách hàng quản lý xe, đặt lịch, duyệt hạng mục sửa và xem hóa đơn. Quản trị viên phân công kỹ thuật viên, quản lý dịch vụ và phụ tùng, xác nhận thanh toán tiền mặt và xem thống kê. Kỹ thuật viên nhận xe, lập phiếu kiểm tra và cập nhật tiến độ sửa chữa.

## Yêu cầu

| Thành phần | Phiên bản hoặc cấu hình |
| --- | --- |
| PHP | 8.3 trở lên. Bật PDO MySQL, Mbstring và các extension Composer yêu cầu. Bật GD nếu chạy bộ kiểm thử upload ảnh. |
| Composer | 2.x |
| Laravel | 13.x. Phiên bản cụ thể được khóa trong `composer.lock`. |
| MySQL | 8.0.16 trở lên để thực thi các ràng buộc `CHECK`. Cấu hình đã được thử trên MySQL 8.4. |
| Giao diện | Blade, Bootstrap, CSS và JavaScript trong `public/`. Node.js và npm chỉ cần khi build tài nguyên Vite. |

## Cài đặt mới

1. Clone repo của nhóm hoặc giải nén ZIP và mở terminal tại thư mục chứa `artisan`.

2. Cài thư viện và tạo cấu hình ứng dụng.

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

   Trên PowerShell dùng `Copy-Item .env.example .env`.

3. Tạo một database trống trên MySQL.

   ```sql
   CREATE DATABASE quanly_garage
       CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

   Sửa `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` và `DB_PASSWORD` trong `.env` theo máy. Sau đó tạo bảng, nạp dữ liệu demo và chạy web.

   ```bash
   php artisan migrate
   php artisan db:seed
   php artisan storage:link
   php artisan serve
   ```

4. Mở [http://localhost:8000](http://localhost:8000). Nếu đang chỉnh tài nguyên Vite trong `resources/`, chạy `npm ci` và `npm run build` với phiên bản Node.js được phiên bản Vite đã khóa hỗ trợ.

Seeder chạy ở `local` hoặc `testing` và nạp dữ liệu vào các bảng Garage trống. Ngày demo được tính từ ngày chạy Seeder theo giờ Việt Nam. Tài khoản đăng nhập nằm trong `TAIKHOAN`. Test có thể tạo tài khoản riêng bằng `TaiKhoan::factory()`. Bảng `users` của Laravel đi kèm migration mặc định.

## Tài khoản demo

| Vai trò | Email | Mật khẩu |
| --- | --- | --- |
| Quản trị viên | `admin@garage.com` | `Admin@123` |
| Kỹ thuật viên | `ktv@garage.com` | `Ktv@123` |
| Khách hàng | `user@garage.com` | `User@123` |

Lịch số 12 dùng để thử đổi 50 điểm lấy ưu đãi 5% trên dịch vụ đủ điều kiện. Lịch số 20 dùng hóa đơn số 23 làm nguồn bảo hành. Hóa đơn số 107 có yêu cầu tiền mặt chờ quản trị viên xác nhận. Khách hàng demo xem các lịch thuộc tài khoản của mình. Quản trị viên xem được hóa đơn số 107 trong khu vực quản trị.

Để trình diễn các chức năng mô phỏng trên máy local, có thể đặt `PAYMENT_DEMO=true` để mô phỏng chuyển khoản và `PASSWORD_RESET_DEMO=true` để bật quy trình OTP demo. Cả hai tùy chọn mặc định tắt.

## Khu vực chính

| Đường dẫn | Chức năng |
| --- | --- |
| `/`, `/dich-vu`, `/lien-he` | Trang công khai, danh sách dịch vụ và liên hệ |
| `/dang-nhap`, `/dang-ky`, `/tai-khoan` | Đăng nhập, đăng ký và quản lý tài khoản |
| `/xe-cua-toi`, `/dat-lich`, `/lich-hen`, `/hoadon` | Chức năng khách hàng |
| `/ktv/lich-hen` | Lịch, tiếp nhận xe, kiểm tra và sửa chữa của kỹ thuật viên |
| `/admin`, `/loaidichvu`, `/dichvu`, `/phutung`, `/admin/thongke` | Quản trị, danh mục và thống kê |

Dùng `php artisan route:list -v` để xem route và middleware.

## Database đã nhập từ file SQL cũ

Sao lưu database trước và thử trên bản sao. Các lệnh dưới đây áp dụng khi bản sao đã có đủ **13 bảng nghiệp vụ theo schema SQL của Garage**. Đặt `DB_DATABASE` về bản sao và chạy `php artisan config:clear`. Kiểm tra `php artisan migrate:status` trước khi đi tiếp.

- Kiểm tra các bảng hỗ trợ `sessions`, `cache`, `jobs`, `booking_slots`, `contact_messages` và `demo_password_resets`. Với từng nhóm bảng hỗ trợ chưa có và migration tương ứng còn pending, chạy `php artisan migrate --path=database/migrations/<tên-file>.php`. Ví dụ cho Dashboard:

  ```bash
  php artisan migrate --path=database/migrations/2026_10_14_000001_create_contact_messages_table.php
  ```

- Nếu database đã có dữ liệu tài khoản từ file SQL, chuyển mật khẩu cũ sang hash tại chỗ:

  ```bash
  php artisan migrate --path=database/migrations/2026_12_04_114807_hash_legacy_garage_passwords.php
  ```

  Mật khẩu đã hash được giữ nguyên. Mật khẩu cũ trống, vượt giới hạn bcrypt hoặc chứa ký tự null sẽ cần được đặt lại.

Migration tạo 13 bảng dừng khi phát hiện bảng Garage đã tồn tại. Với bản đã nhập SQL, tiếp tục dùng migration theo đường dẫn cho các thay đổi bổ sung sau khi đối chiếu schema. Chỉ dùng `migrate:fresh` với database thử nghiệm có thể xóa.

## Kiểm thử

Tạo database MySQL **trống và riêng** có hậu tố `_test`, ví dụ `quanly_garage_test`. Sao chép `.env` thành `.env.testing`, đặt `APP_ENV=testing`, `DB_CONNECTION=mysql` và `DB_DATABASE=quanly_garage_test`, rồi chạy:

```bash
php artisan config:clear
php artisan migrate --env=testing
php artisan test
```

Bộ kiểm thử tạo dữ liệu cần thiết trong transaction rồi rollback. Phạm vi gồm đăng nhập và phân quyền, CRUD và phân trang, chủ sở hữu dữ liệu, trạng thái lịch hẹn, sửa chữa, thanh toán, đổi điểm và bảo hành.

## Lỗi thường gặp

| Lỗi | Cách xử lý |
| --- | --- |
| Sai database, lỗi kết nối hoặc `Access denied` | Kiểm tra dịch vụ MySQL và thông tin `DB_*` trong `.env`, sau đó chạy `php artisan config:clear`. |
| `could not find driver` | Bật extension `pdo_mysql` cho PHP CLI. Xem `php -m` để kiểm tra. |
| Thiếu `contact_messages` | Kiểm tra database hiện tại và `php artisan migrate:status`. Với cài đặt mới chạy `php artisan migrate`. Với database nhập từ SQL cũ, chạy migration theo đường dẫn ở trên. |
| Thiếu app key | Chạy `php artisan key:generate`. |
| Ảnh dịch vụ lỗi | Chạy `php artisan storage:link`. Với ảnh demo từng lưu trên máy khác, sao chép thư mục ảnh từ bản sao lưu vào `storage/app/public/dich-vu` hoặc tải ảnh lên lại từ quản trị. |
