# AutoCare Garage

AutoCare Garage là ứng dụng quản lý gara ô tô bằng Laravel. Khách hàng quản lý xe, đặt lịch, duyệt báo giá và theo dõi hóa đơn. Quản trị viên quản lý danh mục, phân công kỹ thuật viên và xác nhận thanh toán tiền mặt. Kỹ thuật viên nhận xe, kiểm tra, gửi báo giá và cập nhật tiến độ sửa chữa.

## Bắt đầu ở đây nếu mới nhận dự án

Hướng dẫn này lấy **Windows + Laragon** làm ví dụ. Mục tiêu của lần cài đầu là mở được Trang chủ và đăng nhập bằng tài khoản demo. Chỉ cần **PHP, Composer và MySQL**. Nếu nhận mã nguồn bằng ZIP thì có thể giải nén ngay. Phần build Vite, Cloudinary và SePay có thể làm sau khi web đã chạy.

| Thao tác | Làm ở đâu? |
| --- | --- |
| Khởi động MySQL | Cửa sổ Laragon, bấm **Start All**. |
| Chạy `composer`, `copy` và `php artisan` | Terminal đang mở ở thư mục có file `artisan`. |
| Chạy câu `CREATE DATABASE` | Trong trình quản lý MySQL hoặc sau khi terminal hiện dấu nhắc `mysql>`. |
| Sửa `.env` | Mở file `.env` bằng Notepad hoặc VS Code. |
| Mở dự án | Giữ terminal đang chạy server rồi mở trình duyệt tại `http://127.0.0.1:8000`. |

