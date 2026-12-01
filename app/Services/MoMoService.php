<?php

namespace App\Services;

use App\Models\DatSan;
use App\Models\HoanCoc;
use App\Models\LichSuTrangThaiDatSan;
use App\Models\ThanhToan;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MoMoService
{
    public function daCauHinh(): bool
    {
        return trim((string) config('sportzone.momo.partner_code')) !== ''
            && trim((string) config('sportzone.momo.access_key')) !== ''
            && trim((string) config('sportzone.momo.secret_key')) !== '';
    }

    /**
     * Gửi yêu cầu tạo giao dịch thanh toán đặt cọc thật lên MoMo Sandbox API v2.
     */
    public function taoGiaoDichCoc(DatSan $datSan): array
    {
        if (!$this->daCauHinh()) {
            throw new DomainException('Chưa cấu hình khóa MoMo Sandbox trong tệp .env (MOMO_PARTNER_CODE, MOMO_ACCESS_KEY, MOMO_SECRET_KEY).');
        }

        if (
            !in_array($datSan->trang_thai, [DatSan::TRANG_THAI_CHO_COC, DatSan::TRANG_THAI_CHO_XAC_NHAN], true)
            || (int) $datSan->tien_coc_da_thanh_toan > 0
        ) {
            throw new DomainException('Đơn đặt sân này không ở trạng thái cần thanh toán tiền cọc.');
        }

        $partnerCode = (string) config('sportzone.momo.partner_code');
        $accessKey = (string) config('sportzone.momo.access_key');
        $secretKey = (string) config('sportzone.momo.secret_key');
        $endpoint = (string) config('sportzone.momo.endpoint');
        $redirectUrl = (string) config('sportzone.momo.redirect_url');
        $ipnUrl = (string) config('sportzone.momo.ipn_url');

        $orderId = $datSan->ma_don . '_' . now()->format('His') . strtoupper(Str::random(3));
        $requestId = 'REQ_' . Str::uuid()->toString();
        $amount = (string) (int) $datSan->tien_coc;
        $orderInfo = 'Dat coc san the thao SportZone - Don ' . $datSan->ma_don;
        $requestType = 'payWithMethod';
        $extraData = base64_encode(json_encode(['dat_san_id' => $datSan->id, 'ma_don' => $datSan->ma_don]));

        $rawHash = "accessKey={$accessKey}"
            . "&amount={$amount}"
            . "&extraData={$extraData}"
            . "&ipnUrl={$ipnUrl}"
            . "&orderId={$orderId}"
            . "&orderInfo={$orderInfo}"
            . "&partnerCode={$partnerCode}"
            . "&redirectUrl={$redirectUrl}"
            . "&requestId={$requestId}"
            . "&requestType={$requestType}";

        $signature = hash_hmac('sha256', $rawHash, $secretKey);

        $thanhToan = ThanhToan::create([
            'dat_san_id' => $datSan->id,
            'ma_giao_dich' => $orderId,
            'request_id' => $requestId,
            'cong_thanh_toan' => ThanhToan::CONG_MOMO,
            'loai_thanh_toan' => ThanhToan::LOAI_DAT_COC,
            'so_tien' => (int) $amount,
            'trang_thai' => ThanhToan::TRANG_THAI_KHOI_TAO,
        ]);

        $payload = [
            'partnerCode' => $partnerCode,
            'partnerName' => 'SportZone',
            'storeId' => 'SportZoneMain',
            'requestId' => $requestId,
            'amount' => $amount,
            'orderId' => $orderId,
            'orderInfo' => $orderInfo,
            'redirectUrl' => $redirectUrl,
            'ipnUrl' => $ipnUrl,
            'lang' => 'vi',
            'extraData' => $extraData,
            'requestType' => $requestType,
            'signature' => $signature,
        ];

        $response = Http::timeout(15)->acceptJson()->post($endpoint, $payload);
        $body = $response->json();

        if (!$response->successful() || !is_array($body) || (int) ($body['resultCode'] ?? -1) !== 0 || empty($body['payUrl'])) {
            $thanhToan->update([
                'trang_thai' => ThanhToan::TRANG_THAI_THAT_BAI,
                'du_lieu_phan_hoi' => is_array($body) ? $body : ['http_status' => $response->status()],
            ]);

            $msg = is_array($body) ? ($body['message'] ?? 'Lỗi kết nối cổng MoMo Sandbox.') : 'Không kết nối được MoMo.';
            throw new DomainException('Khởi tạo thanh toán MoMo thất bại: ' . $msg);
        }

        $thanhToan->update([
            'du_lieu_phan_hoi' => [
                'resultCode' => $body['resultCode'],
                'payUrl' => $body['payUrl'],
                'qrCodeUrl' => $body['qrCodeUrl'] ?? null,
                'deeplink' => $body['deeplink'] ?? null,
            ],
        ]);

        return [
            'thanh_toan' => $thanhToan,
            'pay_url' => (string) $body['payUrl'],
            'qr_code_url' => isset($body['qrCodeUrl']) ? (string) $body['qrCodeUrl'] : null,
        ];
    }

    public function taoQrDataUri(string $content): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(220, 2),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $svg = $writer->writeString($content);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Xác thực chữ ký HMAC-SHA256 từ MoMo Return / IPN Webhook.
     */
    public function xacThucChuKyIpn(array $data): bool
    {
        $secretKey = (string) config('sportzone.momo.secret_key');
        $accessKey = (string) config('sportzone.momo.access_key');
        $receivedSig = (string) ($data['signature'] ?? '');

        if ($secretKey === '' || $accessKey === '' || $receivedSig === '') {
            return false;
        }

        $rawHash = 'accessKey=' . $accessKey
            . '&amount=' . ($data['amount'] ?? '')
            . '&extraData=' . ($data['extraData'] ?? '')
            . '&message=' . ($data['message'] ?? '')
            . '&orderId=' . ($data['orderId'] ?? '')
            . '&orderInfo=' . ($data['orderInfo'] ?? '')
            . '&orderType=' . ($data['orderType'] ?? '')
            . '&partnerCode=' . ($data['partnerCode'] ?? '')
            . '&payType=' . ($data['payType'] ?? '')
            . '&requestId=' . ($data['requestId'] ?? '')
            . '&responseTime=' . ($data['responseTime'] ?? '')
            . '&resultCode=' . ($data['resultCode'] ?? '')
            . '&transId=' . ($data['transId'] ?? '');

        $expected = hash_hmac('sha256', $rawHash, $secretKey);

        return hash_equals($expected, $receivedSig);
    }

    /**
     * Xử lý IPN/Callback MoMo an toàn: kiểm tra chữ ký, đối chiếu số tiền, mã giao dịch và chống xử lý lặp.
     *
     * @return array{ok: bool, message: string, dat_san_id: int|null}
     */
    public function xuLyKetQuaGiaoDich(array $data): array
    {
        if (!$this->xacThucChuKyIpn($data)) {
            Log::warning('MoMo IPN invalid signature', ['orderId' => $data['orderId'] ?? null]);

            return ['ok' => false, 'message' => 'Chữ ký MoMo không hợp lệ.', 'dat_san_id' => null];
        }

        $orderId = (string) ($data['orderId'] ?? '');
        $requestId = (string) ($data['requestId'] ?? '');
        $partnerCode = (string) ($data['partnerCode'] ?? '');
        $amount = (int) ($data['amount'] ?? 0);
        $resultCode = (int) ($data['resultCode'] ?? -1);
        $transId = (string) ($data['transId'] ?? '');

        if ($partnerCode !== (string) config('sportzone.momo.partner_code')) {
            Log::warning('MoMo partnerCode mismatch', ['orderId' => $orderId, 'partnerCode' => $partnerCode]);

            return ['ok' => false, 'message' => 'PartnerCode không khớp cấu hình hệ thống.', 'dat_san_id' => null];
        }

        return DB::transaction(function () use ($orderId, $requestId, $amount, $resultCode, $transId, $data): array {
            /** @var ThanhToan|null $tt */
            $tt = ThanhToan::where('ma_giao_dich', $orderId)->lockForUpdate()->first();

            if ($tt === null) {
                return ['ok' => false, 'message' => 'Không tìm thấy mã giao dịch.', 'dat_san_id' => null];
            }

            if ($tt->request_id !== null && $tt->request_id !== '' && $requestId !== $tt->request_id) {
                Log::warning('MoMo requestId mismatch', ['orderId' => $orderId, 'expected' => $tt->request_id, 'got' => $requestId]);

                return ['ok' => false, 'message' => 'Mã requestId giao dịch không khớp.', 'dat_san_id' => $tt->dat_san_id];
            }

            if ((int) $tt->so_tien !== $amount) {
                Log::warning('MoMo amount mismatch', ['orderId' => $orderId, 'expected' => $tt->so_tien, 'got' => $amount]);

                return ['ok' => false, 'message' => 'Số tiền giao dịch không khớp.', 'dat_san_id' => $tt->dat_san_id];
            }

            // Idempotency: nếu giao dịch đã xử lý thành công thì bỏ qua không cộng tiền lặp
            if ($tt->trang_thai === ThanhToan::TRANG_THAI_THANH_CONG) {
                return ['ok' => true, 'message' => 'Giao dịch đã được ghi nhận trước đó.', 'dat_san_id' => $tt->dat_san_id];
            }

            $don = DatSan::where('id', $tt->dat_san_id)->lockForUpdate()->firstOrFail();

            if ($resultCode === 0) {
                $now = Carbon::now('Asia/Ho_Chi_Minh');
                $tt->update([
                    'trang_thai' => ThanhToan::TRANG_THAI_THANH_CONG,
                    'ma_giao_dich_cong' => $transId !== '' ? $transId : null,
                    'thoi_diem_thanh_toan' => $now,
                    'du_lieu_phan_hoi' => $data,
                ]);

                $trangThaiCu = $don->trang_thai;
                $don->update([
                    'tien_coc_da_thanh_toan' => $don->tien_coc_da_thanh_toan + $amount,
                    'trang_thai' => in_array($trangThaiCu, [DatSan::TRANG_THAI_CHO_COC, DatSan::TRANG_THAI_CHO_XAC_NHAN], true)
                        ? DatSan::TRANG_THAI_DA_XAC_NHAN
                        : $trangThaiCu,
                ]);

                LichSuTrangThaiDatSan::create([
                    'dat_san_id' => $don->id,
                    'tu_trang_thai' => $trangThaiCu,
                    'den_trang_thai' => $don->trang_thai,
                    'ghi_chu' => 'Thanh toán đặt cọc qua MoMo thành công (transId: ' . $transId . ')',
                    'created_at' => $now,
                ]);

                return ['ok' => true, 'message' => 'Thanh toán đặt cọc MoMo thành công.', 'dat_san_id' => $don->id];
            }

            $tt->update([
                'trang_thai' => ThanhToan::TRANG_THAI_THAT_BAI,
                'du_lieu_phan_hoi' => $data,
            ]);

            return ['ok' => false, 'message' => 'Thanh toán MoMo chưa thành công (mã: ' . $resultCode . ').', 'dat_san_id' => $don->id];
        });
    }

    /**
     * Gọi API hoàn tiền MoMo Sandbox (khi có mã transId hợp lệ từ cổng MoMo).
     */
    public function hoanTienQuaMoMo(HoanCoc $hoanCoc, int $nguoiXuLyId): HoanCoc
    {
        if (!$this->daCauHinh()) {
            throw new DomainException('Chưa cấu hình MoMo Sandbox trong .env.');
        }

        $thanhToan = $hoanCoc->thanhToan;
        if ($thanhToan === null || empty($thanhToan->ma_giao_dich_cong)) {
            throw new DomainException('Giao dịch gốc chưa có mã transId từ cổng MoMo để hoàn tự động.');
        }

        $partnerCode = (string) config('sportzone.momo.partner_code');
        $accessKey = (string) config('sportzone.momo.access_key');
        $secretKey = (string) config('sportzone.momo.secret_key');
        $refundEndpoint = (string) config('sportzone.momo.refund_endpoint');

        $orderId = 'REFUND_' . $hoanCoc->id . '_' . now()->format('His');
        $requestId = 'REQ_RF_' . Str::uuid()->toString();
        $amount = (int) $hoanCoc->so_tien_hoan;
        $transId = (int) $thanhToan->ma_giao_dich_cong;
        $description = 'Hoan coc don SportZone #' . $hoanCoc->dat_san_id;

        $rawHash = "accessKey={$accessKey}&amount={$amount}&description={$description}&orderId={$orderId}&partnerCode={$partnerCode}&requestId={$requestId}&transId={$transId}";
        $signature = hash_hmac('sha256', $rawHash, $secretKey);

        $response = Http::timeout(15)->acceptJson()->post($refundEndpoint, [
            'partnerCode' => $partnerCode,
            'orderId' => $orderId,
            'requestId' => $requestId,
            'amount' => $amount,
            'transId' => $transId,
            'lang' => 'vi',
            'description' => $description,
            'signature' => $signature,
        ]);

        $body = $response->json();
        if (!$response->successful() || !is_array($body) || (int) ($body['resultCode'] ?? -1) !== 0) {
            $msg = is_array($body) ? ($body['message'] ?? 'MoMo từ chối hoàn tiền.') : 'Lỗi kết nối MoMo.';
            throw new DomainException('Hoàn tiền qua cổng MoMo thất bại: ' . $msg);
        }

        DB::transaction(function () use ($hoanCoc, $orderId, $nguoiXuLyId): void {
            $hoanCoc->update([
                'trang_thai' => HoanCoc::TRANG_THAI_DA_HOAN_CONG,
                'ma_hoan_tien_cong' => $orderId,
                'nguoi_xu_ly_id' => $nguoiXuLyId,
                'thoi_diem_hoan' => Carbon::now('Asia/Ho_Chi_Minh'),
            ]);
            $hoanCoc->datSan->update([
                'trang_thai_hoan_coc' => DatSan::HOAN_COC_DA_HOAN,
            ]);
        });

        return $hoanCoc->fresh();
    }
}
