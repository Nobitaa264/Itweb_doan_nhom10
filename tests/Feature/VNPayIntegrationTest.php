<?php

namespace Tests\Feature;

use App\Models\DatSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\ThanhToan;
use Carbon\Carbon;
use Database\Seeders\KhungGioBangGiaSeeder;
use Database\Seeders\SanTheThaoSeeder;
use Database\Seeders\TaiKhoanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VNPayIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private string $tmnCode = 'VNPAYTEST01';
    private string $hashSecret = 'TEST_HASH_SECRET_KEY_1234567890';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TaiKhoanSeeder::class);
        $this->seed(SanTheThaoSeeder::class);
        $this->seed(KhungGioBangGiaSeeder::class);

        config([
            'sportzone.vnpay.tmn_code' => $this->tmnCode,
            'sportzone.vnpay.hash_secret' => $this->hashSecret,
            'sportzone.vnpay.payment_url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
            'sportzone.vnpay.return_url' => 'https://itwebdoannhom10-production.up.railway.app/payment/vnpay/return',
        ]);
    }

    private function signParams(array $params): array
    {
        ksort($params);
        $hashData = '';
        $first = true;
        foreach ($params as $key => $val) {
            $piece = urlencode((string) $key) . '=' . urlencode((string) $val);
            $hashData .= ($first ? '' : '&') . $piece;
            $first = false;
        }
        $params['vnp_SecureHash'] = hash_hmac('sha512', $hashData, $this->hashSecret);

        return $params;
    }

    public function test_vnpay_payment_url_generation_and_50_percent_deposit(): void
    {
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'BD01')->firstOrFail();
        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(5)->toDateString();

        $res = $this->actingAs($khach)->post('/dat-san', [
            'san_id' => $san->id,
            'ngay_dat_san' => $ngay,
            'khung_gio_ids' => [12],
            'phuong_thuc_coc' => 'vnpay',
        ]);

        $location = (string) $res->headers->get('Location');
        $res->assertRedirect();
        $this->assertStringStartsWith('https://sandbox.vnpayment.vn/paymentv2/vpcpay.html?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $don = DatSan::where('nguoi_dung_id', $khach->id)->latest('id')->firstOrFail();

        $this->assertSame($this->tmnCode, $query['vnp_TmnCode']);
        $this->assertSame((string) ((int) $don->tien_coc * 100), $query['vnp_Amount']);
        $this->assertNotEmpty($query['vnp_SecureHash']);
        $this->assertDatabaseHas('thanh_toan', [
            'dat_san_id' => $don->id,
            'cong_thanh_toan' => ThanhToan::CONG_VNPAY,
            'ma_giao_dich' => $query['vnp_TxnRef'],
            'so_tien' => $don->tien_coc,
            'trang_thai' => ThanhToan::TRANG_THAI_KHOI_TAO,
        ]);
    }

    public function test_vnpay_return_url_does_not_mark_order_paid_even_with_valid_signature(): void
    {
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'CL01')->firstOrFail();
        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(5)->toDateString();

        $res = $this->actingAs($khach)->post('/dat-san', [
            'san_id' => $san->id,
            'ngay_dat_san' => $ngay,
            'khung_gio_ids' => [5],
            'phuong_thuc_coc' => 'vnpay',
        ]);

        parse_str((string) parse_url((string) $res->headers->get('Location'), PHP_URL_QUERY), $query);
        $don = DatSan::where('nguoi_dung_id', $khach->id)->latest('id')->firstOrFail();

        $returnParams = $this->signParams([
            'vnp_TmnCode' => $this->tmnCode,
            'vnp_Amount' => (string) ((int) $don->tien_coc * 100),
            'vnp_TxnRef' => $query['vnp_TxnRef'],
            'vnp_ResponseCode' => '00',
            'vnp_TransactionNo' => '14567890',
        ]);

        $this->actingAs($khach)->get('/payment/vnpay/return?' . http_build_query($returnParams))
            ->assertRedirect("/dat-san/{$don->id}");

        // Return URL KHÔNG được phép tự đánh dấu đã thanh toán
        $don->refresh();
        $this->assertSame(0, (int) $don->tien_coc_da_thanh_toan);
        $this->assertSame(DatSan::TRANG_THAI_CHO_COC, $don->trang_thai);

        // Sửa tham số trên Return URL -> bị từ chối chữ ký
        $tampered = $returnParams;
        $tampered['vnp_Amount'] = '100';
        $this->actingAs($khach)->get('/payment/vnpay/return?' . http_build_query($tampered))
            ->assertRedirect('/dat-san-cua-toi')
            ->assertSessionHas('flash_error');
    }

    public function test_vnpay_ipn_verifies_signature_amount_order_and_idempotency(): void
    {
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'PK01')->firstOrFail();
        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(5)->toDateString();

        $res = $this->actingAs($khach)->post('/dat-san', [
            'san_id' => $san->id,
            'ngay_dat_san' => $ngay,
            'khung_gio_ids' => [8],
            'phuong_thuc_coc' => 'vnpay',
        ]);

        parse_str((string) parse_url((string) $res->headers->get('Location'), PHP_URL_QUERY), $query);
        $don = DatSan::where('nguoi_dung_id', $khach->id)->latest('id')->firstOrFail();
        $txnRef = $query['vnp_TxnRef'];

        $validIpn = $this->signParams([
            'vnp_TmnCode' => $this->tmnCode,
            'vnp_Amount' => (string) ((int) $don->tien_coc * 100),
            'vnp_TxnRef' => $txnRef,
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            'vnp_TransactionNo' => '99887766',
        ]);

        // 1. Sai chữ ký -> RspCode 97
        $badSig = $validIpn;
        $badSig['vnp_SecureHash'] = 'tampered';
        $this->getJson('/api/payment/vnpay/ipn?' . http_build_query($badSig))
            ->assertStatus(200)
            ->assertJson(['RspCode' => '97']);

        // 2. Mã giao dịch không tồn tại -> RspCode 01
        $notFound = $this->signParams([
            'vnp_TmnCode' => $this->tmnCode,
            'vnp_Amount' => '5000000',
            'vnp_TxnRef' => 'UNKNOWN_REF',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]);
        $this->getJson('/api/payment/vnpay/ipn?' . http_build_query($notFound))
            ->assertJson(['RspCode' => '01']);

        // 3. Sai số tiền -> RspCode 04
        $badAmount = $this->signParams([
            'vnp_TmnCode' => $this->tmnCode,
            'vnp_Amount' => '100000',
            'vnp_TxnRef' => $txnRef,
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]);
        $this->getJson('/api/payment/vnpay/ipn?' . http_build_query($badAmount))
            ->assertJson(['RspCode' => '04']);

        // 4. IPN hợp lệ lần 1 -> RspCode 00, cập nhật 50% cọc & trạng thái đơn
        $this->getJson('/api/payment/vnpay/ipn?' . http_build_query($validIpn))
            ->assertJson(['RspCode' => '00']);

        $don->refresh();
        $this->assertSame((int) $don->tien_coc, (int) $don->tien_coc_da_thanh_toan);
        $this->assertSame(DatSan::TRANG_THAI_DA_XAC_NHAN, $don->trang_thai);

        // 5. IPN gửi trùng lần 2 -> RspCode 02, không cộng tiền 2 lần
        $this->getJson('/api/payment/vnpay/ipn?' . http_build_query($validIpn))
            ->assertJson(['RspCode' => '02']);
        $this->assertSame((int) $don->tien_coc, (int) $don->fresh()->tien_coc_da_thanh_toan);
    }

    public function test_vnpay_failed_or_cancelled_ipn_does_not_mark_paid_and_cash_method_still_works(): void
    {
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $san = San::where('ma_san', 'PK02')->firstOrFail();
        $ngay = Carbon::now('Asia/Ho_Chi_Minh')->addDays(5)->toDateString();

        $res = $this->actingAs($khach)->post('/dat-san', [
            'san_id' => $san->id,
            'ngay_dat_san' => $ngay,
            'khung_gio_ids' => [7],
            'phuong_thuc_coc' => 'vnpay',
        ]);

        parse_str((string) parse_url((string) $res->headers->get('Location'), PHP_URL_QUERY), $query);
        $don = DatSan::where('nguoi_dung_id', $khach->id)->latest('id')->firstOrFail();

        $cancelIpn = $this->signParams([
            'vnp_TmnCode' => $this->tmnCode,
            'vnp_Amount' => (string) ((int) $don->tien_coc * 100),
            'vnp_TxnRef' => $query['vnp_TxnRef'],
            'vnp_ResponseCode' => '24',
            'vnp_TransactionStatus' => '02',
        ]);

        $this->getJson('/api/payment/vnpay/ipn?' . http_build_query($cancelIpn))
            ->assertJson(['RspCode' => '00']);

        $don->refresh();
        $this->assertSame(0, (int) $don->tien_coc_da_thanh_toan);
        $this->assertSame(DatSan::TRANG_THAI_CHO_COC, $don->trang_thai);

        // Thanh toán tại quầy vẫn hoạt động bình thường
        $san2 = San::where('ma_san', 'PK03')->firstOrFail();
        $this->actingAs($khach)->post('/dat-san', [
            'san_id' => $san2->id,
            'ngay_dat_san' => $ngay,
            'khung_gio_ids' => [7],
            'phuong_thuc_coc' => 'tai_quay',
        ])->assertRedirect();

        $this->assertDatabaseHas('dat_san', [
            'san_id' => $san2->id,
            'trang_thai' => DatSan::TRANG_THAI_CHO_XAC_NHAN,
        ]);
    }
}
