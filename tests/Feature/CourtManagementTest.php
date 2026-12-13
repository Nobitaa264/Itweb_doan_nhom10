<?php

namespace Tests\Feature;

use App\Models\LoaiSan;
use App\Models\NguoiDung;
use App\Models\San;
use Database\Seeders\KhungGioBangGiaSeeder;
use Database\Seeders\SanTheThaoSeeder;
use Database\Seeders\TaiKhoanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourtManagementTest extends TestCase
{
    use RefreshDatabase;

    protected NguoiDung $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TaiKhoanSeeder::class);
        $this->seed(SanTheThaoSeeder::class);
        $this->seed(KhungGioBangGiaSeeder::class);

        $this->admin = NguoiDung::where(
            'ten_dang_nhap',
            'admin'
        )->firstOrFail();
    }

    private function duLieuSan(array $overrides = []): array
    {
        $loaiSan = LoaiSan::firstOrFail();

        return array_merge([
            'ma_san' => 'TEST99',
            'loai_san_id' => $loaiSan->id,
            'ten' => 'Sân kiểm thử SportZone',
            'khu_vuc' => 'Khu kiểm thử',
            'suc_chua' => 10,
            'mo_ta' => 'Sân được tạo để kiểm thử chức năng quản lý.',
            'trang_thai' => San::TRANG_THAI_HOAT_DONG,
        ], $overrides);
    }

    public function test_admin_can_view_court_management(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.san.index'))
            ->assertOk();
    }

    public function test_admin_can_create_court(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.san.store'), $this->duLieuSan());

        $response->assertRedirect();

        $this->assertDatabaseHas('san', [
            'ma_san' => 'TEST99',
            'ten' => 'Sân kiểm thử SportZone',
            'suc_chua' => 10,
        ]);
    }

    public function test_admin_can_update_court(): void
    {
        $san = San::firstOrFail();

        $response = $this->actingAs($this->admin)
            ->put(route('admin.san.update', $san), [
                'ma_san' => $san->ma_san,
                'loai_san_id' => $san->loai_san_id,
                'ten' => 'Sân đã cập nhật',
                'khu_vuc' => $san->khu_vuc,
                'suc_chua' => 12,
                'mo_ta' => 'Nội dung đã được cập nhật.',
                'trang_thai' => San::TRANG_THAI_HOAT_DONG,
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('san', [
            'id' => $san->id,
            'ten' => 'Sân đã cập nhật',
            'suc_chua' => 12,
        ]);
    }

    public function test_admin_can_delete_court_without_dependencies(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.san.store'), $this->duLieuSan())
            ->assertRedirect();

        $san = San::where('ma_san', 'TEST99')->firstOrFail();

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.san.destroy', $san));

        $response->assertRedirect();

        $this->assertDatabaseMissing('san', [
            'id' => $san->id,
        ]);
    }

    public function test_admin_can_create_court_type(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.loai-san.store'), [
                'ma' => 'TESTTYPE',
                'ten' => 'Bóng rổ thử nghiệm',
                'mo_ta' => 'Loại sân dùng để kiểm thử.',
                'trang_thai' => 1,
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('loai_san', [
            'ma' => 'TESTTYPE',
            'ten' => 'Bóng rổ thử nghiệm',
            'trang_thai' => 1,
        ]);
    }

    public function test_admin_can_update_court_type(): void
    {
        $loaiSan = LoaiSan::firstOrFail();

        $response = $this->actingAs($this->admin)
            ->put(route('admin.loai-san.update', $loaiSan), [
                'ma' => $loaiSan->ma,
                'ten' => 'Loại sân đã cập nhật',
                'mo_ta' => 'Mô tả loại sân đã thay đổi.',
                'trang_thai' => 1,
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('loai_san', [
            'id' => $loaiSan->id,
            'ten' => 'Loại sân đã cập nhật',
        ]);
    }

    public function test_admin_can_delete_unused_court_type(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.loai-san.store'), [
                'ma' => 'DELETE01',
                'ten' => 'Loại sân chờ xóa',
                'mo_ta' => 'Loại sân không có sân tham chiếu.',
                'trang_thai' => 1,
            ])
            ->assertRedirect();

        $loaiSan = LoaiSan::where('ma', 'DELETE01')->firstOrFail();

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.loai-san.destroy', $loaiSan));

        $response->assertRedirect();

        $this->assertDatabaseMissing('loai_san', [
            'id' => $loaiSan->id,
        ]);
    }

    public function test_duplicate_court_code_is_rejected(): void
    {
        $maSanDaTonTai = San::firstOrFail()->ma_san;

        $response = $this->actingAs($this->admin)
            ->post(route('admin.san.store'), $this->duLieuSan([
                'ma_san' => $maSanDaTonTai,
            ]));

        $response->assertRedirect();

        $this->assertSame(
            1,
            San::where('ma_san', $maSanDaTonTai)->count()
        );
    }

    public function test_invalid_court_capacity_is_rejected(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.san.store'), $this->duLieuSan([
                'ma_san' => 'TEST98',
                'suc_chua' => 1,
            ]));

        $response->assertSessionHasErrors('suc_chua');

        $this->assertDatabaseMissing('san', [
            'ma_san' => 'TEST98',
        ]);
    }

    public function test_guest_cannot_access_court_management(): void
    {
        $this->get(route('admin.san.index'))
            ->assertRedirect('/dang-nhap');

        $this->get(route('admin.loai-san.index'))
            ->assertRedirect('/dang-nhap');
    }

    public function test_customer_cannot_create_or_update_court(): void
    {
        $khach = NguoiDung::where(
            'ten_dang_nhap',
            'khach1'
        )->firstOrFail();

        $this->actingAs($khach)
            ->post(route('admin.san.store'), $this->duLieuSan())
            ->assertForbidden();

        $san = San::firstOrFail();

        $this->actingAs($khach)
            ->put(route('admin.san.update', $san), [
                'ma_san' => $san->ma_san,
                'loai_san_id' => $san->loai_san_id,
                'ten' => 'Không được phép sửa',
                'khu_vuc' => $san->khu_vuc,
                'suc_chua' => 10,
                'mo_ta' => 'Thử truy cập trái phép.',
                'trang_thai' => San::TRANG_THAI_HOAT_DONG,
            ])
            ->assertForbidden();
    }
}
