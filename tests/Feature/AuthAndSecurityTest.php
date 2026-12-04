<?php

namespace Tests\Feature;

use App\Models\DatSan;
use App\Models\LoaiSan;
use App\Models\NguoiDung;
use App\Models\San;
use Database\Seeders\KhungGioBangGiaSeeder;
use Database\Seeders\SanTheThaoSeeder;
use Database\Seeders\TaiKhoanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TaiKhoanSeeder::class);
        $this->seed(SanTheThaoSeeder::class);
        $this->seed(KhungGioBangGiaSeeder::class);
    }

    public function test_security_headers_and_csp_are_present(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("script-src 'self'", (string) $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('https://sandbox.vnpayment.vn', (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_register_login_change_password_and_logout_flow(): void
    {
        $reg = $this->post('/dang-ky', [
            'ho_ten' => 'Người Dùng Thử',
            'ten_dang_nhap' => 'nguoithu1',
            'email' => 'nguoithu1@sportzone.test',
            'so_dien_thoai' => '0912345678',
            'mat_khau' => 'MatKhau@123',
            'mat_khau_confirmation' => 'MatKhau@123',
        ]);
        $reg->assertRedirect('/dang-nhap');

        $user = NguoiDung::where('ten_dang_nhap', 'nguoithu1')->firstOrFail();
        $this->assertSame(NguoiDung::VAI_TRO_KHACH_HANG, $user->vai_tro);
        $this->assertTrue(Hash::check('MatKhau@123', $user->mat_khau));

        $login = $this->post('/dang-nhap', [
            'ten_dang_nhap' => 'nguoithu1',
            'mat_khau' => 'MatKhau@123',
        ]);
        $login->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $change = $this->post('/tai-khoan/doi-mat-khau', [
            'mat_khau_hien_tai' => 'MatKhau@123',
            'mat_khau_moi' => 'MatKhauMoi@456',
            'mat_khau_moi_confirmation' => 'MatKhauMoi@456',
        ]);
        $change->assertRedirect('/tai-khoan/doi-mat-khau');
        $this->assertTrue(Hash::check('MatKhauMoi@456', $user->fresh()->mat_khau));

        $this->post('/dang-xuat')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_brute_force_login_rate_limiting(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/dang-nhap', [
                'ten_dang_nhap' => 'khach1',
                'mat_khau' => 'SaiMatKhau',
            ])->assertSessionHasErrors('ten_dang_nhap');
        }

        $blocked = $this->post('/dang-nhap', [
            'ten_dang_nhap' => 'khach1',
            'mat_khau' => 'Khach@123',
        ]);
        $blocked->assertSessionHasErrors('ten_dang_nhap');
        $this->assertGuest();
    }

    public function test_rbac_prevents_unauthorized_role_access(): void
    {
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $nhanVien = NguoiDung::where('ten_dang_nhap', 'nhanvien1')->firstOrFail();
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();

        $this->get('/quan-tri')->assertRedirect('/dang-nhap');

        $this->actingAs($khach)->get('/quan-tri')->assertStatus(403);
        $this->actingAs($khach)->get('/nhan-vien/dat-san')->assertStatus(403);

        $this->actingAs($nhanVien)->get('/nhan-vien/dat-san')->assertStatus(200);
        $this->actingAs($nhanVien)->get('/quan-tri')->assertStatus(403);

        $this->actingAs($admin)->get('/quan-tri')->assertStatus(200);
    }

    public function test_idor_prevents_viewing_or_cancelling_other_users_booking(): void
    {
        $khach1 = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $khach2 = NguoiDung::where('ten_dang_nhap', 'khach2')->firstOrFail();
        $san = San::firstOrFail();

        $ngay = now('Asia/Ho_Chi_Minh')->addDays(3)->toDateString();

        $this->actingAs($khach1)->post('/dat-san', [
            'san_id' => $san->id,
            'ngay_dat_san' => $ngay,
            'khung_gio_ids' => [12, 13],
            'phuong_thuc_coc' => 'tai_quay',
        ])->assertRedirect();

        $don = DatSan::where('nguoi_dung_id', $khach1->id)->firstOrFail();

        $this->actingAs($khach2)->get("/dat-san/{$don->id}")->assertStatus(403);
        $this->actingAs($khach2)->post("/dat-san/{$don->id}/huy", [
            'ly_do_huy' => 'Cố tình hủy đơn người khác',
        ])->assertStatus(403);
        $this->actingAs($khach2)->getJson("/api/dat-san/{$don->id}")->assertStatus(403);
    }

    public function test_dangerous_file_upload_is_rejected(): void
    {
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();
        $loai = LoaiSan::firstOrFail();

        $fakePhp = UploadedFile::fake()->createWithContent('shell.php', '<?php echo "hack"; ?>');

        $res = $this->actingAs($admin)->post('/quan-tri/san', [
            'ma_san' => 'TEST99',
            'loai_san_id' => $loai->id,
            'ten' => 'Sân Test Upload',
            'khu_vuc' => 'Khu A',
            'suc_chua' => 10,
            'mo_ta' => 'Mô tả sân',
            'trang_thai' => 'hoat_dong',
            'hinh_anh_file' => $fakePhp,
        ]);

        $res->assertSessionHasErrors('hinh_anh_file');
        $this->assertDatabaseMissing('san', ['ma_san' => 'TEST99']);
    }
}
