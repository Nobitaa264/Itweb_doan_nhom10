<?php

namespace Tests\Feature;

use App\Models\LoaiSan;
use Database\Seeders\KhungGioBangGiaSeeder;
use Database\Seeders\SanTheThaoSeeder;
use Database\Seeders\TaiKhoanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourtApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TaiKhoanSeeder::class);
        $this->seed(SanTheThaoSeeder::class);
        $this->seed(KhungGioBangGiaSeeder::class);
    }

    public function test_api_returns_courts_with_expected_json_structure(): void
    {
        $this->getJson('/api/san')
            ->assertOk()
            ->assertJsonPath('thanh_cong', true)
            ->assertJsonPath('tong_so', 30)
            ->assertJsonPath('trang_hien_tai', 1)
            ->assertJsonCount(12, 'du_lieu');
    }

    public function test_api_filters_courts_by_court_type(): void
    {
        $loaiSanId = LoaiSan::where('ma', 'BDM')
            ->firstOrFail()
            ->id;

        $this->getJson('/api/san?loai_san_id=' . $loaiSanId)
            ->assertOk()
            ->assertJsonPath('tong_so', 10);

        $this->assertDatabaseHas('san', [
            'ma_san' => 'BD01',
            'loai_san_id' => $loaiSanId,
        ]);
    }

    public function test_api_searches_courts_by_keyword(): void
    {
        $this->getJson('/api/san?q=bong+da')
            ->assertOk()
            ->assertJsonPath('thanh_cong', true)
            ->assertJsonPath('tong_so', 10);
    }

    public function test_api_supports_pagination(): void
    {
        $this->getJson('/api/san?page=2')
            ->assertOk()
            ->assertJsonPath('trang_hien_tai', 2)
            ->assertJsonCount(12, 'du_lieu');
    }

    public function test_api_returns_404_for_missing_court(): void
    {
        $this->getJson('/api/san/999999')
            ->assertNotFound()
            ->assertJsonPath('thanh_cong', false);
    }

    public function test_api_returns_schedule_for_valid_date(): void
    {
        $ngay = now('Asia/Ho_Chi_Minh')
            ->addDay()
            ->toDateString();

        $this->getJson('/api/san/1/lich?ngay=' . $ngay)
            ->assertOk()
            ->assertJsonPath('thanh_cong', true);
    }

    public function test_api_rejects_invalid_court_type_id(): void
    {
        $this->getJson('/api/san?loai_san_id=abc')
            ->assertStatus(422)
            ->assertJsonPath('thanh_cong', false)
            ->assertJsonPath(
                'loi',
                'Dữ liệu tìm kiếm không hợp lệ.'
            );
    }

    public function test_api_rejects_invalid_calendar_date(): void
    {
        $this->getJson('/api/san/1/lich?ngay=2026-02-31')
            ->assertStatus(422)
            ->assertJsonPath('thanh_cong', false)
            ->assertJsonPath(
                'loi',
                'Ngày không hợp lệ. Định dạng yêu cầu: YYYY-MM-DD.'
            );
    }
}
