<?php

namespace Tests\Feature;

use App\Models\BangGia;
use App\Models\DanhGia;
use App\Models\DatSan;
use App\Models\KhoaSan;
use App\Models\KhungGio;
use App\Models\LoaiSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\ThanhToan;
use App\Services\BangGiaService;
use App\Services\DatSanService;
use App\Services\ThongKeService;
use Carbon\Carbon;
use Database\Seeders\KhungGioBangGiaSeeder;
use Database\Seeders\SanTheThaoSeeder;
use Database\Seeders\TaiKhoanSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingStaffDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TaiKhoanSeeder::class);
        $this->seed(SanTheThaoSeeder::class);
        $this->seed(KhungGioBangGiaSeeder::class);
    }

    public function test_role_based_access_control_for_staff_and_admin_routes(): void
    {
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $nhanVien = NguoiDung::where('ten_dang_nhap', 'nhanvien1')->firstOrFail();
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();

        $adminRoutes = [
            '/quan-tri',
            '/quan-tri/khung-gio',
            '/quan-tri/bang-gia',
            '/quan-tri/khoa-san',
            '/quan-tri/nguoi-dung',
            '/quan-tri/dat-san',
            '/quan-tri/danh-gia',
        ];

        // Khách chưa đăng nhập -> chuyển hướng về trang đăng nhập
        $this->get('/nhan-vien/dat-san')->assertRedirect(route('login'));
        foreach ($adminRoutes as $route) {
            $this->get($route)->assertRedirect(route('login'));
        }

        // Khách hàng -> 403 cho cả khu vực nhân viên và quản trị
        $this->actingAs($khach)->get('/nhan-vien/dat-san')->assertForbidden();
        foreach ($adminRoutes as $route) {
            $this->actingAs($khach)->get($route)->assertForbidden();
        }

        // Nhân viên -> vào được trang điều phối đặt sân, bị chặn khu vực quản trị
        $this->actingAs($nhanVien)->get('/nhan-vien/dat-san')->assertStatus(200);
        foreach ($adminRoutes as $route) {
            $this->actingAs($nhanVien)->get($route)->assertForbidden();
        }

        // Quản trị viên -> truy cập được toàn bộ các trang
        $this->actingAs($admin)->get('/nhan-vien/dat-san')->assertStatus(200);
        foreach ($adminRoutes as $route) {
            $this->actingAs($admin)->get($route)->assertStatus(200);
        }
    }

    public function test_admin_can_create_update_toggle_and_block_duplicate_time_slot(): void
    {
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();

        // Thêm khung giờ mới
        $this->actingAs($admin)->post('/quan-tri/khung-gio', [
            'ma' => 'KG_22_23',
            'ten' => '22:00 - 23:00',
            'gio_bat_dau' => '22:00',
            'gio_ket_thuc' => '23:00',
            'thu_tu' => 17,
            'la_gio_vang' => 0,
            'trang_thai' => 1,
        ])->assertRedirect(route('admin.khung-gio.index'))
            ->assertSessionHas('flash_success');

        $kg = KhungGio::where('ma', 'KG_22_23')->firstOrFail();
        $this->assertSame(17, $kg->thu_tu);
        $this->assertFalse($kg->la_gio_vang);
        $this->assertTrue($kg->trang_thai);
        $this->assertDatabaseHas('nhat_ky_hoat_dong', ['hanh_dong' => 'khung_gio_created']);

        // Sửa tên, đánh dấu giờ vàng và tắt trạng thái hoạt động
        $this->actingAs($admin)->put("/quan-tri/khung-gio/{$kg->id}", [
            'ten' => '22:00 - 23:00 (Tạm ngưng)',
            'la_gio_vang' => 1,
            'trang_thai' => 0,
        ])->assertRedirect(route('admin.khung-gio.index'))
            ->assertSessionHas('flash_success');

        $kg->refresh();
        $this->assertSame('22:00 - 23:00 (Tạm ngưng)', $kg->ten);
        $this->assertTrue($kg->la_gio_vang);
        $this->assertFalse($kg->trang_thai);
        $this->assertDatabaseHas('nhat_ky_hoat_dong', ['hanh_dong' => 'khung_gio_updated']);

        // Thêm trùng mã / thứ tự / khoảng giờ -> báo lỗi thân thiện
        $this->actingAs($admin)->from('/quan-tri/khung-gio')->post('/quan-tri/khung-gio', [
            'ma' => 'KG_22_23',
            'ten' => 'Trùng khung giờ',
            'gio_bat_dau' => '22:00',
            'gio_ket_thuc' => '23:00',
            'thu_tu' => 17,
        ])->assertRedirect('/quan-tri/khung-gio')
            ->assertSessionHas('flash_error');
    }

    public function test_time_slot_validation_rejects_invalid_format_and_time_range(): void
    {
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();

        $this->actingAs($admin)->post('/quan-tri/khung-gio', [
            'ma' => 'kg-khong-hop-le',
            'ten' => 'Khung giờ lỗi',
            'gio_bat_dau' => '20:00',
            'gio_ket_thuc' => '19:00',
            'thu_tu' => 0,
        ])->assertSessionHasErrors(['ma', 'gio_ket_thuc', 'thu_tu']);
    }

    public function test_dynamic_pricing_service_calculates_weekday_weekend_golden_hour_and_deposit(): void
    {
        $bangGiaService = app(BangGiaService::class);
        $loaiBdm = LoaiSan::where('ma', 'BDM')->firstOrFail();
        $kgThuong = KhungGio::where('thu_tu', 1)->firstOrFail(); // 06:00 - 07:00
        $kgVang = KhungGio::where('thu_tu', 12)->firstOrFail();  // 17:00 - 18:00 (giờ vàng)

        $ngayThuong = Carbon::now('Asia/Ho_Chi_Minh')->next(Carbon::WEDNESDAY);
        $cuoiTuan = Carbon::now('Asia/Ho_Chi_Minh')->next(Carbon::SATURDAY);

        $this->assertSame(BangGia::NHOM_NGAY_THUONG, $bangGiaService->nhomNgayTuNgay($ngayThuong));
        $this->assertSame(BangGia::NHOM_CUOI_TUAN, $bangGiaService->nhomNgayTuNgay($cuoiTuan));

        $giaThuong = $bangGiaService->tinhChiTietVaCoc($loaiBdm->id, $ngayThuong, [$kgThuong->id]);
        $giaCuoiTuan = $bangGiaService->tinhChiTietVaCoc($loaiBdm->id, $cuoiTuan, [$kgThuong->id]);
        $giaGioVang = $bangGiaService->tinhChiTietVaCoc($loaiBdm->id, $ngayThuong, [$kgVang->id]);

        $this->assertSame(250000, $giaThuong['tong_tien']);
        $this->assertSame(310000, $giaCuoiTuan['tong_tien']);
        $this->assertSame(420000, $giaGioVang['tong_tien']);
        $this->assertSame((int) round(420000 * (float) config('sportzone.deposit_rate', 0.50)), $giaGioVang['tien_coc']);

        // Khung giờ đang tạm ngưng -> từ chối tính giá
        $kgThuong->update(['trang_thai' => false]);
        $this->expectException(DomainException::class);
        $bangGiaService->tinhChiTietVaCoc($loaiBdm->id, $ngayThuong, [$kgThuong->id]);
    }

    public function test_admin_updating_pricing_via_http_preserves_existing_booking_price(): void
    {
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();
        $khach1 = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $khach2 = NguoiDung::where('ten_dang_nhap', 'khach2')->firstOrFail();
        $san = San::where('ma_san', 'BD01')->firstOrFail();
        $kg = KhungGio::where('thu_tu', 12)->firstOrFail();
        $datSanService = app(DatSanService::class);

        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(3);
        $nhomNgay = $ngay->isWeekend() ? BangGia::NHOM_CUOI_TUAN : BangGia::NHOM_NGAY_THUONG;

        $donCu = $datSanService->taoDonDatSan($khach1, $san->id, $ngay->toDateString(), [$kg->id]);
        $tongTienCu = (int) $donCu->tong_tien;

        // Admin cập nhật đơn giá mới qua HTTP
        $this->actingAs($admin)->post('/quan-tri/bang-gia', [
            'loai_san_id' => $san->loai_san_id,
            'khung_gio_id' => $kg->id,
            'nhom_ngay' => $nhomNgay,
            'don_gia' => 550000,
            'ghi_chu' => 'Điều chỉnh giá giờ vàng thử nghiệm',
        ])->assertRedirect(route('admin.bang-gia.index', ['loai_san' => $san->loai_san_id]))
            ->assertSessionHas('flash_success');

        $this->assertDatabaseHas('nhat_ky_hoat_dong', ['hanh_dong' => 'bang_gia_saved']);

        // Đơn cũ phải giữ nguyên đơn giá lịch sử
        $donCuReload = $donCu->fresh('chiTiets');
        $this->assertSame($tongTienCu, (int) $donCuReload->tong_tien);
        $this->assertSame($tongTienCu, (int) $donCuReload->chiTiets->first()->don_gia);

        // Đơn mới cùng nhóm ngày (tuần kế tiếp) áp dụng giá mới 550.000đ
        $donMoi = $datSanService->taoDonDatSan($khach2, $san->id, $ngay->copy()->addWeek()->toDateString(), [$kg->id]);
        $this->assertSame(550000, (int) $donMoi->tong_tien);
    }

    public function test_pricing_validation_rejects_invalid_day_group_and_price(): void
    {
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();
        $loai = LoaiSan::firstOrFail();
        $kg = KhungGio::where('thu_tu', 1)->firstOrFail();

        $this->actingAs($admin)->post('/quan-tri/bang-gia', [
            'loai_san_id' => $loai->id,
            'khung_gio_id' => $kg->id,
            'nhom_ngay' => 'ngay_le',
            'don_gia' => 5000,
        ])->assertSessionHasErrors(['nhom_ngay', 'don_gia']);
    }

    public function test_admin_can_lock_and_unlock_court_maintenance_schedule(): void
    {
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'CL01')->firstOrFail();
        $kg = KhungGio::where('thu_tu', 10)->firstOrFail();
        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(2)->toDateString();
        $datSanService = app(DatSanService::class);

        // Khóa bảo trì khung giờ
        $this->actingAs($admin)->post('/quan-tri/khoa-san', [
            'san_id' => $san->id,
            'ngay' => $ngay,
            'khung_gio_id' => $kg->id,
            'ly_do' => 'Bảo trì hệ thống đèn chiếu sáng',
        ])->assertRedirect(route('admin.khoa-san.index'))
            ->assertSessionHas('flash_success');

        $khoa = KhoaSan::latest('id')->firstOrFail();
        $this->assertSame(KhoaSan::TRANG_THAI_DANG_KHOA, $khoa->trang_thai);
        $this->assertDatabaseHas('nhat_ky_hoat_dong', ['hanh_dong' => 'khoa_san_created']);

        // Trong thời gian khóa -> khách không thể đặt
        try {
            $datSanService->taoDonDatSan($khach, $san->id, $ngay, [$kg->id]);
            $this->fail('Phải chặn đặt sân khi khung giờ đang khóa bảo trì.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('bảo trì', $e->getMessage());
        }

        // Mở khóa bảo trì -> khách đặt lại bình thường
        $this->actingAs($admin)->post("/quan-tri/khoa-san/{$khoa->id}/mo")
            ->assertRedirect(route('admin.khoa-san.index'))
            ->assertSessionHas('flash_success');

        $this->assertSame(KhoaSan::TRANG_THAI_DA_MO, $khoa->fresh()->trang_thai);
        $this->assertDatabaseHas('nhat_ky_hoat_dong', ['hanh_dong' => 'khoa_san_unlocked']);

        $don = $datSanService->taoDonDatSan($khach, $san->id, $ngay, [$kg->id]);
        $this->assertDatabaseHas('dat_san', ['id' => $don->id]);
    }

    public function test_staff_can_filter_and_coordinate_booking_status_workflow(): void
    {
        $nhanVien = NguoiDung::where('ten_dang_nhap', 'nhanvien1')->firstOrFail();
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'BD01')->firstOrFail();
        $kg = KhungGio::where('thu_tu', 1)->firstOrFail();
        $ngayMai = Carbon::now('Asia/Ho_Chi_Minh')->addDay()->toDateString();

        $don = DatSan::create([
            'ma_don' => 'TESTNV001',
            'nguoi_dung_id' => $khach->id,
            'san_id' => $san->id,
            'ngay_dat_san' => $ngayMai,
            'tong_tien' => 250000,
            'ty_le_coc' => 50,
            'tien_coc' => 125000,
            'tien_coc_da_thanh_toan' => 125000,
            'trang_thai' => DatSan::TRANG_THAI_DA_XAC_NHAN,
            'thoi_diem_dat' => now(),
        ]);
        $don->chiTiets()->create([
            'san_id' => $san->id,
            'ngay' => $ngayMai,
            'khung_gio_id' => $kg->id,
            'don_gia' => 250000,
            'thanh_tien' => 250000,
        ]);

        // Lọc đơn theo ngày, trạng thái và từ khóa
        $this->actingAs($nhanVien)
            ->get("/nhan-vien/dat-san?ngay={$ngayMai}&trang_thai=da_xac_nhan&q=TESTNV001")
            ->assertStatus(200)
            ->assertSee('TESTNV001');

        // Không được đánh dấu vắng mặt trước giờ bắt đầu + thời gian chờ
        $this->actingAs($nhanVien)->from('/nhan-vien/dat-san')
            ->post("/nhan-vien/dat-san/{$don->id}/trang-thai", [
                'trang_thai_moi' => DatSan::TRANG_THAI_VANG_MAT,
            ])->assertRedirect('/nhan-vien/dat-san')
            ->assertSessionHas('flash_error');
        $this->assertSame(DatSan::TRANG_THAI_DA_XAC_NHAN, $don->fresh()->trang_thai);

        // Không được chuyển nhảy cóc từ đã xác nhận sang hoàn thành
        $this->actingAs($nhanVien)->from('/nhan-vien/dat-san')
            ->post("/nhan-vien/dat-san/{$don->id}/trang-thai", [
                'trang_thai_moi' => DatSan::TRANG_THAI_HOAN_THANH,
            ])->assertSessionHas('flash_error');

        // Check-in (đã nhận sân) -> Hoàn thành (tự ghi nhận thanh toán tiền mặt phần còn lại)
        $this->actingAs($nhanVien)->from('/nhan-vien/dat-san')
            ->post("/nhan-vien/dat-san/{$don->id}/trang-thai", [
                'trang_thai_moi' => DatSan::TRANG_THAI_DA_NHAN_SAN,
                'ghi_chu' => 'Khách đã đến nhận sân',
            ])->assertSessionHas('flash_success');
        $this->assertSame(DatSan::TRANG_THAI_DA_NHAN_SAN, $don->fresh()->trang_thai);

        $this->actingAs($nhanVien)->from('/nhan-vien/dat-san')
            ->post("/nhan-vien/dat-san/{$don->id}/trang-thai", [
                'trang_thai_moi' => DatSan::TRANG_THAI_HOAN_THANH,
                'ghi_chu' => 'Thu đủ tiền mặt phần còn lại',
            ])->assertSessionHas('flash_success');
        $this->assertSame(DatSan::TRANG_THAI_HOAN_THANH, $don->fresh()->trang_thai);

        $this->assertDatabaseHas('thanh_toan', [
            'dat_san_id' => $don->id,
            'cong_thanh_toan' => ThanhToan::CONG_TIEN_MAT,
            'loai_thanh_toan' => ThanhToan::LOAI_CON_LAI,
            'so_tien' => 125000,
            'trang_thai' => ThanhToan::TRANG_THAI_THANH_CONG,
        ]);
    }

    public function test_staff_marks_three_no_shows_via_http_and_admin_waives_restriction(): void
    {
        $nhanVien = NguoiDung::where('ten_dang_nhap', 'nhanvien1')->firstOrFail();
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();
        $khach = NguoiDung::where('ten_dang_nhap', 'khach2')->firstOrFail();
        $san = San::where('ma_san', 'PK01')->firstOrFail();
        $kg = KhungGio::where('thu_tu', 1)->firstOrFail();

        for ($i = 1; $i <= 3; $i++) {
            $ngayCu = Carbon::now('Asia/Ho_Chi_Minh')->subDays($i)->toDateString();
            $don = DatSan::create([
                'ma_don' => "HTTPVM00{$i}",
                'nguoi_dung_id' => $khach->id,
                'san_id' => $san->id,
                'ngay_dat_san' => $ngayCu,
                'tong_tien' => 130000,
                'ty_le_coc' => 50,
                'tien_coc' => 65000,
                'tien_coc_da_thanh_toan' => 65000,
                'trang_thai' => DatSan::TRANG_THAI_DA_XAC_NHAN,
                'thoi_diem_dat' => now()->subDays(6),
            ]);
            $don->chiTiets()->create([
                'san_id' => $san->id,
                'ngay' => $ngayCu,
                'khung_gio_id' => $kg->id,
                'don_gia' => 130000,
                'thanh_tien' => 130000,
            ]);

            $this->actingAs($nhanVien)->from('/nhan-vien/dat-san')
                ->post("/nhan-vien/dat-san/{$don->id}/trang-thai", [
                    'trang_thai_moi' => DatSan::TRANG_THAI_VANG_MAT,
                    'ghi_chu' => 'Quá giờ chờ nhưng khách không đến',
                ])->assertRedirect('/nhan-vien/dat-san')
                ->assertSessionHas('flash_success');
        }

        $this->assertSame(NguoiDung::TRANG_THAI_HAN_CHE, $khach->fresh()->trang_thai);

        // Admin miễn trừ 1 lượt vắng mặt -> mở lại trạng thái hoạt động
        $vangMat = $khach->lichSuVangMats()->firstOrFail();
        $this->actingAs($admin)->post("/quan-tri/vang-mat/{$vangMat->id}/mien", [
            'ly_do_mien' => 'Khách có lý do bất khả kháng đã xác minh',
        ])->assertRedirect(route('admin.nguoi-dung.index'))
            ->assertSessionHas('flash_success');

        $this->assertTrue($vangMat->fresh()->duoc_mien);
        $this->assertSame(NguoiDung::TRANG_THAI_HOAT_DONG, $khach->fresh()->trang_thai);
    }

    public function test_admin_can_create_staff_prevent_self_lock_and_moderate_review(): void
    {
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'BD01')->firstOrFail();

        // Không cho phép tự khóa tài khoản đang đăng nhập
        $this->actingAs($admin)->from('/quan-tri/nguoi-dung')
            ->post("/quan-tri/nguoi-dung/{$admin->id}/trang-thai", [
                'trang_thai' => NguoiDung::TRANG_THAI_BI_KHOA,
            ])->assertSessionHas('flash_error');
        $this->assertSame(NguoiDung::TRANG_THAI_HOAT_DONG, $admin->fresh()->trang_thai);

        // Tạo tài khoản nhân viên mới
        $this->actingAs($admin)->post('/quan-tri/nguoi-dung/nhan-vien', [
            'ho_ten' => 'Nhân viên kiểm thử',
            'ten_dang_nhap' => 'nv_kiemthu_01',
            'email' => 'nv.kiemthu01@sportzone.local',
            'so_dien_thoai' => '0909123456',
            'mat_khau' => 'MatKhau@123',
            'vai_tro' => NguoiDung::VAI_TRO_NHAN_VIEN,
        ])->assertRedirect(route('admin.nguoi-dung.index'))
            ->assertSessionHas('flash_success');

        $nvMoi = NguoiDung::where('ten_dang_nhap', 'nv_kiemthu_01')->firstOrFail();
        $this->assertDatabaseHas('nhat_ky_hoat_dong', ['hanh_dong' => 'staff_created']);

        // Khóa tài khoản nhân viên vừa tạo
        $this->actingAs($admin)->post("/quan-tri/nguoi-dung/{$nvMoi->id}/trang-thai", [
            'trang_thai' => NguoiDung::TRANG_THAI_BI_KHOA,
            'ly_do' => 'Tạm khóa để kiểm tra',
        ])->assertRedirect(route('admin.nguoi-dung.index'));
        $this->assertSame(NguoiDung::TRANG_THAI_BI_KHOA, $nvMoi->fresh()->trang_thai);
        $this->assertDatabaseHas('nhat_ky_hoat_dong', ['hanh_dong' => 'user_status_override']);

        // Kiểm duyệt ẩn đánh giá và thêm phản hồi quản trị
        $don = DatSan::create([
            'ma_don' => 'TESTDG001',
            'nguoi_dung_id' => $khach->id,
            'san_id' => $san->id,
            'ngay_dat_san' => Carbon::now('Asia/Ho_Chi_Minh')->subDay()->toDateString(),
            'tong_tien' => 250000,
            'ty_le_coc' => 50,
            'tien_coc' => 125000,
            'tien_coc_da_thanh_toan' => 125000,
            'trang_thai' => DatSan::TRANG_THAI_HOAN_THANH,
            'thoi_diem_dat' => now()->subDays(2),
        ]);
        $danhGia = DanhGia::create([
            'dat_san_id' => $don->id,
            'nguoi_dung_id' => $khach->id,
            'san_id' => $san->id,
            'so_sao' => 5,
            'noi_dung' => 'Mặt sân đẹp, nhân viên nhiệt tình.',
            'hien_thi' => true,
        ]);

        $this->actingAs($admin)->from('/quan-tri/danh-gia')
            ->post("/quan-tri/danh-gia/{$danhGia->id}/duyet", [
                'phan_hoi_quan_tri' => 'Cảm ơn quý khách đã ủng hộ SportZone!',
            ])->assertRedirect('/quan-tri/danh-gia')
            ->assertSessionHas('flash_success');

        $danhGia->refresh();
        $this->assertFalse($danhGia->hien_thi);
        $this->assertSame('Cảm ơn quý khách đã ủng hộ SportZone!', $danhGia->phan_hoi_quan_tri);
        $this->assertDatabaseHas('nhat_ky_hoat_dong', ['hanh_dong' => 'review_moderated']);
    }

    public function test_dashboard_statistics_aggregation_chart_assets_and_reversed_date_filter(): void
    {
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'BD01')->firstOrFail();

        $tuNgay = Carbon::now('Asia/Ho_Chi_Minh')->subDays(5)->startOfDay();
        $ngayGiua = Carbon::now('Asia/Ho_Chi_Minh')->subDays(4)->toDateString();
        $denNgay = Carbon::now('Asia/Ho_Chi_Minh')->subDays(3)->startOfDay();

        // Đơn hoàn thành: thực thu 200.000đ (100k cọc + 100k tiền mặt)
        $donHoanThanh = DatSan::create([
            'ma_don' => 'TESTTK001',
            'nguoi_dung_id' => $khach->id,
            'san_id' => $san->id,
            'ngay_dat_san' => $ngayGiua,
            'tong_tien' => 200000,
            'ty_le_coc' => 50,
            'tien_coc' => 100000,
            'tien_coc_da_thanh_toan' => 100000,
            'trang_thai' => DatSan::TRANG_THAI_HOAN_THANH,
            'thoi_diem_dat' => now()->subDays(6),
        ]);
        ThanhToan::create([
            'dat_san_id' => $donHoanThanh->id,
            'ma_giao_dich' => 'VNP_TESTTK001',
            'cong_thanh_toan' => ThanhToan::CONG_VNPAY,
            'loai_thanh_toan' => ThanhToan::LOAI_DAT_COC,
            'so_tien' => 100000,
            'trang_thai' => ThanhToan::TRANG_THAI_THANH_CONG,
            'thoi_diem_thanh_toan' => now()->subDays(5),
        ]);
        ThanhToan::create([
            'dat_san_id' => $donHoanThanh->id,
            'ma_giao_dich' => 'CASH_TESTTK001',
            'cong_thanh_toan' => ThanhToan::CONG_TIEN_MAT,
            'loai_thanh_toan' => ThanhToan::LOAI_CON_LAI,
            'so_tien' => 100000,
            'trang_thai' => ThanhToan::TRANG_THAI_THANH_CONG,
            'thoi_diem_thanh_toan' => now()->subDays(4),
        ]);

        // Đơn đã hủy và đã hoàn cọc 50.000đ
        DatSan::create([
            'ma_don' => 'TESTTK002',
            'nguoi_dung_id' => $khach->id,
            'san_id' => $san->id,
            'ngay_dat_san' => $ngayGiua,
            'tong_tien' => 100000,
            'ty_le_coc' => 50,
            'tien_coc' => 50000,
            'tien_coc_da_thanh_toan' => 50000,
            'so_tien_hoan' => 50000,
            'trang_thai' => DatSan::TRANG_THAI_DA_HUY,
            'trang_thai_hoan_coc' => DatSan::HOAN_COC_DA_HOAN,
            'thoi_diem_dat' => now()->subDays(6),
        ]);

        // Đơn vắng mặt
        DatSan::create([
            'ma_don' => 'TESTTK003',
            'nguoi_dung_id' => $khach->id,
            'san_id' => $san->id,
            'ngay_dat_san' => $ngayGiua,
            'tong_tien' => 130000,
            'ty_le_coc' => 50,
            'tien_coc' => 65000,
            'tien_coc_da_thanh_toan' => 65000,
            'trang_thai' => DatSan::TRANG_THAI_VANG_MAT,
            'thoi_diem_dat' => now()->subDays(6),
        ]);

        $stats = app(ThongKeService::class)->tongHop($tuNgay, $denNgay);
        $this->assertSame(3, $stats['tong_luot_dat']);
        $this->assertSame(1, $stats['luot_hoan_thanh']);
        $this->assertSame(1, $stats['luot_huy']);
        $this->assertSame(1, $stats['luot_vang']);
        $this->assertSame(100000, $stats['tien_coc_thuc_nhan']);
        $this->assertSame(200000, $stats['tong_thuc_thu']);
        $this->assertSame(50000, $stats['tong_da_hoan']);
        $this->assertSame(150000, $stats['doanh_thu_rong']);
        $this->assertCount(3, $stats['doanh_thu_theo_ngay']);

        // Truyền ngược tu_ngay > den_ngay -> controller tự đảo lại & nạp đúng script Chart.js
        $this->actingAs($admin)
            ->get("/quan-tri?tu_ngay={$denNgay->toDateString()}&den_ngay={$tuNgay->toDateString()}")
            ->assertStatus(200)
            ->assertSee('chart.umd.min.js')
            ->assertSee('dashboard-charts.js')
            ->assertViewHas('thongKe', function (array $data) use ($tuNgay, $denNgay): bool {
                return $data['tu_ngay'] === $tuNgay->toDateString()
                    && $data['den_ngay'] === $denNgay->toDateString()
                    && $data['doanh_thu_rong'] === 150000;
            });
    }
}
