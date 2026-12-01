# SportZone – Hệ thống Đặt sân Thể thao Theo Khung Giờ (LTW05 – Nhóm 10)

Website quản lý và đặt sân thể thao trực tuyến (Bóng đá mini, Cầu lông, Pickleball) được xây dựng trên **Laravel 13**, **PHP 8.3**, **MySQL/MariaDB**, **Blade**, **JavaScript (Fetch API)** và **Chart.js**.

---

## 1. Công nghệ & Phiên bản

| Thành phần | Phiên bản / Yêu cầu |
|---|---|
| **Framework** | Laravel `13.44.1` (`laravel/laravel ^13.11`) |
| **PHP** | PHP `8.3.36` (yêu cầu `>= 8.2`, bật `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`) |
| **CSDL** | MariaDB `10.11` / MySQL `8.0+` (`ltweb_nhom10`, chuẩn hóa 3NF, `utf8mb4`) |
| **Frontend** | Blade Template, HTML5, CSS3 Responsive (không lỗi cuộn ngang 360px), Vanilla JS + Fetch API, Chart.js `4.4.7` (local) |
| **Thanh toán trực tuyến** | MoMo Sandbox API v2 (`create`, `redirect`, `IPN webhook`, `refund`) |

---

## 2. Hướng dẫn cài đặt và chạy dự án

### Bước 1: Cài đặt thư viện Composer
```bash
composer install
```

### Bước 2: Cấu hình môi trường `.env`
```powershell
copy .env.example .env
php artisan key:generate
```
Cập nhật thông tin kết nối CSDL `ltweb_nhom10` và khóa MoMo Sandbox trong `.env` (tuyệt đối không commit `.env` lên GitHub):
```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ltweb_nhom10
DB_USERNAME=nhom10_app
DB_PASSWORD=MAT_KHAU_CUA_BAN

BOOKING_DEPOSIT_RATE=0.50
MOMO_PARTNER_CODE=...
MOMO_ACCESS_KEY=...
MOMO_SECRET_KEY=...
```
> Tài khoản MySQL quyền tối thiểu (`SELECT, INSERT, UPDATE, DELETE`) có thể tạo bằng tệp [database/tai-khoan.sql](database/tai-khoan.sql).

### Bước 3: Khởi tạo CSDL & dữ liệu mẫu (30 sân, 16 khung giờ, 96 mức giá, đơn mẫu)
```bash
php artisan migrate:fresh --seed
```

### Bước 4: Khởi chạy máy chủ phát triển
```bash
php artisan serve
```
Truy cập: `http://127.0.0.1:8000`

---

## 3. Tài khoản thử nghiệm

| Vai trò | Tên đăng nhập | Mật khẩu | Ghi chú |
|---|---|---|---|
| **Quản trị viên (Chủ sân)** | `admin` | `Admin@123` | Dashboard, CRUD sân/loại sân/khung giờ/bảng giá/khóa sân, miễn trừ vắng mặt, hoàn cọc |
| **Nhân viên sân** | `nhanvien1` | `NhanVien@123` | Xem lượt đặt trong ngày, xác nhận đơn, check-in, đánh dấu vắng mặt |
| **Khách hàng 1** | `khach1` | `Khach@123` | Đặt sân, chọn nhiều khung giờ liên tiếp, cọc 50%, hủy/hoàn cọc, đánh giá |
| **Khách hàng 2** | `khach2` | `Khach@123` | Dùng để kiểm thử IDOR và đặt trùng đồng thời với `khach1` |
| **Khách hàng 3** | `khach3` | `Khach@123` | Tài khoản khách hàng mẫu |

---

## 4. Bảng chức năng và URL chính

| Nhóm chức năng | URL | Vai trò |
|---|---|---|
| Trang chủ SportZone | `/` | Tất cả |
| Danh sách sân (tìm có/không dấu, lọc, sắp xếp, phân trang) | `/san` | Tất cả |
| Chi tiết sân & Lưới lịch đặt sân theo ngày | `/san/{id}` | Tất cả (Đặt cần đăng nhập) |
| Đăng ký / Đăng nhập / Đăng xuất / Đổi mật khẩu | `/dang-ky`, `/dang-nhap`, `/dang-xuat`, `/tai-khoan/doi-mat-khau` | Khách / Thành viên |
| Danh sách & Chi tiết đơn đặt của tôi (Hủy, MoMo, Đánh giá) | `/dat-san-cua-toi`, `/dat-san/{id}` | Khách hàng |
| Điều phối sân trong ngày (Xác nhận, Check-in, Vắng mặt) | `/nhan-vien/dat-san` | Nhân viên, Quản trị |
| Dashboard thống kê Chart.js (Doanh thu, Tỷ lệ lấp đầy) | `/quan-tri` | Quản trị viên |
| Quản lý Loại sân / Sân / Khung giờ / Bảng giá / Khóa bảo trì | `/quan-tri/loai-san`, `/quan-tri/san`, `/quan-tri/khung-gio`, `/quan-tri/bang-gia`, `/quan-tri/khoa-san` | Quản trị viên |
| Quản lý Tài khoản & Ngoại lệ vắng mặt / Đơn & Hoàn cọc / Đánh giá | `/quan-tri/nguoi-dung`, `/quan-tri/dat-san`, `/quan-tri/danh-gia` | Quản trị viên |
| REST API JSON & Bộ kiểm thử HTTP | `/api/san`, `/api/san/{id}`, `/api/san/{id}/lich`, `/api/tinh-gia`, `/api/dat-san` | Công khai / Đã xác thực |

---

## 5. Kiểm thử tự động & Kiểm thử đồng thời

- Chạy toàn bộ bộ kiểm thử chức năng & bảo mật PHPUnit:
  ```bash
  php artisan test
  ```
- Chạy kiểm thử đặt sân trùng đồng thời trên MariaDB thật (2 tiến trình song song):
  ```bash
  php scripts/kiem-thu-dong-thoi.php
  ```
- Kiểm thử REST API & bảo mật bằng VS Code REST Client: mở [api.http](api.http) và [tests/bao-mat.http](tests/bao-mat.http).

---

## 6. Bảng phân công thành viên

| Thành viên | MSSV | Chức năng phụ trách | Nhánh Git | URL chức năng |
|---|---|---|---|---|
| *(Điền thông tin thành viên 1)* | | | | |
| *(Điền thông tin thành viên 2)* | | | | |
| *(Điền thông tin thành viên 3)* | | | | |
| *(Điền thông tin thành viên 4)* | | | | |
