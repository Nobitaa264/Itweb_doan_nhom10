
# TÀI LIỆU KỸ THUẬT – PHÂN HỆ ĐẶT SÂN SPORTZONE

## 1. Thông tin thành viên phụ trách

- Họ và tên: Dương Quang Sơn
- MSSV: 3120224123
- Lớp: 24CNTT2
- Nhóm: 10
- Mã đề tài: LTW05
- GitHub: son644825-glitch
- Nhánh: feature/booking-calendar

## 2. Phạm vi chức năng

- Hiển thị lịch đặt sân theo ngày và khung giờ.
- Đặt sân nhiều khung giờ liên tiếp.
- Kiểm tra tính hợp lệ của ngày và khung giờ.
- Chống đặt trùng sân.
- Tính tổng tiền và tiền đặt cọc.
- Quản lý lịch sử đặt sân của khách hàng.
- Hủy đơn theo quy định 24 giờ.
- Giải phóng khung giờ sau khi hủy đơn.
- REST API phục vụ nghiệp vụ đặt sân.

## 3. Cấu trúc mã nguồn liên quan

### Backend

- app/Services/DatSanService.php
- app/Services/LichSanService.php
- app/Models/DatSan.php
- app/Models/ChiTietDatSan.php
- app/Models/LichChiemCho.php
- app/Models/LichSuTrangThaiDatSan.php
- app/Http/Controllers/DatSanController.php
- app/Http/Controllers/Api/DatSanApiController.php

### Frontend

- resources/views/san/show.blade.php
- resources/views/booking/index.blade.php
- resources/views/booking/show.blade.php
- public/js/booking-calendar.js

### Kiểm thử

- tests/Feature/BookingAndBusinessRulesTest.php
- scripts/kiem-thu-dong-thoi.php

## 4. Cơ sở dữ liệu

Phân hệ đặt sân sử dụng các bảng nghiệp vụ chính:

| Bảng | Chức năng |
|---|---|
| dat_san | Lưu thông tin đơn đặt sân |
| chi_tiet_dat_san | Lưu từng khung giờ và giá đặt |
| lich_chiem_cho | Quản lý các khung giờ đã được chiếm |
| lich_su_trang_thai_dat_san | Lưu lịch sử thay đổi trạng thái |

Bảng lich_chiem_cho sử dụng ràng buộc UNIQUE để ngăn việc chiếm trùng cùng một sân, ngày và khung giờ.

## 5. Quy trình đặt sân

1. Khách hàng đăng nhập hệ thống.
2. Truy cập danh sách sân thể thao.
3. Chọn sân và ngày muốn đặt.
4. Hệ thống tải danh sách khung giờ.
5. Khách hàng chọn các khung giờ liên tiếp.
6. Máy chủ kiểm tra tính hợp lệ của yêu cầu.
7. Máy chủ tính tổng tiền và tiền cọc.
8. Tạo đơn đặt sân trong transaction.
9. Ghi nhận các khung giờ được chiếm.
10. Chuyển sang quy trình thanh toán tiền cọc.
11. Khách hàng theo dõi trạng thái đơn đặt sân.

## 6. Cơ chế chống đặt trùng

Hệ thống kết hợp các kỹ thuật:

- DB::transaction().
- lockForUpdate().
- Ràng buộc UNIQUE tại cơ sở dữ liệu.
- Xử lý lỗi trùng khóa 1062.
- Rollback khi giao dịch thất bại.

Khi nhiều khách hàng cùng yêu cầu đặt một khung giờ,
cơ sở dữ liệu phải bảo đảm không tồn tại hai bản ghi
chiếm chỗ trùng nhau.

Nếu yêu cầu đặt sân thất bại, giao dịch được hoàn tác
để tránh tạo đơn hoặc chi tiết đặt sân dở dang.

## 7. Quy định hủy đơn và hoàn cọc

- Hủy trước giờ chơi từ 24 giờ trở lên:
  tạo yêu cầu hoàn cọc nếu khách đã thanh toán cọc.
- Hủy trước giờ chơi dưới 24 giờ:
  khách hàng mất tiền cọc theo quy định.
- Sau khi hủy đơn hợp lệ:
  giải phóng các khung giờ đã chiếm.
- Khách hàng khác có thể đặt lại khung giờ được giải phóng.

## 8. REST API

| Phương thức | Endpoint | Chức năng |
|---|---|---|
| GET | /api/san/{id}/lich | Tra cứu lịch sân |
| POST | /api/tinh-gia | Tính giá đặt sân |
| POST | /api/dat-san | Tạo đơn đặt sân |

Các yêu cầu ghi dữ liệu cần kiểm tra quyền truy cập,
dữ liệu đầu vào và các ràng buộc nghiệp vụ tại máy chủ.

## 9. Các ca kiểm thử nghiệp vụ

| Mã | Tình huống | Kết quả mong đợi |
|---|---|---|
| BK01 | Đặt nhiều giờ liên tiếp | Tạo đơn hợp lệ |
| BK02 | Chọn giờ không liên tiếp | Từ chối yêu cầu |
| BK03 | Đặt ngày trong quá khứ | Từ chối yêu cầu |
| BK04 | Đặt sân đang bảo trì | Từ chối yêu cầu |
| BK05 | Đặt trùng khung giờ | Không tạo đơn trùng |
| BK06 | Hai khách đặt đồng thời | Không chiếm chỗ trùng |
| BK07 | Hủy đơn trước ít nhất 24 giờ | Áp dụng quy định hoàn cọc |
| BK08 | Hủy đơn dưới 24 giờ | Áp dụng quy định mất cọc |
| BK09 | Đặt lại giờ đã được giải phóng | Tạo đơn hợp lệ |
| BK10 | Thay đổi bảng giá sau khi đặt | Giữ nguyên giá đơn cũ |
| BK11 | Tra cứu lịch sân qua API | Trả dữ liệu JSON hợp lệ |

## 10. Hướng dẫn chạy kiểm thử

Yêu cầu PHP từ 8.3 trở lên, đã cài đặt dependencies
và cấu hình cơ sở dữ liệu kiểm thử riêng.

Chạy bộ kiểm thử nghiệp vụ:

```bash
php artisan test --filter=BookingAndBusinessRulesTest
```

Chạy kịch bản kiểm thử đồng thời trên môi trường thử nghiệm:

```bash
php scripts/kiem-thu-dong-thoi.php
```

Không chạy các kịch bản tạo hoặc xóa dữ liệu kiểm thử
trực tiếp trên cơ sở dữ liệu production.

Lưu kết quả Terminal để đối chiếu với các ca kiểm thử.

## 11. Kết luận

Phân hệ đặt sân là chức năng nghiệp vụ trọng tâm
của website SportZone.

Việc sử dụng transaction, khóa dòng và ràng buộc dữ liệu
giúp bảo đảm tính nhất quán của quá trình đặt sân.

Tài liệu này mô tả phạm vi chức năng, cấu trúc mã nguồn,
quy trình nghiệp vụ và phương pháp kiểm thử của phân hệ.
