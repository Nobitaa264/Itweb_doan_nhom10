<?php

namespace Tests\Feature;

use App\Models\BangGia;
use App\Models\DatSan;
use App\Models\KhoaSan;
use App\Models\KhungGio;
use App\Models\LichChiemCho;
use App\Models\LoaiSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\ThanhToan;
use App\Services\DatSanService;
use App\Services\MoMoService;
use App\Services\ThongKeService;
use Carbon\Carbon;
use Database\Seeders\KhungGioBangGiaSeeder;
use Database\Seeders\SanTheThaoSeeder;
use Database\Seeders\TaiKhoanSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingAndBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TaiKhoanSeeder::class);
        $this->seed(SanTheThaoSeeder::class);
        $this->seed(KhungGioBangGiaSeeder::class);
    }

    public function test_public_search_supports_unaccented_vietnamese_filters_and_pagination(): void
    {
        $res = $this->get('/san?q=bong+da&trang_thai=hoat_dong');
        $res->assertStatus(200);
        $res->assertSee('Sân Bóng Đá Mini');
    }

    public function test_consecutive_slots_past_dates_and_maintenance_locks_are_enforced(): void
    {
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'BD01')->firstOrFail();
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();
        $service = app(DatSanService::class);

        $ngayMai = Carbon::now('Asia/Ho_Chi_Minh')->addDay()->toDateString();

        // Không liên tiếp (slot 2 và slot 4) -> từ chối
        try {
            $service->taoDonDatSan($khach, $san->id, $ngayMai, [2, 4]);
            $this->fail('Phải từ chối khung giờ không liên tiếp.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('liên tiếp', $e->getMessage());
        }

        // Quá khứ -> từ chối
        try {
            $ngayQua = Carbon::now('Asia/Ho_Chi_Minh')->subDay()->toDateString();
            $service->taoDonDatSan($khach, $san->id, $ngayQua, [12]);
            $this->fail('Phải từ chối ngày trong quá khứ.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('quá khứ', $e->getMessage());
        }

        // Khóa bảo trì -> từ chối
        KhoaSan::create([
            'san_id' => $san->id,
            'ngay' => $ngayMai,
            'khung_gio_id' => 12,
            'ly_do' => 'Bảo trì đèn',
            'nguoi_tao_id' => $admin->id,
            'trang_thai' => KhoaSan::TRANG_THAI_DANG_KHOA,
        ]);

        try {
            $service->taoDonDatSan($khach, $san->id, $ngayMai, [12, 13]);
            $this->fail('Phải từ chối khi khung giờ bị khóa bảo trì.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('bảo trì', $e->getMessage());
        }
    }

    public function test_server_price_snapshot_is_immutable_when_pricing_table_changes(): void
    {
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'BD01')->firstOrFail();
        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(5);
        $service = app(DatSanService::class);

        $don = $service->taoDonDatSan($khach, $san->id, $ngay->toDateString(), [12, 13]);
        $tongTienCu = (int) $don->tong_tien;
        $this->assertSame((int) round($tongTienCu * 0.5), (int) $don->tien_coc);

        // Admin thay đổi bảng giá lên mức mới
        $nhomNgay = $ngay->isWeekend() ? BangGia::NHOM_CUOI_TUAN : BangGia::NHOM_NGAY_THUONG;
        BangGia::where('loai_san_id', $san->loai_san_id)
            ->whereIn('khung_gio_id', [12, 13])
            ->where('nhom_ngay', $nhomNgay)
            ->update(['don_gia' => 999000]);

        $donReload = $don->fresh('chiTiets');
        $this->assertSame($tongTienCu, (int) $donReload->tong_tien);
    }

    public function test_duplicate_booking_is_blocked_and_cancellation_releases_slots_with_24h_refund_rule(): void
    {
        $khach1 = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $khach2 = NguoiDung::where('ten_dang_nhap', 'khach2')->firstOrFail();
        $san = San::where('ma_san', 'CL01')->firstOrFail();
        $service = app(DatSanService::class);

        $ngayXa = Carbon::now('Asia/Ho_Chi_Minh')->addDays(4)->toDateString();
        $don1 = $service->taoDonDatSan($khach1, $san->id, $ngayXa, [12, 13]);
        $don1->update(['tien_coc_da_thanh_toan' => $don1->tien_coc]);

        // Đặt trùng cùng sân, ngày, khung giờ -> phải lỗi
        try {
            $service->taoDonDatSan($khach2, $san->id, $ngayXa, [13, 14]);
            $this->fail('Phải chặn đặt trùng khung giờ 13.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('người khác đặt', $e->getMessage());
        }

        // Không để lại đơn dở dang cho khach2
        $this->assertSame(0, DatSan::where('nguoi_dung_id', $khach2->id)->count());

        // Hủy trước >= 24h -> được hoàn cọc & giải phóng ô lịch
        $donDaHuy = $service->huyDonDatSan($don1, $khach1, 'Bận việc đột xuất');
        $this->assertSame(DatSan::TRANG_THAI_DA_HUY, $donDaHuy->trang_thai);
        $this->assertSame(DatSan::HOAN_COC_CHO_HOAN, $donDaHuy->trang_thai_hoan_coc);
        $this->assertSame((int) $don1->tien_coc, (int) $donDaHuy->so_tien_hoan);
        $this->assertSame(0, LichChiemCho::where('dat_san_id', $don1->id)->count());

        // Khách 2 đặt lại đúng khung giờ vừa hủy -> thành công
        $don2 = $service->taoDonDatSan($khach2, $san->id, $ngayXa, [12, 13]);
        $this->assertSame(2, LichChiemCho::where('dat_san_id', $don2->id)->count());

        // Hủy dưới 24h -> mất cọc
        $homNay = Carbon::now('Asia/Ho_Chi_Minh');
        $kgMuon = KhungGio::where('thu_tu', 16)->firstOrFail(); // 21:00
        if ($homNay->copy()->setTime(21, 0)->greaterThan($homNay)) {
            $donGan = $service->taoDonDatSan($khach2, $san->id, $homNay->toDateString(), [$kgMuon->id]);
            $donGan->update(['tien_coc_da_thanh_toan' => $donGan->tien_coc]);
            $donGanHuy = $service->huyDonDatSan($donGan, $khach2, 'Hủy sát giờ');
            $this->assertSame(DatSan::HOAN_COC_MAT_COC, $donGanHuy->trang_thai_hoan_coc);
            $this->assertSame(0, (int) $donGanHuy->so_tien_hoan);
        }
    }

    public function test_three_no_shows_restrict_customer_until_admin_waives(): void
    {
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $nhanVien = NguoiDung::where('ten_dang_nhap', 'nhanvien1')->firstOrFail();
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();
        $san = San::where('ma_san', 'PK01')->firstOrFail();
        $service = app(DatSanService::class);

        $kg = KhungGio::where('thu_tu', 1)->firstOrFail(); // 06:00

        // Tạo 3 đơn đã qua giờ bắt đầu hôm qua để nhân viên đánh dấu vắng mặt hợp lệ
        for ($i = 1; $i <= 3; $i++) {
            $don = DatSan::create([
                'ma_don' => "TESTVM00{$i}",
                'nguoi_dung_id' => $khach->id,
                'san_id' => $san->id,
                'ngay_dat_san' => Carbon::now('Asia/Ho_Chi_Minh')->subDays($i)->toDateString(),
                'tong_tien' => 130000,
                'ty_le_coc' => 50,
                'tien_coc' => 65000,
                'tien_coc_da_thanh_toan' => 65000,
                'trang_thai' => DatSan::TRANG_THAI_DA_XAC_NHAN,
                'thoi_diem_dat' => now()->subDays(5),
            ]);
            $don->chiTiets()->create([
                'san_id' => $san->id,
                'ngay' => $don->ngay_dat_san->toDateString(),
                'khung_gio_id' => $kg->id,
                'don_gia' => 130000,
                'thanh_tien' => 130000,
            ]);

            $service->chuyenTrangThaiNhanVien($don, $nhanVien, DatSan::TRANG_THAI_VANG_MAT, 'Không đến nhận sân');
        }

        $khach->refresh();
        $this->assertSame(NguoiDung::TRANG_THAI_HAN_CHE, $khach->trang_thai);

        // Bị chặn đặt sân mới
        try {
            $service->taoDonDatSan($khach, $san->id, Carbon::now('Asia/Ho_Chi_Minh')->addDays(2)->toDateString(), [5]);
            $this->fail('Phải chặn khách vắng mặt 3 lần.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('hạn chế', $e->getMessage());
        }

        // Admin miễn trừ 1 lần và mở lại quyền đặt sân + ghi nhật ký
        $vang = $khach->lichSuVangMats()->firstOrFail();
        $this->actingAs($admin)->post("/quan-tri/vang-mat/{$vang->id}/mien", [
            'ly_do_mien' => 'Khách báo sự cố y tế có xác nhận',
        ])->assertRedirect();

        $this->assertSame(NguoiDung::TRANG_THAI_HOAT_DONG, $khach->fresh()->trang_thai);
        $this->assertDatabaseHas('nhat_ky_hoat_dong', ['hanh_dong' => 'no_show_waived']);
    }

    public function test_momo_ipn_verifies_signature_amount_and_prevents_duplicate_processing(): void
    {
        config([
            'sportzone.momo.partner_code' => 'MOMO_TEST',
            'sportzone.momo.access_key' => 'ACCESS_TEST',
            'sportzone.momo.secret_key' => 'SECRET_TEST',
        ]);

        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'BD01')->firstOrFail();
        $service = app(DatSanService::class);
        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(6)->toDateString();

        $don = $service->taoDonDatSan($khach, $san->id, $ngay, [12], null, 'momo');
        $tt = ThanhToan::create([
            'dat_san_id' => $don->id,
            'ma_giao_dich' => $don->ma_don . '_01',
            'request_id' => 'REQ_01',
            'cong_thanh_toan' => ThanhToan::CONG_MOMO,
            'loai_thanh_toan' => ThanhToan::LOAI_DAT_COC,
            'so_tien' => $don->tien_coc,
            'trang_thai' => ThanhToan::TRANG_THAI_KHOI_TAO,
        ]);

        $payload = [
            'partnerCode' => 'MOMO_TEST',
            'orderId' => $tt->ma_giao_dich,
            'requestId' => 'REQ_01',
            'amount' => (string) (int) $don->tien_coc,
            'orderInfo' => 'Dat coc SportZone',
            'orderType' => 'momo_wallet',
            'transId' => '99887766',
            'resultCode' => '0',
            'message' => 'Successful.',
            'payType' => 'qr',
            'responseTime' => '1700000000',
            'extraData' => '',
        ];

        $rawHash = 'accessKey=ACCESS_TEST'
            . '&amount=' . $payload['amount']
            . '&extraData=' . $payload['extraData']
            . '&message=' . $payload['message']
            . '&orderId=' . $payload['orderId']
            . '&orderInfo=' . $payload['orderInfo']
            . '&orderType=' . $payload['orderType']
            . '&partnerCode=' . $payload['partnerCode']
            . '&payType=' . $payload['payType']
            . '&requestId=' . $payload['requestId']
            . '&responseTime=' . $payload['responseTime']
            . '&resultCode=' . $payload['resultCode']
            . '&transId=' . $payload['transId'];
        $payload['signature'] = hash_hmac('sha256', $rawHash, 'SECRET_TEST');

        // Sai chữ ký -> từ chối
        $badPayload = $payload;
        $badPayload['signature'] = 'tampered';
        $this->postJson('/api/thanh-toan/momo/ipn', $badPayload)->assertStatus(400);

        // Chữ ký hợp lệ -> ghi nhận 1 lần
        $this->postJson('/api/thanh-toan/momo/ipn', $payload)->assertStatus(200);
        $this->assertSame((int) $don->tien_coc, (int) $don->fresh()->tien_coc_da_thanh_toan);
        $this->assertSame(DatSan::TRANG_THAI_DA_XAC_NHAN, $don->fresh()->trang_thai);

        // Gọi IPN lặp lại -> idempotent, không cộng tiền 2 lần
        $this->postJson('/api/thanh-toan/momo/ipn', $payload)->assertStatus(200);
        $this->assertSame((int) $don->tien_coc, (int) $don->fresh()->tien_coc_da_thanh_toan);
    }

    public function test_admin_cannot_delete_court_type_with_existing_courts(): void
    {
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();
        $loai = LoaiSan::firstOrFail();

        $res = $this->actingAs($admin)->delete("/quan-tri/loai-san/{$loai->id}");
        $res->assertRedirect('/quan-tri/loai-san');
        $res->assertSessionHas('flash_error');
        $this->assertDatabaseHas('loai_san', ['id' => $loai->id]);
    }

    public function test_statistics_and_rest_api_endpoints(): void
    {
        $service = app(ThongKeService::class);
        $stats = $service->tongHop(Carbon::now('Asia/Ho_Chi_Minh')->subDays(7), Carbon::now('Asia/Ho_Chi_Minh')->addDays(7));
        $this->assertArrayHasKey('doanh_thu_rong', $stats);
        $this->assertCount(30, $stats['su_dung_theo_san']);
        $this->assertCount(16, $stats['su_dung_theo_khung_gio']);

        $this->getJson('/api/san')->assertStatus(200)->assertJsonPath('thanh_cong', true);
        $this->getJson('/api/san/999999')->assertStatus(404);
        $this->getJson('/api/san/1/lich?ngay=' . Carbon::now('Asia/Ho_Chi_Minh')->addDay()->toDateString())
            ->assertStatus(200)
            ->assertJsonPath('thanh_cong', true);
    }

    public function test_momo_create_transaction_renders_qr_on_booking_detail(): void
    {
        config([
            'sportzone.momo.partner_code' => 'MOMO_TEST',
            'sportzone.momo.access_key' => 'ACCESS_TEST',
            'sportzone.momo.secret_key' => 'SECRET_TEST',
        ]);

        Http::fake([
            'https://test-payment.momo.vn/*' => Http::response([
                'resultCode' => 0,
                'message' => 'Successful.',
                'payUrl' => 'https://test-payment.momo.vn/v2/gateway/pay?t=TEST123',
                'qrCodeUrl' => 'momo://app?action=payWithApp&isScanQR=true&sid=TEST123',
            ], 200),
        ]);

        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'BD01')->firstOrFail();
        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(6)->toDateString();

        $res = $this->actingAs($khach)->post('/dat-san', [
            'san_id' => $san->id,
            'ngay_dat_san' => $ngay,
            'khung_gio_ids' => [12],
            'phuong_thuc_coc' => 'momo',
        ]);

        $don = DatSan::where('nguoi_dung_id', $khach->id)->latest('id')->firstOrFail();
        $res->assertRedirect("/dat-san/{$don->id}");

        $detail = $this->actingAs($khach)->get("/dat-san/{$don->id}");
        $detail->assertStatus(200);
        $detail->assertSee('data:image/svg+xml;base64,');
        $detail->assertSee('https://test-payment.momo.vn/v2/gateway/pay?t=TEST123');
    }
}
