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
use Illuminate\Http\Client\ConnectionException;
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
     * Tạo giao dịch đặt cọc MoMo.
     */
    public function taoGiaoDichCoc(DatSan $datSan): array
    {
        if (!$this->daCauHinh()) {
            throw new DomainException('Chưa cấu hình đầy đủ thông tin MoMo Sandbox.');
        }

        $endpoint = (string) config('sportzone.momo.endpoint');
        $redirectUrl = (string) config('sportzone.momo.redirect_url');
        $ipnUrl = (string) config('sportzone.momo.ipn_url');

        if ($endpoint === '' || $redirectUrl === '' || $ipnUrl === '') {
            throw new DomainException('Thiếu endpoint, redirect URL hoặc IPN URL của MoMo.');
        }

        $thanhToan = DB::transaction(function () use ($datSan) {
            $don = DatSan::whereKey($datSan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($don->trang_thai, [
                DatSan::TRANG_THAI_CHO_COC,
                DatSan::TRANG_THAI_CHO_XAC_NHAN,
            ], true)) {
                throw new DomainException('Đơn đặt sân không ở trạng thái cần thanh toán cọc.');
            }

            $daThanhToan = (int) $don->tien_coc_da_thanh_toan;
            $tienCoc = (int) $don->tien_coc;

            if ($daThanhToan >= $tienCoc || $tienCoc <= 0) {
                throw new DomainException('Đơn đặt sân đã thanh toán đủ tiền cọc hoặc số tiền cọc không hợp lệ.');
            }

            $giaoDichCho = ThanhToan::where('dat_san_id', $don->id)
                ->where('cong_thanh_toan', ThanhToan::CONG_MOMO)
                ->where('loai_thanh_toan', ThanhToan::LOAI_DAT_COC)
                ->where('trang_thai', ThanhToan::TRANG_THAI_KHOI_TAO)
                ->latest('id')
                ->first();

            if ($giaoDichCho !== null) {
                $phanHoi = $giaoDichCho->du_lieu_phan_hoi;

                if (is_array($phanHoi) && !empty($phanHoi['payUrl'])) {
                    return $giaoDichCho;
                }

                throw new DomainException(
                    'Giao dịch MoMo trước đó đang chờ kết quả. Vui lòng kiểm tra trạng thái trước khi tạo giao dịch mới.'
                );
            }

            $orderId = $don->ma_don . '_' . now()->format('YmdHis') . strtoupper(Str::random(5));
            $requestId = 'REQ_' . Str::uuid()->toString();

            return ThanhToan::create([
                'dat_san_id' => $don->id,
                'ma_giao_dich' => $orderId,
                'request_id' => $requestId,
                'cong_thanh_toan' => ThanhToan::CONG_MOMO,
                'loai_thanh_toan' => ThanhToan::LOAI_DAT_COC,
                'so_tien' => $tienCoc - $daThanhToan,
                'trang_thai' => ThanhToan::TRANG_THAI_KHOI_TAO,
            ]);
        });

        $phanHoiCu = $thanhToan->du_lieu_phan_hoi;

        if (is_array($phanHoiCu) && !empty($phanHoiCu['payUrl'])) {
            return [
                'thanh_toan' => $thanhToan,
                'pay_url' => (string) $phanHoiCu['payUrl'],
                'qr_code_url' => $phanHoiCu['qrCodeUrl'] ?? null,
            ];
        }

        $partnerCode = (string) config('sportzone.momo.partner_code');
        $accessKey = (string) config('sportzone.momo.access_key');
        $secretKey = (string) config('sportzone.momo.secret_key');

        $orderId = $thanhToan->ma_giao_dich;
        $requestId = $thanhToan->request_id;
        $amount = (string) (int) $thanhToan->so_tien;
        $orderInfo = 'Dat coc san the thao SportZone - Don ' . $thanhToan->dat_san_id;
        $requestType = 'payWithMethod';
        $extraData = base64_encode(json_encode([
            'dat_san_id' => $thanhToan->dat_san_id,
        ], JSON_UNESCAPED_UNICODE));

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

        try {
            $response = Http::connectTimeout(10)
                ->timeout(30)
                ->withHeaders(['User-Agent' => 'SportZone-Laravel/1.0'])
                ->acceptJson()
                ->asJson()
                ->post($endpoint, $payload);
        } catch (ConnectionException $e) {
            Log::error('MoMo create connection error', [
                'orderId' => $orderId,
                'error' => $e->getMessage(),
            ]);

            $thanhToan->update([
                'du_lieu_phan_hoi' => [
                    'connection_error' => true,
                    'message' => 'Chưa xác định được kết quả gửi yêu cầu tới MoMo.',
                ],
            ]);

            throw new DomainException(
                'Không nhận được phản hồi từ MoMo. Giao dịch đang được giữ để tránh tạo yêu cầu thanh toán trùng.'
            );
        }

        $body = $response->json();
        Log::warning('MoMo raw response debug', [
    'http_status' => $response->status(),
    'content_type' => $response->header('Content-Type'),
    'body' => $response->body(),
]);

        if (
            !$response->successful()
            || !is_array($body)
            || (int) ($body['resultCode'] ?? -1) !== 0
            || empty($body['payUrl'])
        ) {
            $thanhToan->update([
                'trang_thai' => ThanhToan::TRANG_THAI_THAT_BAI,
                'du_lieu_phan_hoi' => is_array($body)
                    ? $body
                    : ['http_status' => $response->status()],
            ]);

            $message = is_array($body)
                ? ($body['message'] ?? 'MoMo không chấp nhận yêu cầu.')
                : "Phản hồi MoMo không hợp lệ (HTTP {$response->status()}).";

            throw new DomainException('Khởi tạo thanh toán MoMo thất bại: ' . $message);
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
            'thanh_toan' => $thanhToan->fresh(),
            'pay_url' => (string) $body['payUrl'],
            'qr_code_url' => isset($body['qrCodeUrl'])
                ? (string) $body['qrCodeUrl']
                : null,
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
     * Xác thực chữ ký kết quả thanh toán MoMo.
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
     * Xử lý kết quả Return/IPN.
     */
    public function xuLyKetQuaGiaoDich(array $data): array
    {
        if (!$this->xacThucChuKyIpn($data)) {
            Log::warning('MoMo invalid signature', [
                'orderId' => $data['orderId'] ?? null,
            ]);

            return [
                'ok' => false,
                'message' => 'Chữ ký MoMo không hợp lệ.',
                'dat_san_id' => null,
            ];
        }

        $orderId = (string) ($data['orderId'] ?? '');
        $requestId = (string) ($data['requestId'] ?? '');
        $partnerCode = (string) ($data['partnerCode'] ?? '');
        $amount = filter_var($data['amount'] ?? null, FILTER_VALIDATE_INT);
        $resultCode = filter_var($data['resultCode'] ?? null, FILTER_VALIDATE_INT);
        $transId = (string) ($data['transId'] ?? '');

        if (
            $orderId === ''
            || $requestId === ''
            || $amount === false
            || $amount <= 0
            || $resultCode === false
        ) {
            return [
                'ok' => false,
                'message' => 'Dữ liệu kết quả thanh toán không hợp lệ.',
                'dat_san_id' => null,
            ];
        }

        if ($partnerCode !== (string) config('sportzone.momo.partner_code')) {
            Log::warning('MoMo partnerCode mismatch', [
                'orderId' => $orderId,
            ]);

            return [
                'ok' => false,
                'message' => 'PartnerCode không khớp cấu hình.',
                'dat_san_id' => null,
            ];
        }

        return DB::transaction(function () use (
            $orderId,
            $requestId,
            $amount,
            $resultCode,
            $transId,
            $data
        ): array {
            $tt = ThanhToan::where('ma_giao_dich', $orderId)
                ->lockForUpdate()
                ->first();

            if ($tt === null) {
                return [
                    'ok' => false,
                    'message' => 'Không tìm thấy giao dịch thanh toán.',
                    'dat_san_id' => null,
                ];
            }

            if (
                $tt->cong_thanh_toan !== ThanhToan::CONG_MOMO
                || $tt->loai_thanh_toan !== ThanhToan::LOAI_DAT_COC
            ) {
                return [
                    'ok' => false,
                    'message' => 'Giao dịch không thuộc thanh toán đặt cọc MoMo.',
                    'dat_san_id' => $tt->dat_san_id,
                ];
            }

            if ($requestId !== $tt->request_id) {
                Log::warning('MoMo requestId mismatch', [
                    'orderId' => $orderId,
                ]);

                return [
                    'ok' => false,
                    'message' => 'RequestId không khớp.',
                    'dat_san_id' => $tt->dat_san_id,
                ];
            }

            if ((int) $tt->so_tien !== $amount) {
                Log::warning('MoMo amount mismatch', [
                    'orderId' => $orderId,
                    'expected' => $tt->so_tien,
                    'received' => $amount,
                ]);

                return [
                    'ok' => false,
                    'message' => 'Số tiền thanh toán không khớp.',
                    'dat_san_id' => $tt->dat_san_id,
                ];
            }

            if ($tt->trang_thai === ThanhToan::TRANG_THAI_THANH_CONG) {
                return [
                    'ok' => true,
                    'message' => 'Giao dịch đã được ghi nhận trước đó.',
                    'dat_san_id' => $tt->dat_san_id,
                ];
            }

            if ($resultCode !== 0) {
                $tt->update([
                    'trang_thai' => ThanhToan::TRANG_THAI_THAT_BAI,
                    'du_lieu_phan_hoi' => $data,
                ]);

                return [
                    'ok' => false,
                    'message' => 'Thanh toán MoMo thất bại (mã: ' . $resultCode . ').',
                    'dat_san_id' => $tt->dat_san_id,
                ];
            }

            if (!ctype_digit($transId) || (int) $transId <= 0) {
                return [
                    'ok' => false,
                    'message' => 'Mã giao dịch MoMo không hợp lệ.',
                    'dat_san_id' => $tt->dat_san_id,
                ];
            }

            $transIdDaTonTai = ThanhToan::where('ma_giao_dich_cong', $transId)
                ->where('id', '!=', $tt->id)
                ->exists();

            if ($transIdDaTonTai) {
                Log::critical('MoMo duplicate transId', [
                    'orderId' => $orderId,
                    'transId' => $transId,
                ]);

                return [
                    'ok' => false,
                    'message' => 'Mã giao dịch MoMo đã được sử dụng.',
                    'dat_san_id' => $tt->dat_san_id,
                ];
            }

            $don = DatSan::whereKey($tt->dat_san_id)
                ->lockForUpdate()
                ->firstOrFail();

            $now = Carbon::now('Asia/Ho_Chi_Minh');

            // Ghi nhận giao dịch thực tế để không mất dấu tiền đã thu.
            $tt->update([
                'trang_thai' => ThanhToan::TRANG_THAI_THANH_CONG,
                'ma_giao_dich_cong' => $transId,
                'thoi_diem_thanh_toan' => $now,
                'du_lieu_phan_hoi' => $data,
            ]);

            // Chỉ cộng tiền khi đơn còn ở trạng thái có thể nhận cọc.
            if (!in_array($don->trang_thai, [
                DatSan::TRANG_THAI_CHO_COC,
                DatSan::TRANG_THAI_CHO_XAC_NHAN,
            ], true)) {
                Log::critical('MoMo payment succeeded but booking is not payable', [
                    'dat_san_id' => $don->id,
                    'orderId' => $orderId,
                    'transId' => $transId,
                    'booking_status' => $don->trang_thai,
                ]);

                return [
                    'ok' => false,
                    'message' => 'MoMo đã thu tiền nhưng đơn không còn ở trạng thái nhận cọc. Cần kiểm tra và xử lý giao dịch này.',
                    'dat_san_id' => $don->id,
                ];
            }

            $daCoc = (int) $don->tien_coc_da_thanh_toan;
            $tienCoc = (int) $don->tien_coc;

            if ($daCoc + $amount > $tienCoc) {
                Log::critical('MoMo deposit amount exceeds booking deposit', [
                    'dat_san_id' => $don->id,
                    'amount' => $amount,
                    'paid_before' => $daCoc,
                    'deposit' => $tienCoc,
                    'transId' => $transId,
                ]);

                return [
                    'ok' => false,
                    'message' => 'Giao dịch đã thu tiền nhưng vượt số tiền cọc còn phải thanh toán. Cần kiểm tra thủ công.',
                    'dat_san_id' => $don->id,
                ];
            }

            $trangThaiCu = $don->trang_thai;

            $don->update([
                'tien_coc_da_thanh_toan' => $daCoc + $amount,
                'trang_thai' => DatSan::TRANG_THAI_DA_XAC_NHAN,
            ]);

            LichSuTrangThaiDatSan::create([
                'dat_san_id' => $don->id,
                'tu_trang_thai' => $trangThaiCu,
                'den_trang_thai' => DatSan::TRANG_THAI_DA_XAC_NHAN,
                'ghi_chu' => 'Thanh toán đặt cọc MoMo thành công (transId: ' . $transId . ')',
                'created_at' => $now,
            ]);

            return [
                'ok' => true,
                'message' => 'Thanh toán đặt cọc MoMo thành công.',
                'dat_san_id' => $don->id,
            ];
        });
    }

    /**
     * Hoàn tiền MoMo.
     * orderId và requestId ổn định theo ID hoàn cọc để hỗ trợ retry idempotent.
     */
    public function hoanTienQuaMoMo(HoanCoc $hoanCoc, int $nguoiXuLyId): HoanCoc
    {
        if (!$this->daCauHinh()) {
            throw new DomainException('Chưa cấu hình MoMo Sandbox.');
        }

        $refundEndpoint = (string) config('sportzone.momo.refund_endpoint');

        if ($refundEndpoint === '') {
            throw new DomainException('Chưa cấu hình endpoint hoàn tiền MoMo.');
        }

        $duLieu = DB::transaction(function () use ($hoanCoc) {
            $hoan = HoanCoc::whereKey($hoanCoc->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($hoan->trang_thai === HoanCoc::TRANG_THAI_DA_HOAN_CONG) {
                return ['da_hoan' => true, 'hoan_coc' => $hoan];
            }

            if (
                $hoan->trang_thai !== HoanCoc::TRANG_THAI_CHO
                || $hoan->phuong_thuc !== HoanCoc::PHUONG_THUC_MOMO
            ) {
                throw new DomainException('Yêu cầu hoàn cọc không ở trạng thái chờ hoàn qua MoMo.');
            }

            if ((int) $hoan->so_tien_hoan < 1000) {
                throw new DomainException('Số tiền hoàn MoMo tối thiểu là 1.000 đồng.');
            }

            $thanhToan = ThanhToan::whereKey($hoan->thanh_toan_id)
                ->lockForUpdate()
                ->first();

            if (
                $thanhToan === null
                || $thanhToan->cong_thanh_toan !== ThanhToan::CONG_MOMO
                || $thanhToan->loai_thanh_toan !== ThanhToan::LOAI_DAT_COC
                || $thanhToan->trang_thai !== ThanhToan::TRANG_THAI_THANH_CONG
                || !ctype_digit((string) $thanhToan->ma_giao_dich_cong)
            ) {
                throw new DomainException('Giao dịch cọc gốc không hợp lệ để hoàn tiền MoMo.');
            }

            if ((int) $hoan->so_tien_hoan > (int) $thanhToan->so_tien) {
                throw new DomainException('Số tiền hoàn vượt quá số tiền của giao dịch cọc gốc.');
            }

            $hoan->update([
                'ma_hoan_tien_cong' => 'REFUND_' . $hoan->id,
            ]);

            return [
                'da_hoan' => false,
                'hoan_coc' => $hoan->fresh(),
                'thanh_toan' => $thanhToan,
            ];
        });

        if ($duLieu['da_hoan']) {
            return $duLieu['hoan_coc'];
        }

        $hoan = $duLieu['hoan_coc'];
        $thanhToan = $duLieu['thanh_toan'];

        $partnerCode = (string) config('sportzone.momo.partner_code');
        $accessKey = (string) config('sportzone.momo.access_key');
        $secretKey = (string) config('sportzone.momo.secret_key');

        $orderId = 'REFUND_' . $hoan->id;
        $requestId = 'REQ_RF_' . $hoan->id;
        $amount = (int) $hoan->so_tien_hoan;
        $transId = (int) $thanhToan->ma_giao_dich_cong;
        $description = 'Hoan coc don SportZone #' . $hoan->dat_san_id;

        $rawHash = "accessKey={$accessKey}"
            . "&amount={$amount}"
            . "&description={$description}"
            . "&orderId={$orderId}"
            . "&partnerCode={$partnerCode}"
            . "&requestId={$requestId}"
            . "&transId={$transId}";

        $signature = hash_hmac('sha256', $rawHash, $secretKey);

        try {
            $response = Http::connectTimeout(10)
                ->timeout(30)
                ->acceptJson()
                ->post($refundEndpoint, [
                    'partnerCode' => $partnerCode,
                    'orderId' => $orderId,
                    'requestId' => $requestId,
                    'amount' => $amount,
                    'transId' => $transId,
                    'lang' => 'vi',
                    'description' => $description,
                    'signature' => $signature,
                ]);
        } catch (ConnectionException $e) {
            Log::error('MoMo refund connection error', [
                'hoan_coc_id' => $hoan->id,
                'orderId' => $orderId,
                'error' => $e->getMessage(),
            ]);

            throw new DomainException(
                'Chưa nhận được kết quả hoàn tiền từ MoMo. Hãy kiểm tra trạng thái trước khi thử lại.'
            );
        }

        $body = $response->json();

        if (
            !$response->successful()
            || !is_array($body)
            || (int) ($body['resultCode'] ?? -1) !== 0
            || (string) ($body['orderId'] ?? '') !== $orderId
            || (string) ($body['requestId'] ?? '') !== $requestId
        ) {
            Log::warning('MoMo refund unsuccessful', [
                'hoan_coc_id' => $hoan->id,
                'response' => $body,
                'http_status' => $response->status(),
            ]);

            $message = is_array($body)
                ? ($body['message'] ?? 'MoMo chưa xác nhận hoàn tiền.')
                : 'Phản hồi MoMo không hợp lệ.';

            throw new DomainException(
                'Hoàn tiền MoMo chưa thành công hoặc chưa xác định được kết quả: ' . $message
            );
        }

        DB::transaction(function () use ($hoan, $nguoiXuLyId, $orderId): void {
            $banGhi = HoanCoc::whereKey($hoan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($banGhi->trang_thai === HoanCoc::TRANG_THAI_DA_HOAN_CONG) {
                return;
            }

            $banGhi->update([
                'trang_thai' => HoanCoc::TRANG_THAI_DA_HOAN_CONG,
                'ma_hoan_tien_cong' => $orderId,
                'nguoi_xu_ly_id' => $nguoiXuLyId,
                'thoi_diem_hoan' => Carbon::now('Asia/Ho_Chi_Minh'),
            ]);

            DatSan::whereKey($banGhi->dat_san_id)
                ->update([
                    'trang_thai_hoan_coc' => DatSan::HOAN_COC_DA_HOAN,
                ]);
        });

        return $hoan->fresh();
    }
}
