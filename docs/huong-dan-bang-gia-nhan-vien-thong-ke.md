# Tài liệu hướng dẫn sử dụng & Kiểm thử phân hệ: Bảng giá động, Khung giờ, Điều phối Nhân viên & Thống kê

## 1. Thông tin thực hiện
- **Sinh viên:** Nguyễn Hữu Tuân
- **MSSV:** 3120224170
- **GitHub:** `nguyenhuutuan232-glitch`
- **Nhánh phát triển:** `feature/pricing-staff-dashboard`

## 2. Phạm vi mã nguồn phụ trách
- **CSDL & Seeder:**
  - Các bảng: `khung_gio`, `bang_gia`, `khoa_san`, `lich_su_vang_mat`, `danh_gia`
  - Seeder dữ liệu mẫu: `database/seeders/KhungGioBangGiaSeeder.php`
- **Backend:**
  - Models: `KhungGio`, `BangGia`, `KhoaSan`, `LichSuVangMat`, `DanhGia` (`app/Models/`)
  - Services: `BangGiaService` (tính giá động, bảo toàn giá lịch sử), `ThongKeService` (truy vấn `GROUP BY` tổng hợp số liệu)
  - Controllers:
    - `App\Http\Controllers\NhanVien\DatSanNhanVienController`
    - `App\Http\Controllers\Admin\KhungGioBangGiaController`
    - `App\Http\Controllers\Admin\NguoiDungQuanTriController`
    - `App\Http\Controllers\Admin\DashboardController`
- **Giao diện (UI/JS):**
  - Nhân viên: `resources/views/staff/bookings/*`
  - Quản trị: `resources/views/admin/khung-gio/*`, `admin/bang-gia/*`, `admin/khoa-san/*`, `admin/nguoi-dung/*`, `admin/dat-san/*`, `admin/danh-gia/*`, `admin/dashboard.blade.php`
  - Biểu đồ: `public/js/dashboard-charts.js` (sử dụng thư viện `Chart.js`)

## 3. Hướng dẫn sử dụng các chức năng chính

### 3.1. Vai trò Nhân viên
- **`/nhan-vien/dat-san` — Điều phối đơn đặt sân & xử lý vắng mặt:**
  - Theo dõi danh sách đơn đặt sân theo ngày và trạng thái.
  - Xác nhận khách đến sân (check-in) / hoàn thành lượt chơi.
  - Đánh dấu **Vắng mặt (no-show)** đối với khách không đến nhận sân; hệ thống tự động ghi nhận vào bảng `lich_su_vang_mat`.

### 3.2. Vai trò Quản trị viên (Admin)
- **`/quan-tri` — Dashboard thống kê & biểu đồ:**
  - Hiển thị tổng quan số liệu doanh thu, lượt đặt sân và trực quan hóa dữ liệu thông qua biểu đồ `Chart.js` (`dashboard-charts.js`).
- **`/quan-tri/khung-gio` — Quản lý khung giờ:**
  - Thêm, sửa và bật/tắt trạng thái hoạt động của các khung giờ sân.
- **`/quan-tri/bang-gia` — Quản lý bảng giá động:**
  - Thiết lập đơn giá theo từng loại sân và khung giờ (giờ thường, giờ cao điểm, cuối tuần...).
  - Khi cập nhật giá mới, hệ thống chỉ áp dụng cho các đơn đặt sau thời điểm sửa, không làm thay đổi giá của các đơn cũ.
- **`/quan-tri/khoa-san` — Khóa sân bảo trì:**
  - Tạm khóa một hoặc nhiều sân theo khoảng thời gian để bảo trì; lịch khóa sẽ chặn khách đặt trùng vào khung giờ đó.
- **`/quan-tri/nguoi-dung` — Quản lý người dùng & miễn trừ vắng mặt:**
  - Xem danh sách tài khoản, phân quyền và trạng thái hoạt động.
  - Thực hiện khóa/mở khóa tài khoản hoặc **miễn trừ vi phạm** cho khách hàng bị khóa do vắng mặt đủ 3 lần.
- **`/quan-tri/dat-san` — Quản lý toàn bộ đơn đặt sân:**
  - Tra cứu, lọc và theo dõi lịch sử tất cả đơn đặt sân trong hệ thống.
- **`/quan-tri/danh-gia` — Quản lý đánh giá:**
  - Xem và kiểm duyệt các nhận xét, đánh giá từ khách hàng sau khi sử dụng sân.

## 4. Kịch bản kiểm thử (Test Cases)

| STT | Kịch bản kiểm thử | Các bước thực hiện | Kết quả mong đợi |
| :-: | :--- | :--- | :--- |
| 1 | **Quy tắc vắng mặt 3 lần** | Đăng nhập tài khoản Nhân viên → vào `/nhan-vien/dat-san` → đánh dấu vắng mặt 3 đơn khác nhau của cùng 1 khách hàng. | Lịch sử được lưu vào `lich_su_vang_mat`. Đủ 3 lần, tài khoản khách bị hạn chế/khóa quyền đặt sân. |
| 2 | **Miễn trừ vi phạm vắng mặt** | Đăng nhập tài khoản Admin → vào `/quan-tri/nguoi-dung` → chọn khách hàng bị khóa ở TC1 → thao tác miễn trừ / mở khóa. | Tài khoản khách được mở lại và có thể tiếp tục đặt sân bình thường. |
| 3 | **Bảo toàn giá lịch sử** | Ghi nhận tổng tiền 1 đơn đặt sân đã tạo → vào `/quan-tri/bang-gia` tăng/giảm giá khung giờ đó → kiểm tra lại đơn đặt cũ và tạo thử đơn mới. | Đơn đặt cũ giữ nguyên mức giá tại thời điểm đặt; đơn đặt mới tính theo mức giá vừa cập nhật. |
| 4 | **Khóa sân bảo trì** | Vào `/quan-tri/khoa-san` → tạo lịch khóa bảo trì cho Sân A trong khung giờ X → ra trang đặt sân kiểm tra. | Khách hàng không thể chọn/đặt Sân A tại khung giờ X. |
| 5 | **Thống kê & Chart.js** | Truy cập `/quan-tri` sau khi đã chạy seed dữ liệu mẫu (`php artisan migrate --seed`). | Các thẻ số liệu hiển thị khớp với DB (tổng hợp bằng `GROUP BY` trong `ThongKeService`); biểu đồ `Chart.js` render đầy đủ, không báo lỗi trên Console trình duyệt. |