1. [Chuẩn bị PHP, Composer và MySQL](#1-yêu-cầu-môi-trường).
2. [Làm lần lượt sáu bước cài đặt](#2-cài-đặt-trên-máy-mới).
3. [Đăng nhập tài khoản demo để kiểm tra](#4-tài-khoản-và-hướng-dẫn-sử-dụng).

## Mục lục

1. [Yêu cầu môi trường](#1-yêu-cầu-môi-trường)
2. [Cài đặt trên máy mới](#2-cài-đặt-trên-máy-mới)
3. [Build frontend với Vite](#3-build-frontend-với-vite)
4. [Tài khoản và hướng dẫn sử dụng](#4-tài-khoản-và-hướng-dẫn-sử-dụng)
5. [Cloudinary, SePay và OTP demo](#5-cloudinary-sepay-và-otp-demo)
6. [Cấu trúc thư mục](#6-cấu-trúc-thư-mục)
7. [Cơ sở dữ liệu và API](#7-cơ-sở-dữ-liệu-và-api)
8. [Cập nhật dự án và kiểm thử](#8-cập-nhật-dự-án-và-kiểm-thử)
9. [Xử lý lỗi thường gặp](#9-xử-lý-lỗi-thường-gặp)

## 1. Yêu cầu môi trường

| Thành phần | Yêu cầu |
| --- | --- |
| PHP | Từ **8.3** trở lên. Trên Laragon có thể chọn PHP 8.4. PHP CLI cần `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, DOM/XML và các extension Composer yêu cầu. Bật `gd` để chạy các test tạo ảnh giả lập. |
| Composer | **Composer 2.x**. Project khóa Laravel **13.33.0** trong `composer.lock` ở phiên bản mã nguồn được dùng cho tài liệu này. |
| MySQL | Dùng **MySQL 8.0.16 trở lên** để thực thi ràng buộc `CHECK`. Bản Garage trước đó đã được kiểm thử trên **MySQL 8.4**. |
| Git | Dùng để clone và cập nhật từ GitHub. Có thể giải nén ZIP mã nguồn để cài thủ công. |
| Node.js và npm | Chỉ cần khi build Vite. Dùng **Node.js 22.13+ trong nhánh 22**, hoặc **Node.js 24 LTS**, để đáp ứng yêu cầu của các gói đã khóa. |
| Trình duyệt | Chrome, Edge hoặc Firefox. Bootstrap và Bootstrap Icons của giao diện được tải từ CDN, nên trình duyệt cần truy cập được CDN để hiện đầy đủ giao diện. |

### Chuẩn bị Windows từ đầu

1. Cài Laragon, mở ứng dụng rồi bấm **Start All** để khởi động MySQL. Nếu thiếu PHP tương thích hoặc MySQL, dùng **Menu → Tools → Quick add** để thêm. Sau khi có PHP 8.3 trở lên, chọn phiên bản đó tại **Menu → PHP → Version**. [Cài Laragon](https://laragon.org/docs/install) · [Thêm PHP và MySQL trong Laragon](https://laragon.org/docs/operations)
2. Bấm **Terminal** trong Laragon. Chạy `php -v` và `composer -V`. Nếu terminal chưa nhận Composer, dùng trình cài Composer cho Windows, trỏ tới `php.exe` của bản PHP đã chọn trong Laragon, rồi đóng và mở lại terminal. [Tải Composer](https://getcomposer.org/download/)
3. Nếu dùng Git để clone, kiểm tra `git --version`. Có thể tải ZIP từ GitHub và bỏ qua Git nếu chỉ cần chạy thử lần đầu.

Dùng `copy` trong tab Cmder chạy CMD và `Copy-Item` trong PowerShell.

Kiểm tra công cụ trước khi cài.

```text
php -v
php --ini
php -m
composer -V
git --version
```

`php --ini` cho biết file cấu hình mà PHP chạy trong terminal đang đọc. Nếu có nhiều bản PHP, dùng `where.exe php` trên Windows để kiểm tra terminal đang gọi bản nào. Trên macOS/Linux dùng `command -v php`.

## 2. Cài đặt trên máy mới

### Bước 1. Lấy mã nguồn

Trong Cmder hoặc PowerShell, mở thư mục muốn chứa dự án rồi chạy.

```cmd
git clone --branch master https://github.com/Taind1326/Open-Source-Gara.git
cd Open-Source-Gara
```

Nếu tải ZIP từ GitHub, giải nén toàn bộ và tìm thư mục có **`artisan`, `composer.json` và `.env.example`**. Một số ZIP có thêm thư mục cấp ngoài. Các lệnh của dự án phải chạy trong thư mục có `artisan`.

Ví dụ, nếu đã giải nén dự án vào `C:\laragon\www\Do_an`, chạy trong terminal Laragon.

```cmd
cd /d C:\laragon\www\Do_an
dir /a
```

Lệnh `cd /d` dùng cho CMD hoặc Cmder chạy CMD. Trong PowerShell dùng `Set-Location C:\laragon\www\Do_an` rồi `Get-ChildItem -Force`. Thay đường dẫn bằng vị trí dự án thật trên máy.

### Bước 2. Cài thư viện và tạo `.env`

```text
composer install
composer check-platform-reqs
```

`composer install` cài thư viện theo `composer.lock` để các máy dùng cùng phiên bản. Sau khi cài, thư mục `vendor/` được tạo trên máy.

Sao chép mẫu cấu hình **một lần** nếu chưa có `.env`. Chọn đúng lệnh theo terminal.

| Terminal | Lệnh |
| --- | --- |
| CMD hoặc Cmder đang chạy CMD | `copy .env.example .env` |
| PowerShell | `Copy-Item .env.example .env` |
| Bash, Git Bash, macOS/Linux | `cp .env.example .env` |

Giữ nguyên file `.env` nếu máy đã có cấu hình riêng. Tạo app key khi `APP_KEY` trong file mới còn trống.

```text
php artisan key:generate
```

### Bước 3. Tạo database MySQL trống

Nếu dùng Workbench hoặc HeidiSQL, kết nối tới MySQL và mở tab chạy câu lệnh. Nếu dùng phpMyAdmin, mở tab **SQL**. Cũng có thể dùng ngay **Terminal** của Laragon.

```cmd
mysql -h 127.0.0.1 -P 3306 -u root -p
```

Thay tài khoản và cổng theo máy nếu khác. Khi MySQL hỏi mật khẩu, nhập mật khẩu MySQL rồi nhấn Enter. Nếu tài khoản thật sự dùng mật khẩu trống, nhấn Enter. Sau khi thấy `mysql>`, chạy câu lệnh sau.

```sql
CREATE DATABASE IF NOT EXISTS quanly_garage
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Khi đã tạo database, gõ `exit` rồi nhấn Enter để quay lại terminal bình thường nếu đang ở dấu nhắc `mysql>`. Các lệnh `php artisan` ở bước tiếp theo chạy ở terminal bình thường.

Nếu máy đã có database `quanly_garage` với dữ liệu khác, thay tên trong câu `CREATE DATABASE` bằng `quanly_garage_demo` và đặt `DB_DATABASE=quanly_garage_demo`. Tài khoản MySQL được cấu hình bên dưới cần quyền tạo bảng, tạo chỉ mục và ghi dữ liệu trong database đã chọn.

### Bước 4. Cấu hình `.env`

Mở file `.env` ở thư mục gốc dự án. Trên Windows có thể gõ `notepad .env` trong terminal. Tìm và sửa từng dòng tương ứng, giữ nguyên `APP_KEY` đã tạo ở Bước 2 và các dòng cấu hình khác. Lưu file với đúng tên `.env`.

```dotenv
APP_NAME="AutoCare Garage"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_LOCALE=vi
APP_TIMEZONE=Asia/Ho_Chi_Minh

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=quanly_garage
DB_USERNAME=root
DB_PASSWORD=
DB_TIMEZONE="+07:00"

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

CLOUDINARY_ENABLED=false
```

- `DB_HOST`, `DB_PORT`, `DB_USERNAME` và `DB_PASSWORD` phải khớp với MySQL của máy. `DB_PASSWORD=` chỉ phù hợp khi tài khoản MySQL thực sự dùng mật khẩu trống. Nếu mật khẩu có khoảng trắng hoặc dấu `#`, đặt giá trị trong dấu ngoặc kép.
- `DB_DATABASE` phải đúng tên database đã tạo. Một số máy phân biệt chữ hoa và chữ thường trong tên database và bảng.
- Dùng cùng URL trong trình duyệt và `APP_URL`. Ví dụ khi dùng `127.0.0.1`, mở web bằng `127.0.0.1` xuyên suốt để tránh lệch cookie hoặc đường dẫn ảnh.
- `.env` chứa cấu hình riêng của máy. Chỉ chia sẻ `.env.example` với giá trị mẫu, giữ app key, mật khẩu, API Secret và token trong `.env` local.

### Bước 5. Tạo bảng và nạp dữ liệu mẫu

```text
php artisan config:clear
php artisan migrate --seed
php artisan migrate:status
```

`migrate` tạo bảng, khóa chính, khóa ngoại, chỉ mục và các ràng buộc dữ liệu từ `database/migrations/`. `--seed` gọi `DatabaseSeeder`, đọc `database/seeders/data/garage-demo.json` và nạp dữ liệu demo.

Nếu đã chạy migration trên một database nghiệp vụ trống và chỉ cần nạp dữ liệu mẫu, chạy riêng.

```text
php artisan db:seed
```

Seeder chỉ nạp ở `local` hoặc `testing`. Nếu bất kỳ bảng nghiệp vụ nào đã có dữ liệu, seeder bỏ qua toàn bộ lượt nạp để tránh ghi đè. Dữ liệu mẫu có **386 dòng trong 13 bảng nghiệp vụ**. Ngày của lịch mẫu được tính theo ngày chạy seeder tại múi giờ Việt Nam.

### Bước 6. Tạo liên kết ảnh và chạy web

```text
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

`storage:link` nối `public/storage` với `storage/app/public` để trình duyệt truy cập ảnh upload local. Khi terminal hiện địa chỉ server, giữ cửa sổ đó mở và truy cập [http://127.0.0.1:8000](http://127.0.0.1:8000).

**Kiểm tra lần cài đầu**

1. Trang chủ AutoCare Garage mở được.
2. Vào **Dịch vụ** và thấy danh sách dữ liệu mẫu.
3. Vào **Đăng nhập**, dùng `admin@garage.com` và mật khẩu demo `Admin@123`. Sau khi đăng nhập thành công, ứng dụng chuyển tới `/admin`.

Nếu Trang chủ mở được nhưng danh sách trống hoặc tài khoản demo không đăng nhập được, xem kết quả `php artisan migrate --seed` và kiểm tra lại `DB_DATABASE` trong `.env`.

Nếu cổng 8000 đang bận, dùng `--port=8001` và đổi `APP_URL=http://127.0.0.1:8001`. Sau khi đổi `.env`, chạy `php artisan config:clear` và khởi động lại tiến trình đang phục vụ web. Dùng `Ctrl + C` để dừng server.

Nếu chạy dự án qua Apache của Laragon, cấu hình document root về thư mục **`public/`** của dự án và đặt `APP_URL` theo địa chỉ virtual host. Cách `php artisan serve` ở trên dùng server local riêng, chỉ cần Laragon hoặc công cụ tương đương chạy MySQL.

## 3. Build frontend với Vite

Các layout chính trong bản hiện tại dùng Blade, Bootstrap qua CDN và các file được phục vụ trực tiếp từ `public/css`, `public/js`, `public/images`. Cài theo Mục 2 là đủ để chạy các màn hình chính. Khi cần build bộ tài nguyên Vite từ `resources/css/app.css` và `resources/js/app.js`, chạy tại thư mục có `package.json`.

```text
node -v
npm -v
npm ci
npm run build
```

`npm ci` cài phiên bản đã khóa trong `package-lock.json`. Lệnh build tạo tài nguyên và manifest trong `public/build/`. Cấu hình Vite nằm ở `vite.config.js`. Plugin font lấy Instrument Sans từ Bunny Fonts nên môi trường build cần truy cập được nguồn font. Build cũng cần truy cập registry npm trong bước cài thư viện.

Khi phát triển tài nguyên Vite, có thể chạy `npm run dev` ở terminal riêng. Các thay đổi CSS/JS đặt trực tiếp trong `public/` có thể kiểm tra bằng cách tải lại trang. Dùng `Ctrl + F5` nếu trình duyệt còn giữ bản cũ.

Để chuyển dự án cho máy khác, giữ `composer.lock`, `package-lock.json`, `.env.example` và ảnh tĩnh trong mã nguồn. Máy đích tạo lại `vendor/`, `node_modules/`, `public/build/` khi cần. Các thư mục sinh tự động này đã nằm trong `.gitignore`.

## 4. Tài khoản và hướng dẫn sử dụng

### Tài khoản demo

Các tài khoản sau có sau khi seed vào database trống.

| Vai trò | Email | Mật khẩu demo | Trang chính |
| --- | --- | --- | --- |
| Quản trị viên | `admin@garage.com` | `Admin@123` | `/admin` |
| Kỹ thuật viên | `ktv@garage.com` | `Ktv@123` | `/ktv/lich-hen` |
| Khách hàng | `user@garage.com` | `User@123` | Trang chủ |

Đăng nhập tại `/dang-nhap`. Ô **Ghi nhớ đăng nhập** duy trì đăng nhập bằng cookie và token trong cột `TAIKHOAN.remember_token`. Khi đổi vai trò để demo, đăng xuất trước hoặc mở các hồ sơ trình duyệt riêng để dễ thao tác.

### Đường dẫn chức năng

| Khu vực | Đường dẫn tiêu biểu |
| --- | --- |
| Công khai | `/`, `/gioi-thieu`, `/dich-vu`, `/lien-he` |
| Xác thực và hồ sơ | `/dang-nhap`, `/dang-ky`, `/tai-khoan` |
| Khách hàng | `/xe-cua-toi`, `/dat-lich`, `/lich-hen`, `/hoadon` |
| Kỹ thuật viên | `/ktv/lich-hen` |
| Quản trị | `/admin`, `/admin/lich-hen`, `/loaidichvu`, `/dichvu`, `/phutung`, `/admin/hoadon`, `/admin/thongke` |

Xem danh sách đầy đủ route và middleware.

```text
php artisan route:list -v
```

### Quy trình demo một lịch hẹn

1. **Khách hàng** đăng nhập, mở **Xe của tôi** để tạo hoặc chọn xe, sau đó vào **Đặt lịch**. Chọn dịch vụ, ngày và khung giờ còn chỗ, rồi lưu lịch.
2. **Admin** mở **Quản lý lịch hẹn**, xem chi tiết và phân công kỹ thuật viên. Để dùng tài khoản `ktv@garage.com` ở bước tiếp theo, chọn đúng kỹ thuật viên tương ứng với tài khoản này.
3. **Kỹ thuật viên được phân công** mở lịch, xác nhận nhận xe, lập phiếu kiểm tra rồi gửi khách xác nhận. Nút nhận xe sử dụng được từ ngày hẹn trở đi. Khi demo liền mạch, dùng lịch mẫu đã đến ngày hoặc đặt lịch trong ngày còn khung giờ phù hợp.
4. **Khách hàng** mở chi tiết lịch và xác nhận hạng mục, chi phí.
5. **Kỹ thuật viên** bắt đầu sửa, hoàn thành và xác nhận đã kiểm tra cuối. Hệ thống tạo hóa đơn.
6. **Khách hàng** mở hóa đơn và chọn thanh toán tiền mặt. **Admin** mở hóa đơn tương ứng để xác nhận đã nhận tiền. Khách kiểm tra lại trạng thái hóa đơn và lịch hẹn.

| Dữ liệu có sẵn sau khi seed | Dùng để demo |
| --- | --- |
| Lịch hẹn số 12 | Luồng xác nhận phiếu và đổi 50 điểm để giảm 5% trên hạng mục dịch vụ đủ điều kiện. Dùng tài khoản khách sở hữu lịch. |
| Lịch hẹn số 20 | Trường hợp bảo hành với hóa đơn nguồn số 23. |
| Hóa đơn số 107 | Yêu cầu thanh toán tiền mặt đang chờ Admin xác nhận. Admin mở `/admin/hoadon/107`. |

Có thể demo CRUD bằng cách tạo mới một **Loại dịch vụ** và một **Dịch vụ** thuộc loại đó. Thử tìm kiếm và sửa thông tin, sau đó xóa dịch vụ mới trước khi xóa loại. Dùng bản ghi mới để thao tác xóa mà không vướng lịch hẹn hoặc hóa đơn đã liên kết.

## 5. Cloudinary, SePay và OTP demo

### 5.1. Ảnh dịch vụ và Cloudinary

Mặc định `CLOUDINARY_ENABLED=false`. Khi Admin tải ảnh dịch vụ, Laravel lưu ảnh vào `storage/app/public/dich-vu/`. Trình duyệt đọc ảnh qua `public/storage`. Form chấp nhận JPG, JPEG, PNG hoặc WebP, tối đa **2 MB** mỗi ảnh.

Muốn dùng Cloudinary, lấy **Cloud Name**, **API Key** và **API Secret** từ tài khoản quản trị Cloudinary, rồi điền trong `.env`.

```dotenv
CLOUDINARY_ENABLED=true
CLOUDINARY_CLOUD_NAME=
CLOUDINARY_API_KEY=
CLOUDINARY_API_SECRET=
```

```text
php artisan config:clear
```

Vào **Admin → Quản lý dịch vụ → Sửa dịch vụ**, chọn ảnh rồi lưu. Laravel upload ảnh, nhận URL HTTPS và ghi vào `DICHVU.HinhAnh`. Đối chiếu ảnh trên trang **Dịch vụ** và trong **Media Library** của Cloudinary. Ảnh mới dùng tiền tố `garage-dich-vu-`.

Khi chuyển sang máy khác, URL của ảnh Cloudinary phải có trong dữ liệu `DICHVU.HinhAnh` ở máy đích. Nếu hai máy chạy database local riêng, có thể upload ảnh lại, cập nhật URL tương ứng, hoặc chuyển dữ liệu qua bản sao lưu MySQL. Ảnh upload local cần được chép từ `storage/app/public/dich-vu/` của máy cũ nếu muốn giữ ảnh đó.

Ảnh tĩnh của **Trang chủ** và **Giới thiệu** nằm trong Git tại `public/images/home/` và `public/images/about/`. Banner trang Dịch vụ có thể đặt tại `public/images/services/banner.jpg`. Đặt đúng tên và phần mở rộng mà Blade đang đọc.

### 5.2. Thanh toán chuyển khoản qua SePay

Luồng tiền mặt chạy với cấu hình cơ bản. Để demo chuyển khoản, dùng tài khoản SePay có quyền đọc giao dịch và cấu hình thông tin ngân hàng nhận tiền trong `.env`.

```dotenv
SEPAY_API_BASE_URL=https://userapi.sepay.vn/v2
SEPAY_API_TOKEN=
SEPAY_BANK_ACCOUNT_ID=
SEPAY_BANK_ACCOUNT=
SEPAY_BANK_CODE=
SEPAY_BANK_BIN=
SEPAY_BANK_HOLDER=
```

| Biến | Ý nghĩa |
| --- | --- |
| `SEPAY_API_TOKEN` | Token gọi User API của SePay. |
| `SEPAY_BANK_ACCOUNT_ID` | ID tài khoản ngân hàng được SePay cấp trong hệ thống. |
| `SEPAY_BANK_ACCOUNT` | Số tài khoản ngân hàng được hiển thị trong QR và dùng khi đối soát. |
| `SEPAY_BANK_CODE`, `SEPAY_BANK_BIN` | Mã ngân hàng và mã BIN tương ứng. |
| `SEPAY_BANK_HOLDER` | Tên chủ tài khoản. Có thể bọc trong dấu ngoặc kép nếu có khoảng trắng. |

ID tài khoản SePay và số tài khoản trên QR phải trỏ tới cùng tài khoản ngân hàng. Hoàn tất migration trước để có bảng `SEPAY_SYNC_STATE`. Sau khi lưu `.env`, khởi tạo mốc đồng bộ một lần.

```text
php artisan config:clear
php artisan sepay:sync --initialize
```

Sau khi thấy thông báo khởi tạo thành công, mở terminal riêng tại cùng thư mục dự án và giữ scheduler chạy trong lúc demo.

```text
php artisan schedule:work
```

Khi muốn kiểm tra đồng bộ thủ công, chạy `php artisan sepay:sync`. Trang QR hiển thị mã VietQR theo thông tin giao dịch và dùng AJAX để đọc trạng thái trong database. Luồng chuyển khoản xử lý giao dịch ngân hàng thật. Để minh họa nghiệp vụ thanh toán trên máy demo, có thể dùng luồng tiền mặt.

### 5.3. Quên mật khẩu demo

Trên môi trường `local` hoặc `testing`, có thể thêm `PASSWORD_RESET_DEMO=true` vào `.env` rồi chạy `php artisan config:clear`. Luồng demo dùng mã cố định `123456`. Để `PASSWORD_RESET_DEMO=false` khi cài đặt sử dụng thực tế.

## 6. Cấu trúc thư mục

```text
Open-Source-Gara/
├── app/
│   ├── Http/
│   │   ├── Controllers/          Xác thực, CRUD, đặt lịch, sửa chữa, hóa đơn
│   │   └── Middleware/           CheckRole bảo vệ route theo vai trò
│   ├── Models/                   Các model và quan hệ Eloquent
│   ├── Providers/                Cấu hình khởi tạo dịch vụ của Laravel
│   └── Services/                 Ảnh dịch vụ, mật khẩu, SePay và đối soát
├── bootstrap/                   Khởi tạo ứng dụng và đăng ký middleware
├── config/                      CSDL, session, file storage, đặt lịch, API
├── database/
│   ├── factories/                Tạo dữ liệu phục vụ kiểm thử
│   ├── migrations/               Bảng, khóa, chỉ mục và ràng buộc dữ liệu
│   └── seeders/
│       ├── DatabaseSeeder.php    Nạp dữ liệu demo
│       └── data/garage-demo.json
├── public/
│   ├── index.php                 Điểm vào HTTP của Laravel
│   ├── css/                      CSS giao diện được phục vụ trực tiếp
│   ├── js/                       JavaScript giao diện, AJAX đặt lịch
│   └── images/                   Ảnh tĩnh Trang chủ và Giới thiệu
├── resources/
│   ├── views/                    Blade cho public, auth, admin và KTV
│   ├── css/                      CSS nguồn cho Vite và các màn hình
│   └── js/                       JavaScript nguồn cho Vite
├── routes/
│   ├── web.php                   Route web, phân quyền và endpoint JSON
│   └── console.php               Lệnh Artisan và lịch đồng bộ SePay
├── storage/
│   ├── app/public/               File upload local công khai
│   └── logs/                     Nhật ký ứng dụng Laravel
├── tests/
│   ├── Feature/                  Kiểm thử xác thực, danh mục và nghiệp vụ
│   └── Unit/                     Kiểm thử đơn vị
├── .env.example                 Mẫu cấu hình cho từng máy
├── artisan                      Lệnh quản trị của Laravel
├── composer.json                Phụ thuộc PHP và lệnh Composer
├── composer.lock                Phiên bản phụ thuộc PHP đã khóa
├── package.json                 Lệnh npm và phụ thuộc frontend
├── package-lock.json            Phiên bản phụ thuộc frontend đã khóa
└── vite.config.js               Điểm vào và cấu hình build frontend
```

## 7. Cơ sở dữ liệu và API

Project chạy **MySQL**. Khi dựng mới bằng đầy đủ migration, database có **26 bảng**, gồm 13 bảng nghiệp vụ, 4 bảng hỗ trợ ứng dụng và 9 bảng hệ thống Laravel tính cả `migrations`.

| Nhóm nghiệp vụ | Bảng |
| --- | --- |
| Tài khoản và xe | `TAIKHOAN`, `XE` |
| Danh mục | `LOAIDICHVU`, `DICHVU`, `PHUTUNG` |
| Đặt lịch và điều phối | `LICHHEN`, `CHITIETLICHHEN`, `PHANCONG` |
| Kiểm tra và sửa chữa | `PHIEUKIEMTRA`, `PHIEUSUACHUA` |
| Hóa đơn và giao dịch | `HOADON`, `CTHOADON`, `THANHTOAN` |

Bốn bảng hỗ trợ của ứng dụng là `booking_slots`, `contact_messages`, `demo_password_resets` và `SEPAY_SYNC_STATE`. Tài khoản đăng nhập nghiệp vụ nằm trong `TAIKHOAN`.

Các endpoint JSON dùng trong giao diện web được khai báo tại `routes/web.php` và yêu cầu đăng nhập với quyền khách hàng.

| Endpoint | Cách dùng |
| --- | --- |
| `GET /dat-lich/khung-gio?NgayHen=YYYY-MM-DD` | JavaScript gửi ngày hẹn bằng `fetch()` và cập nhật các khung giờ ngay trên form đặt lịch. |
| `GET /hoadon/{maHD}/trang-thai-thanh-toan` | Trang QR dùng `fetch()` để lấy trạng thái hóa đơn thuộc tài khoản khách đang đăng nhập. |

Tích hợp ngoài gồm Cloudinary để tải ảnh, SePay để lấy và đối soát giao dịch, VietQR để hiển thị ảnh mã chuyển khoản và bản đồ Google Maps nhúng tại trang Liên hệ.

## 8. Cập nhật dự án và kiểm thử

### Cập nhật trên máy đang dùng phiên bản cũ

Kiểm tra trạng thái Git, lưu hoặc commit phần đang sửa của mình trước khi kéo code mới.

```text
git status --short
git pull --ff-only origin master
composer install
php artisan config:clear
php artisan migrate
php artisan view:clear
```

Khi Git báo nhánh đã phân kỳ, xem các commit ở hai phía trước khi tích hợp. Nếu database cũ có lịch sử migration đầy đủ, `migrate` chỉ chạy các migration còn thiếu, bao gồm migration thêm token ghi nhớ đăng nhập. Giữ `.env` và `APP_KEY` đang dùng. Nếu thay đổi phụ thuộc Vite hoặc chuẩn bị bản build, chạy thêm `npm ci` và `npm run build`.

### Database đã nhập từ SQL cũ

Ưu tiên cài mới bằng quy trình ở Mục 2. Nếu phải giữ database đã nhập, sao lưu và thử trên bản sao trước, trỏ `DB_DATABASE` về bản sao, rồi rà lịch sử migration.

```text
php artisan config:clear
php artisan migrate:status
```

Migration `2026_12_04_114806_create_garage_tables.php` dừng khi phát hiện bảng nghiệp vụ trùng tên. Sau khi đối chiếu cấu trúc, chỉ áp dụng migration bổ sung tương ứng với phần thực sự còn thiếu. Ví dụ, nếu bảng `TAIKHOAN` đã có và còn thiếu `remember_token`, chạy riêng lệnh dưới đây.

```text
php artisan migrate --path=database/migrations/2026_12_15_120000_add_remember_token_to_tai_khoan.php
```

| Phần cần bổ sung | Migration cần đối chiếu |
| --- | --- |
| Quản lý phiên, cache và hàng đợi mặc định | Các migration `0001_01_01_*`. Mỗi file có thể tạo nhiều bảng, nên kiểm tra tất cả bảng trong file trước khi chạy. |
| Khóa theo khung giờ, liên hệ và OTP demo | `2026_10_11_004358_create_booking_slots_table.php`, `2026_10_14_000001_create_contact_messages_table.php`, `2026_10_17_000001_create_demo_password_resets_table.php` |
| Chuyển mật khẩu cũ sang hash | `2026_12_04_114807_hash_legacy_garage_passwords.php` |
| Cột giao dịch và trạng thái SePay | `2026_12_09_145405_add_sepay_tracking_to_thanh_toan.php` |
| Ghi nhớ đăng nhập | `2026_12_15_120000_add_remember_token_to_tai_khoan.php` |

Dùng `php artisan migrate --path=database/migrations/<tên-file>` cho migration cụ thể sau khi kiểm tra các bảng và cột liên quan. Với database có dữ liệu cần giữ, dùng backup và migration tăng dần. `migrate:fresh` xóa toàn bộ bảng trong database đích nên chỉ dùng cho database thử nghiệm có thể xóa.

### Chạy kiểm thử tự động

1. Tạo database MySQL riêng có tên kết thúc bằng `_test`, ví dụ `quanly_garage_test`.
2. Sao chép `.env` của máy thành `.env.testing`. Đặt `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_DATABASE=quanly_garage_test`. Giữ thông tin MySQL phù hợp và bỏ token, API Secret thật khỏi cấu hình test.
3. Chạy các lệnh sau trong thư mục dự án.

```text
php artisan config:clear
php artisan migrate --env=testing
php artisan test
```

Bộ kiểm thử tạo dữ liệu theo tình huống trong transaction và rollback sau khi chạy. Có test cho Auth, ghi nhớ đăng nhập, phân quyền, CRUD, tìm kiếm và phân trang, dữ liệu lịch hẹn, thanh toán và upload ảnh. Các test Cloudinary và SePay dùng phản hồi HTTP giả lập. Giữ `.env.testing` chứa cấu hình local ở máy, đưa bộ test và các file cấu hình mẫu cần thiết vào Git.

### Lưu ý khi triển khai lên máy chủ

Đặt document root của web server vào `public/`, cấp quyền ghi cho `storage/` và `bootstrap/cache/`, cấu hình HTTPS và `APP_URL` theo tên miền. Dùng `APP_ENV=production`, `APP_DEBUG=false`, tắt OTP demo và tạo tài khoản quản trị riêng. Nếu bật thanh toán SePay, cấu hình Laravel Scheduler trên máy chủ. `php artisan serve` dùng để chạy local.

## 9. Xử lý lỗi thường gặp

| Hiện tượng | Cách kiểm tra |
| --- | --- |
| `Could not open input file: artisan` | Mở đúng thư mục gốc có file `artisan`. ZIP GitHub có thể chứa thêm một thư mục cấp ngoài. |
| `New-Item` hoặc `Copy-Item` không chạy trong Cmder | Kiểm tra tab đang chạy CMD hay PowerShell. Với CMD dùng `mkdir` và `copy`. |
| Composer báo PHP hoặc extension không phù hợp | Kiểm tra `php -v`, `php --ini`, `php -m`, `composer check-platform-reqs`. Chọn lại PHP đúng phiên bản trong Laragon và mở terminal mới. |
| `could not find driver` | Bật `pdo_mysql` trong PHP CLI. Xem file cấu hình đang dùng bằng `php --ini`. |
| `Connection refused`, `Access denied` hoặc `Unknown database` | Kiểm tra MySQL đang chạy, cổng, tên database và thông tin tài khoản trong `.env`. Chạy lại `php artisan config:clear`. |
| `No application encryption key has been specified` | Kiểm tra đã có `.env`. Với bản cài mới, chạy `php artisan key:generate` rồi xóa cache cấu hình. |
| Thiếu bảng `sessions`, `contact_messages` hoặc cột `remember_token` | Xem `php artisan migrate:status`. Chạy migration tương ứng theo loại database ở Mục 8. |
| Seeder báo database Garage đã có dữ liệu | Seeder đã bỏ qua. Tạo database demo mới nếu muốn bộ dữ liệu gốc, hoặc sử dụng dữ liệu đang có. |
| Lỗi `419 Page Expired` | Dùng thống nhất một địa chỉ truy cập, kiểm tra cấu hình session, chạy đủ migration và mở lại trang đăng nhập. |
| Ảnh local không hiện | Chạy `php artisan storage:link`, kiểm tra file thực tế trong `storage/app/public/dich-vu/` và sửa `APP_URL` theo URL đang mở. |
| Trang bạn cùng nhóm không hiện ảnh Cloudinary đã upload | Kiểm tra URL trong `DICHVU.HinhAnh` ở database máy bạn ấy. Cùng cấu hình Cloudinary vẫn cần cùng URL ảnh ở dữ liệu của dịch vụ. |
| Banner hoặc ảnh Trang chủ không hiện | Kiểm tra các file ảnh đã được tải cùng mã nguồn, đúng tên và đúng thư mục trong `public/images/`. |
| CSS chưa đổi sau khi cập nhật | Tải lại bằng `Ctrl + F5`. Nếu có sửa Blade, chạy `php artisan view:clear`. Nếu đang dùng build Vite, chạy lại `npm run build`. |
| QR SePay chưa sẵn sàng | Kiểm tra cấu hình SePay, migration, kết quả `sepay:sync --initialize` và tiến trình scheduler. |
| `npm ci` báo sai phiên bản Node hoặc không tải được gói | Kiểm tra phiên bản Node theo Mục 1, quyền truy cập npm registry và giữ đúng `package-lock.json` trong repo. |

Khi gặp lỗi Laravel, kiểm tra file log đang ghi trong `storage/logs/` và dòng lỗi ở terminal. Khi chia sẻ log, che token, mật khẩu và API Secret.

## Tài liệu tham khảo

- [Cài đặt và cấu hình Laravel](https://laravel.com/docs/13.x/installation)
- [Triển khai Laravel](https://laravel.com/docs/13.x/deployment)
- [Laravel File Storage](https://laravel.com/docs/13.x/filesystem)
- [Cài thư viện theo Composer lock](https://getcomposer.org/doc/01-basic-usage.md)
- [Yêu cầu môi trường và lệnh build của Vite](https://vite.dev/guide/)
