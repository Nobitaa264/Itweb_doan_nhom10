<?php

namespace Tests\Feature;

use App\Models\DatSan;
use App\Models\KhungGio;
use App\Models\LichChiemCho;
use App\Models\NguoiDung;
use App\Models\San;
use App\Services\DatSanService;
use Carbon\Carbon;
use Database\Seeders\KhungGioBangGiaSeeder;
use Database\Seeders\SanTheThaoSeeder;
use Database\Seeders\TaiKhoanSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TaiKhoanSeeder::class);
        $this->seed(SanTheThaoSeeder::class);
        $this->seed(KhungGioBangGiaSeeder::class);
    }

    // BK01: Chan dat trung san va khung gio
    public function test_duplicate_booking_is_rejected(): void
    {
        $khach1 = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $khach2 = NguoiDung::where('ten_dang_nhap', 'khach2')->firstOrFail();

        $san = San::where('ma_san', 'BD01')->firstOrFail();
        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(3)->toDateString();

        $service = app(DatSanService::class);

        $service->taoDonDatSan($khach1, $san->id, $ngay, [12, 13]);

        $this->expectException(DomainException::class);

        $service->taoDonDatSan($khach2, $san->id, $ngay, [13, 14]);
    }

    // BK02: Cung khung gio nhung khac san
    public function test_same_slot_on_different_courts_is_allowed(): void
    {
        $khach1 = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $khach2 = NguoiDung::where('ten_dang_nhap', 'khach2')->firstOrFail();

        $san1 = San::where('ma_san', 'BD01')->firstOrFail();
        $san2 = San::where('ma_san', 'BD02')->firstOrFail();

        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(3)->toDateString();

        $service = app(DatSanService::class);

        $don1 = $service->taoDonDatSan($khach1, $san1->id, $ngay, [12]);
        $don2 = $service->taoDonDatSan($khach2, $san2->id, $ngay, [12]);

        $this->assertNotSame($don1->id, $don2->id);

        $this->assertDatabaseHas('lich_chiem_cho', [
            'dat_san_id' => $don1->id,
        ]);

        $this->assertDatabaseHas('lich_chiem_cho', [
            'dat_san_id' => $don2->id,
        ]);
    }

    // BK03: Cung san va khung gio nhung khac ngay
    public function test_same_court_on_different_dates_is_allowed(): void
    {
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'BD01')->firstOrFail();

        $ngay1 = Carbon::now('Asia/Ho_Chi_Minh')->addDays(3)->toDateString();
        $ngay2 = Carbon::now('Asia/Ho_Chi_Minh')->addDays(4)->toDateString();

        $service = app(DatSanService::class);

        $don1 = $service->taoDonDatSan($khach, $san->id, $ngay1, [12]);
        $don2 = $service->taoDonDatSan($khach, $san->id, $ngay2, [12]);

        $this->assertNotSame($don1->id, $don2->id);

        $this->assertSame(
            2,
            LichChiemCho::whereIn('dat_san_id', [$don1->id, $don2->id])->count()
        );
    }

    // BK04: Khong de lai du lieu do dang khi dat trung
    public function test_failed_booking_does_not_leave_partial_records(): void
    {
        $khach1 = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $khach2 = NguoiDung::where('ten_dang_nhap', 'khach2')->firstOrFail();

        $san = San::where('ma_san', 'BD01')->firstOrFail();
        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(3)->toDateString();

        $service = app(DatSanService::class);

        $service->taoDonDatSan($khach1, $san->id, $ngay, [12]);

        $soDonTruoc = DatSan::count();
        $soLichTruoc = LichChiemCho::count();

        try {
            $service->taoDonDatSan($khach2, $san->id, $ngay, [12, 13]);

            $this->fail('He thong phai tu choi dat trung.');
        } catch (DomainException $e) {
            $this->assertSame($soDonTruoc, DatSan::count());
            $this->assertSame($soLichTruoc, LichChiemCho::count());
        }
    }

    // BK05: API dat san hop le
    public function test_booking_api_creates_valid_booking(): void
    {
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'BD01')->firstOrFail();

        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(3)->toDateString();

        $response = $this->actingAs($khach)->postJson('/api/dat-san', [
            'san_id' => $san->id,
            'ngay_dat_san' => $ngay,
            'khung_gio_ids' => [12, 13],
            'ghi_chu' => 'Booking API test',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('thanh_cong', true);

        $this->assertDatabaseHas('dat_san', [
            'nguoi_dung_id' => $khach->id,
            'san_id' => $san->id,
        ]);
    }

    // BK06: API tu choi dat trung
    public function test_booking_api_rejects_duplicate_booking(): void
    {
        $khach1 = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $khach2 = NguoiDung::where('ten_dang_nhap', 'khach2')->firstOrFail();

        $san = San::where('ma_san', 'BD01')->firstOrFail();
        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(3)->toDateString();

        $service = app(DatSanService::class);

        $service->taoDonDatSan($khach1, $san->id, $ngay, [12]);

        $response = $this->actingAs($khach2)->postJson('/api/dat-san', [
            'san_id' => $san->id,
            'ngay_dat_san' => $ngay,
            'khung_gio_ids' => [12],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('thanh_cong', false);
    }

    // BK07: API tu choi du lieu khong hop le
    public function test_booking_api_rejects_invalid_data(): void
    {
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();

        $response = $this->actingAs($khach)->postJson('/api/dat-san', []);

        $response->assertStatus(422);
    }

    // BK08: API yeu cau dang nhap
    public function test_booking_api_requires_authentication(): void
    {
        $response = $this->postJson('/api/dat-san', [
            'san_id' => 1,
            'ngay_dat_san' => Carbon::now('Asia/Ho_Chi_Minh')->addDays(3)->toDateString(),
            'khung_gio_ids' => [12],
        ]);

        $response->assertStatus(401);
    }
}
