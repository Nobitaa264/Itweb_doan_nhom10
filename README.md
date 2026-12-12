# SportZone – Hệ thống Đặt sân Thể thao Theo Khung Giờ (Đề tài LTW05)

Hệ thống quản lý và đặt sân thể thao trực tuyến theo khung giờ (**Bóng đá mini, Cầu lông, Pickleball**) phục vụ đồ án cuối kỳ học phần **Thiết kế và Lập trình Web**. Ứng dụng được phát triển theo kiến trúc **MVC** trên **Laravel 13**, **PHP 8.3**, **MySQL/MariaDB** (chuẩn hóa 3NF), tích hợp **Fetch API (JSON)**, **Chart.js** và cổng thanh toán trực tuyến **VNPay Sandbox**.

---

## Thông tin đồ án & Liên kết triển khai

| Hạng mục | Thông tin chi tiết |
|---|---|
| **Mã & Tên đề tài** | `LTW05` – Đặt sân thể thao theo khung giờ (**SportZone**) |
| **Học phần** | Thiết kế và Lập trình Web – Khoa Toán - Tin, Trường ĐHSP – Đại học Đà Nẵng |
| **Nhóm thực hiện** | Nhóm 10 (`24CNTT2`) |
| **Website triển khai (HTTPS)** | [https://itwebdoannhom10-production.up.railway.app](https://itwebdoannhom10-production.up.railway.app) |
| **Repository GitHub** | [https://github.com/Nobitaa264/Itweb_doan_nhom10](https://github.com/Nobitaa264/Itweb_doan_nhom10) |
| **Mốc lưu trữ Bài tập nhóm 7** | Git tag `btn7` |

---

## 1. Công nghệ sử dụng & Kiến trúc hệ thống

### 1.1. Công nghệ & Phiên bản

| Thành phần | Phiên bản / Cấu hình kỹ thuật |
|---|---|
| **Backend Framework** | Laravel `13.44.1` (`laravel/laravel ^13.11`), kiến trúc MVC kết hợp Service & Policy |
| **Ngôn ngữ máy chủ** | PHP `8.3.36` (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `opcache`) |
| **Cơ sở dữ liệu** | MySQL `8.0+` / MariaDB `10.11` (`utf8mb4_unicode_ci`, chuẩn hóa 3NF, 17 bảng nghiệp vụ) |
| **Frontend & UI** | Blade Template, HTML5, CSS3 Modern 3D Responsive (không cuộn ngang ở `360px`), Vanilla JS + Fetch API, Chart.js `4.4.7` |
| **Thanh toán trực tuyến** | VNPay Sandbox `v2.1.0` (`HMAC-SHA512`, Return URL & IPN Webhook xác thực máy chủ) |
| **Hạ tầng triển khai** | Docker Container + Railway Cloud (`HTTPS`, `APP_DEBUG=false`, cấu hình qua biến môi trường) |

### 1.2. Cấu trúc thư mục MVC chuẩn Laravel

- `app/Models`: 16 lớp Eloquent Model ánh xạ đầy đủ các bảng nghiệp vụ (`San`, `LoaiSan`, `KhungGio`, `BangGia`, `KhoaSan`, `DatSan`, `ChiTietDatSan`, `LichChiemCho`, `ThanhToan`, `HoanCoc`, `LichSuTrangThaiDatSan`, `LichSuVangMat`, `DanhGia`, `NguoiDung`, `TienIch`, `NhatKyHoatDong`).
- `app/Services`: Tách biệt toàn bộ xử lý nghiệp vụ cốt lõi khỏi Controller (`DatSanService`, `BangGiaService`, `VNPayService`, `LichSanService`, `ImageUploadService`, `ThongKeService`, `NhatKyService`).
- `app/Policies` & `app/Http/Middleware`: Kiểm soát phân quyền theo vai trò (`EnsureUserHasRole`), quyền sở hữu đơn đặt sân (`DatSanPolicy`) và tiêu đề bảo mật (`SecurityHeaders`).
- `app/Http/Controllers`: Điều phối luồng Web (`HomeController`, `SanController`, `AuthController`, `DatSanController`, `ThanhToanVNPayController`, nhóm `NhanVien\...`, nhóm `Admin\...`) và REST API (`Api\SanApiController`, `Api\DatSanApiController`).
- `database/migrations` & `database/seeders`: Khởi tạo 100% lược đồ CSDL có khóa chính, khóa ngoại, `UNIQUE`, `CHECK`, chỉ mục tìm kiếm và dữ liệu mô phỏng (30 sân thể thao, 16 khung giờ, 96 mức giá, tài khoản các vai trò, đơn đặt và đánh giá mẫu).
- `resources/views` & `public`: Giao diện Blade dùng chung layout, tách biệt hoàn toàn CSS (`public/css`) và JavaScript (`public/js`), không đặt truy vấn SQL trong View.

---

## 2. Tài khoản thử nghiệm (trên máy chủ triển khai & Local)

Trang đăng nhập trực tiếp: [https://itwebdoannhom10-production.up.railway.app/dang-nhap](https://itwebdoannhom10-production.up.railway.app/dang-nhap)

| Vai trò | Tên đăng nhập | Mật khẩu | Phạm vi quyền hạn kiểm thử |
|---|---|---|---|
| **Quản trị viên (Chủ sân)** | `admin` | `Admin@123` | Dashboard thống kê Chart.js, CRUD loại sân/sân/khung giờ/bảng giá/khóa bảo trì, quản lý tài khoản, miễn trừ vắng mặt, duyệt hoàn cọc & đánh giá |
| **Nhân viên sân** | `nhanvien1` | `NhanVien@123` | Theo dõi lịch đặt sân trong ngày, xác nhận đơn tại quầy, ghi nhận khách check-in hoặc vắng mặt |
| **Khách hàng 1** | `khach1` | `Khach@123` | Tìm sân, chọn nhiều khung giờ liên tiếp, đặt cọc 50% qua VNPay, hủy đơn/xem hoàn cọc, đánh giá sân |
| **Khách hàng 2** | `khach2` | `Khach@123` | Kiểm thử chống truy cập chéo (IDOR) và kiểm thử đặt trùng khung giờ đồng thời với `khach1` |
| **Khách hàng 3** | `khach3` | `Khach@123` | Tài khoản khách hàng dự phòng phục vụ kiểm thử thêm |

*(Người dùng chưa đăng nhập đóng vai trò **Khách**: xem trang chủ, tìm kiếm/lọc danh sách sân, xem chi tiết sân, bảng giá và lịch trống theo ngày).*

---

## 3. Bảng chức năng và Đường dẫn URL chính

Tên miền chính thức: **`https://itwebdoannhom10-production.up.railway.app`**

### 3.1. Giao diện Web theo vai trò

| Nhóm chức năng | Đường dẫn (Route) | Liên kết trực tiếp trên máy chủ triển khai | Vai trò truy cập |
|---|---|---|---|
| Trang chủ SportZone | `/` | [Mở trang chủ](https://itwebdoannhom10-production.up.railway.app/) | Tất cả |
| Danh sách sân (tìm kiếm có/không dấu, lọc, sắp xếp, phân trang) | `/san` | [Mở danh sách sân](https://itwebdoannhom10-production.up.railway.app/san) | Tất cả |
| Chi tiết sân, Bảng giá & Lưới lịch đặt theo ngày | `/san/{san}` | [Ví dụ Sân #1](https://itwebdoannhom10-production.up.railway.app/san/1) | Tất cả *(Đặt sân cần đăng nhập)* |
| Đăng nhập / Đăng ký tài khoản | `/dang-nhap`, `/dang-ky` | [Đăng nhập](https://itwebdoannhom10-production.up.railway.app/dang-nhap) · [Đăng ký](https://itwebdoannhom10-production.up.railway.app/dang-ky) | Khách |
| Thông tin tài khoản & Đổi mật khẩu | `/tai-khoan/doi-mat-khau` | [Tài khoản](https://itwebdoannhom10-production.up.railway.app/tai-khoan/doi-mat-khau) | Thành viên đã đăng nhập |
| Đơn đặt sân của tôi & Chi tiết đơn (VNPay, Hủy đơn, Đánh giá) | `/dat-san-cua-toi`, `/dat-san/{datSan}` | [Đơn đặt của tôi](https://itwebdoannhom10-production.up.railway.app/dat-san-cua-toi) | Khách hàng |
| Điều phối sân trong ngày (Xác nhận, Check-in, Ghi nhận vắng) | `/nhan-vien/dat-san` | [Điều phối sân](https://itwebdoannhom10-production.up.railway.app/nhan-vien/dat-san) | Nhân viên, Quản trị viên |
| Dashboard thống kê doanh thu & tỷ lệ lấp đầy (Chart.js) | `/quan-tri` | [Dashboard quản trị](https://itwebdoannhom10-production.up.railway.app/quan-tri) | Quản trị viên |
| Quản lý Loại sân / Sân thể thao | `/quan-tri/loai-san`, `/quan-tri/san` | [Loại sân](https://itwebdoannhom10-production.up.railway.app/quan-tri/loai-san) · [Quản lý sân](https://itwebdoannhom10-production.up.railway.app/quan-tri/san) | Quản trị viên |
| Quản lý Khung giờ / Bảng giá / Khóa sân bảo trì | `/quan-tri/khung-gio`, `/quan-tri/bang-gia`, `/quan-tri/khoa-san` | [Khung giờ](https://itwebdoannhom10-production.up.railway.app/quan-tri/khung-gio) · [Bảng giá](https://itwebdoannhom10-production.up.railway.app/quan-tri/bang-gia) · [Khóa sân](https://itwebdoannhom10-production.up.railway.app/quan-tri/khoa-san) | Quản trị viên |
| Quản lý Người dùng & Vắng mặt / Đơn đặt & Hoàn cọc / Đánh giá | `/quan-tri/nguoi-dung`, `/quan-tri/dat-san`, `/quan-tri/danh-gia` | [Người dùng](https://itwebdoannhom10-production.up.railway.app/quan-tri/nguoi-dung) · [Đơn & Hoàn cọc](https://itwebdoannhom10-production.up.railway.app/quan-tri/dat-san) · [Đánh giá](https://itwebdoannhom10-production.up.railway.app/quan-tri/danh-gia) | Quản trị viên |

### 3.2. REST API JSON & Webhook Thanh toán

| Phương thức & Endpoint | Liên kết mẫu / Mục đích | Quyền truy cập |
|---|---|---|
| `GET /api/san` | [https://itwebdoannhom10-production.up.railway.app/api/san](https://itwebdoannhom10-production.up.railway.app/api/san) – Danh sách sân (lọc, tìm kiếm, phân trang JSON) | Công khai |
| `GET /api/san/{id}` | [https://itwebdoannhom10-production.up.railway.app/api/san/1](https://itwebdoannhom10-production.up.railway.app/api/san/1) – Chi tiết sân & bảng giá | Công khai |
| `GET /api/san/{id}/lich?ngay=YYYY-MM-DD` | Tải lưới lịch trống/đã đặt/bảo trì không tải lại trang (Fetch API) | Công khai |
| `GET /api/tinh-gia` | Tính nhẩm tổng tiền & tiền cọc 50% từ máy chủ theo khung giờ chọn (Fetch API) | Công khai |
| `GET /api/dat-san`, `GET /api/dat-san/{datSan}`, `POST /api/dat-san` | Đọc danh sách, xem chi tiết và tạo đơn đặt sân qua JSON API | Yêu cầu đăng nhập + CSRF |
| `GET /payment/vnpay/return` | Return URL hiển thị kết quả chuyển hướng từ cổng VNPay Sandbox | Xác thực chữ ký `HMAC-SHA512` |
| `GET\|POST /api/payment/vnpay/ipn` | IPN Webhook đối chiếu chữ ký, số tiền, mã đơn và cập nhật trạng thái cọc | Máy chủ VNPay gọi trực tiếp |

---

## 4. Điểm nhấn Nghiệp vụ LTW05 & Bảo mật Hệ thống

1. **Mô hình hóa lưới lịch & Chống đặt sân trùng đồng thời (Concurrency Control):**
   - Lưới lịch hiển thị trực quan theo `Sân × Ngày × Khung giờ` với các trạng thái: *Trống*, *Đã đặt*, *Đang khóa bảo trì*, *Đã qua giờ*; bắt buộc chọn các khung giờ liên tiếp và chặn đặt lịch trong quá khứ theo múi giờ `Asia/Ho_Chi_Minh`.
   - Quy trình đặt sân thực thi trọn vẹn trong `DB::transaction()` kết hợp bảng `lich_chiem_cho` có ràng buộc cứng **`UNIQUE (san_id, ngay, khung_gio_id)`**. Khi hai tài khoản đặt trùng khung giờ cùng thời điểm, CSDL chặn ngay bằng mã lỗi `1062` (Duplicate entry), giao dịch thứ hai tự động rollback an toàn và không để lại đơn dở dang. Khi hủy đơn hợp lệ, bản ghi chiếm chỗ được giải phóng để mở lại lịch trống mà vẫn bảo toàn lịch sử `chi_tiet_dat_san`.
2. **Tính giá động tại máy chủ & Bảo toàn giá lịch sử:**
   - Đơn giá tự động xác định phía máy chủ theo loại sân, khung giờ, ngày thường (`T2–T6`) hay cuối tuần (`T7–CN`) và khung giờ vàng; tuyệt đối không tin dữ liệu giá từ trình duyệt.
   - Đơn giá và thành tiền từng khung giờ được lưu cố định vào `chi_tiet_dat_san` ngay lúc tạo đơn, không bị biến đổi khi quản trị viên cập nhật bảng giá mới.
3. **Quy tắc hủy đơn 24 giờ & Hoàn tiền cọc:**
   - So sánh thời gian tại máy chủ (`Carbon`, `Asia/Ho_Chi_Minh`): hủy trước giờ bắt đầu ít nhất **24 giờ** được ghi nhận hoàn cọc (`hoan_coc`), hủy dưới 24 giờ mất cọc; lưu đầy đủ thời điểm hủy, lý do hủy và trạng thái xử lý hoàn tiền.
4. **Quản lý Check-in & Kỷ luật Vắng mặt (No-show):**
   - Nhân viên chỉ được đánh dấu vắng mặt sau thời điểm bắt đầu ca sân; mỗi lần vắng được lưu vào `lich_su_vang_mat`. Khách hàng tích lũy từ **3 lần vắng mặt hiệu lực** tự động bị hạn chế đặt sân mới; Quản trị viên có quyền miễn trừ ngoại lệ kèm ghi vết vào `nhat_ky_hoat_dong`.
5. **Thống kê quản trị chuyên sâu (Dashboard & Chart.js):**
   - Lọc theo khoảng ngày với các truy vấn tổng hợp `GROUP BY`: tách bạch rõ tổng giá trị đơn đặt, tiền cọc thực nhận và tiền đã hoàn; trực quan hóa doanh thu theo ngày/tuần, tỷ lệ lấp đầy từng sân và tỷ lệ sử dụng theo từng khung giờ.
6. **Đáp ứng đầy đủ yêu cầu Bảo mật Web:**
   - Chống **SQL Injection** bằng Eloquent ORM / Query Builder tham số hóa và tài khoản CSDL quyền tối thiểu ([database/tai-khoan.sql](database/tai-khoan.sql)).
   - Chống **XSS** bằng cơ chế escape `{{ }}` của Blade kết hợp `Content-Security-Policy` (CSP) và bộ Security Headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`).
   - Chống **CSRF**, **IDOR** & leo thang đặc quyền bằng CSRF Token trên toàn bộ biểu mẫu/Fetch API, Cookie `HttpOnly` + `SameSite`, Middleware phân quyền vai trò và `DatSanPolicy` kiểm tra chủ sở hữu đơn ở phía máy chủ.
   - Giới hạn tốc độ đăng nhập sai (Rate Limiting chống Brute-force), kiểm tra định dạng MIME & dung lượng tệp ảnh tải lên, tắt hiển thị lỗi chi tiết (`APP_DEBUG=false`) trên môi trường Production.

---

## 5. Thanh toán trực tuyến Tiền cọc 50% qua VNPay Sandbox

### 5.1. Quy trình xử lý giao dịch chuẩn bảo mật
- **Khởi tạo giao dịch (`POST /dat-san/{datSan}/thanh-toan-vnpay`):** Máy chủ lấy đúng số tiền cọc 50% từ CSDL, khởi tạo bản ghi `thanh_toan` (`cong_thanh_toan = 'vnpay'`, `trang_thai = 'khoi_tao'`), quy đổi `vnp_Amount` (`× 100`), sắp xếp tham số `ksort()` và tạo chữ ký số `HMAC-SHA512` từ khóa bí mật trong biến môi trường.
- **Return URL (`GET /payment/vnpay/return`):** Xác minh chữ ký phản hồi để thông báo kết quả giao dịch cho người dùng trên trình duyệt (không tự ý cộng tiền nếu chưa xác thực).
- **IPN Webhook (`GET|POST /api/payment/vnpay/ipn`) & Đối soát:** Kiểm tra chữ ký `HMAC-SHA512`, đối chiếu `vnp_TmnCode`, `vnp_TxnRef`, `vnp_Amount`, khóa bản ghi bằng `lockForUpdate()`, chống xử lý trùng lặp (`RspCode: 02` khi đơn đã ghi nhận trước đó) và chỉ chuyển đơn sang `da_xac_nhan` khi giao dịch thành công (`vnp_ResponseCode = 00`, `vnp_TransactionStatus = 00`).

### 5.2. Thông tin thẻ kiểm thử VNPay Sandbox
Khi kiểm thử thanh toán trên website triển khai, chọn phương thức **Thẻ nội địa và tài khoản ngân hàng** → ngân hàng **NCB**:
- **Số thẻ:** `9704198526191432198`
- **Tên chủ thẻ:** `NGUYEN VAN A`
- **Ngày phát hành:** `07/15`
- **Mật khẩu OTP:** `123456`

---

## 6. Hướng dẫn Cài đặt & Khởi chạy Cục bộ (Local)

### Bước 1: Cài đặt thư viện PHP qua Composer
```bash
composer install
```

### Bước 2: Thiết lập tệp cấu hình `.env`
```powershell
copy .env.example .env
php artisan key:generate
```
Cập nhật thông số kết nối MySQL/MariaDB và cấu hình VNPay Sandbox trong `.env` (tuyệt đối không commit tệp `.env` lên Git):
```dotenv
APP_NAME=SportZone
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ltweb_nhom10
DB_USERNAME=nhom10_app
DB_PASSWORD=MAT_KHAU_CUA_BAN

BOOKING_DEPOSIT_RATE=0.50
VNPAY_TMN_CODE=MA_TERMINAL_SANDBOX_CUA_BAN
VNPAY_HASH_SECRET=CHUOI_BI_MAT_HMAC_SHA512_CUA_BAN
VNPAY_PAYMENT_URL=https://sandbox.vnpayment.vn/paymentv2/vpcpay.html
VNPAY_RETURN_URL=http://127.0.0.1:8000/payment/vnpay/return
VNPAY_IPN_URL=http://127.0.0.1:8000/api/payment/vnpay/ipn
```

### Bước 3: Tạo mới CSDL & nạp dữ liệu mẫu (Migration + Seeder)
```bash
php artisan migrate:fresh --seed
```

### Bước 4: Khởi chạy máy chủ phát triển
```bash
php artisan serve
```
Truy cập tại: `http://127.0.0.1:8000`

---

## 7. Kiểm thử Hệ thống (Chức năng, Bảo mật & Đồng thời)

1. **Bộ kiểm thử tự động PHPUnit (20 test cases – 134 assertions):**
   Kiểm tra toàn diện đăng ký/đăng nhập, phân quyền RBAC, chống IDOR, đặt nhiều khung giờ liên tiếp, chặn khung giờ rời rạc, chống sửa giá từ client, chống đặt trùng, quy tắc hủy 24h & hoàn cọc, khóa tài khoản vắng mặt 3 lần, xác thực chữ ký & chống lặp IPN thanh toán, thống kê doanh thu và REST API:
   ```bash
   php artisan test
   ```
2. **Kiểm thử đặt sân trùng đồng thời trên MySQL/MariaDB thật (2 tiến trình song song):**
   ```bash
   php scripts/kiem-thu-dong-thoi.php
   ```
3. **Kiểm thử REST API & Bảo mật bằng VS Code REST Client:**
   - Kiểm thử các endpoint JSON và mã trạng thái HTTP: [api.http](api.http)
   - Kiểm thử các kịch bản tấn công CSRF, XSS, SQLi, IDOR và giả mạo chữ ký Webhook: [tests/bao-mat.http](tests/bao-mat.http)

---

**© 2026 SportZone – Nhóm 10 | Học phần Thiết kế và Lập trình Web.**
