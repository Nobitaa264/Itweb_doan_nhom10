<?php

namespace App\Services;

use App\Models\DatSan;
use App\Models\LichSuTrangThaiDatSan;
use App\Models\ThanhToan;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class VNPayService
{
    public function daCauHinh(): bool
    {
        return trim((string) config('sportzone.vnpay.tmn_code')) !== ''
            && trim((string) config('sportzone.vnpay.hash_secret')) !== ''
            && trim((string) config('sportzone.vnpay.payment_url')) !== '';
    }

    /**
     * Tạo bản ghi thanh toán và trả về URL chuyển hướng sang cổng VNPay Sandbox (ký HMAC-SHA512).
     */
    public function taoUrlThanhToanCoc(DatSan $datSan, ?string $ipAddress = null): string
    {
        if (!$this->daCauHinh()) {
            throw new DomainException('Chưa cấu hình khóa VNPay Sandbox (VNPAY_TMN_CODE, VNPAY_HASH_SECRET) trong môi trường.');
        }

        $tmnCode = (string) config('sportzone.vnpay.tmn_code');
        $hashSecret = (string) config('sportzone.vnpay.hash_secret');
        $paymentUrl = (string) config('sportzone.vnpay.payment_url');
        $returnUrl = (string) config('sportzone.vnpay.return_url');
        if ($returnUrl === '') {
            $returnUrl = route('vnpay.return');
        }

        $now = Carbon::now('Asia/Ho_Chi_Minh');

        $thanhToan = DB::transaction(function () use ($datSan, $now): ThanhToan {
            /** @var DatSan $don */
            $don = DatSan::whereKey($datSan->id)->lockForUpdate()->firstOrFail();

            if (!in_array($don->trang_thai, [
                DatSan::TRANG_THAI_CHO_COC,
                DatSan::TRANG_THAI_CHO_XAC_NHAN,
            ], true)) {
                throw new DomainException('Đơn đặt sân không ở trạng thái cần thanh toán tiền cọc.');
            }

            $soTienCanThu = (int) $don->tien_coc - (int) $don->tien_coc_da_thanh_toan;
            if ($soTienCanThu <= 0) {
                throw new DomainException('Đơn đặt sân đã thanh toán đủ tiền cọc hoặc số tiền cọc không hợp lệ.');
            }

            $txnRef = 'VNP' . $now->format('YmdHis') . strtoupper(Str::random(5));

            return ThanhToan::create([
                'dat_san_id' => $don->id,
                'ma_giao_dich' => $txnRef,
                'request_id' => $txnRef,
                'cong_thanh_toan' => ThanhToan::CONG_VNPAY,
                'loai_thanh_toan' => ThanhToan::LOAI_DAT_COC,
                'so_tien' => $soTienCanThu,
                'trang_thai' => ThanhToan::TRANG_THAI_KHOI_TAO,
            ]);
        });

        $inputData = [
            'vnp_Version' => '2.1.0',
            'vnp_TmnCode' => $tmnCode,
            'vnp_Amount' => (int) $thanhToan->so_tien * 100,
            'vnp_Command' => 'pay',
            'vnp_CreateDate' => $now->format('YmdHis'),
            'vnp_CurrCode' => 'VND',
            'vnp_IpAddr' => $ipAddress ?: '127.0.0.1',
            'vnp_Locale' => 'vn',
            'vnp_OrderInfo' => 'Dat coc san the thao SportZone ma don ' . $datSan->ma_don,
            'vnp_OrderType' => 'other',
            'vnp_ReturnUrl' => $returnUrl,
            'vnp_TxnRef' => $thanhToan->ma_giao_dich,
            'vnp_ExpireDate' => $now->copy()->addMinutes(15)->format('YmdHis'),
        ];

        ksort($inputData);

        $hashData = '';
        $query = '';
        $isFirst = true;

        foreach ($inputData as $key => $value) {
            $encodedKey = urlencode((string) $key);
            $encodedVal = urlencode((string) $value);

            if ($isFirst) {
                $hashData .= $encodedKey . '=' . $encodedVal;
                $isFirst = false;
            } else {
                $hashData .= '&' . $encodedKey . '=' . $encodedVal;
            }

            $query .= $encodedKey . '=' . $encodedVal . '&';
        }

        $vnpSecureHash = hash_hmac('sha512', $hashData, $hashSecret);

        return $paymentUrl . '?' . $query . 'vnp_SecureHash=' . $vnpSecureHash;
    }

    /**
     * Kiểm tra chữ ký HMAC-SHA512 của VNPay (Return URL & IPN URL).
     */
    public function xacThucChuKy(array $params): bool
    {
        $hashSecret = (string) config('sportzone.vnpay.hash_secret');
        $receivedHash = (string) ($params['vnp_SecureHash'] ?? '');

        if ($hashSecret === '' || $receivedHash === '') {
            return false;
        }

        $inputData = [];
        foreach ($params as $key => $value) {
            if (is_string($key) && str_starts_with($key, 'vnp_') && !in_array($key, ['vnp_SecureHash', 'vnp_SecureHashType'], true)) {
                $inputData[$key] = $value;
            }
        }

        ksort($inputData);

        $hashData = '';
        $isFirst = true;
        foreach ($inputData as $key => $value) {
            $encodedKey = urlencode((string) $key);
            $encodedVal = urlencode((string) $value);
            if ($isFirst) {
                $hashData .= $encodedKey . '=' . $encodedVal;
                $isFirst = false;
            } else {
                $hashData .= '&' . $encodedKey . '=' . $encodedVal;
            }
        }

        $expectedHash = hash_hmac('sha512', $hashData, $hashSecret);

        return hash_equals(strtolower($expectedHash), strtolower($receivedHash));
    }

    /**
     * Xử lý Return URL chỉ để xác minh chữ ký và hiển thị kết quả cho khách hàng.
     * Tuyệt đối KHÔNG cập nhật trạng thái đã thanh toán tại Return URL.
     *
     * @return array{ok: bool, message: string, dat_san_id: int|null}
     */
    public function xuLyReturnUrl(array $params): array
    {
        if (!$this->xacThucChuKy($params)) {
            Log::warning('VNPay return invalid signature', ['txnRef' => $params['vnp_TxnRef'] ?? null]);

            return ['ok' => false, 'message' => 'Chữ ký phản hồi từ VNPay không hợp lệ.', 'dat_san_id' => null];
        }

        $txnRef = (string) ($params['vnp_TxnRef'] ?? '');
        $vnpAmount = (int) ($params['vnp_Amount'] ?? 0);
        $responseCode = (string) ($params['vnp_ResponseCode'] ?? '');

        $tt = ThanhToan::where('ma_giao_dich', $txnRef)
            ->where('cong_thanh_toan', ThanhToan::CONG_VNPAY)
            ->first();

        if ($tt === null) {
            return ['ok' => false, 'message' => 'Không tìm thấy giao dịch VNPay tương ứng.', 'dat_san_id' => null];
        }

        if (((int) $tt->so_tien * 100) !== $vnpAmount) {
            return ['ok' => false, 'message' => 'Số tiền phản hồi từ VNPay không khớp với đơn đặt sân.', 'dat_san_id' => $tt->dat_san_id];
        }

        if ($responseCode === '00') {
            $daXacNhanIpn = $tt->trang_thai === ThanhToan::TRANG_THAI_THANH_CONG;

            return [
                'ok' => true,
                'message' => $daXacNhanIpn
                    ? 'Thanh toán đặt cọc qua VNPay thành công! Đơn đặt sân đã được xác nhận.'
                    : 'Giao dịch VNPay đã hoàn tất. Hệ thống đang chờ xác nhận IPN từ VNPay để cập nhật đơn.',
                'dat_san_id' => $tt->dat_san_id,
            ];
        }

        if ($responseCode === '24') {
            return [
                'ok' => false,
                'message' => 'Bạn đã hủy giao dịch thanh toán VNPay. Bạn có thể thử thanh toán lại.',
                'dat_san_id' => $tt->dat_san_id,
            ];
        }

        return [
            'ok' => false,
            'message' => 'Thanh toán VNPay không thành công (mã phản hồi: ' . $responseCode . ').',
            'dat_san_id' => $tt->dat_san_id,
        ];
    }

    /**
     * Xử lý IPN Webhook chính thức từ VNPay:
     * Kiểm tra chữ ký, kiểm tra TmnCode, mã giao dịch, số tiền, chống xử lý lặp (Idempotency) trong DB transaction.
     *
     * @return array{RspCode: string, Message: string}
     */
    public function xuLyIpn(array $params): array
    {
        if (!$this->xacThucChuKy($params)) {
            Log::warning('VNPay IPN invalid signature', ['txnRef' => $params['vnp_TxnRef'] ?? null]);

            return ['RspCode' => '97', 'Message' => 'Invalid signature'];
        }

        $tmnCode = (string) ($params['vnp_TmnCode'] ?? '');
        if ($tmnCode !== '' && $tmnCode !== (string) config('sportzone.vnpay.tmn_code')) {
            return ['RspCode' => '99', 'Message' => 'Invalid TmnCode'];
        }

        $txnRef = (string) ($params['vnp_TxnRef'] ?? '');
        $vnpAmount = (int) ($params['vnp_Amount'] ?? 0);
        $responseCode = (string) ($params['vnp_ResponseCode'] ?? '');
        $transactionStatus = (string) ($params['vnp_TransactionStatus'] ?? '00');
        $transactionNo = (string) ($params['vnp_TransactionNo'] ?? '');

        return DB::transaction(function () use ($txnRef, $vnpAmount, $responseCode, $transactionStatus, $transactionNo, $params): array {
            /** @var ThanhToan|null $tt */
            $tt = ThanhToan::where('ma_giao_dich', $txnRef)
                ->where('cong_thanh_toan', ThanhToan::CONG_VNPAY)
                ->lockForUpdate()
                ->first();

            if ($tt === null) {
                return ['RspCode' => '01', 'Message' => 'Order not found'];
            }

            if (((int) $tt->so_tien * 100) !== $vnpAmount) {
                Log::warning('VNPay IPN amount mismatch', [
                    'txnRef' => $txnRef,
                    'expected' => (int) $tt->so_tien * 100,
                    'got' => $vnpAmount,
                ]);

                return ['RspCode' => '04', 'Message' => 'Invalid amount'];
            }

            // Idempotency: nếu giao dịch đã được xử lý trước đó thì trả mã 02, tuyệt đối không cộng tiền lặp
            if ($tt->trang_thai !== ThanhToan::TRANG_THAI_KHOI_TAO) {
                return ['RspCode' => '02', 'Message' => 'Order already confirmed'];
            }

            /** @var DatSan $don */
            $don = DatSan::whereKey($tt->dat_san_id)->lockForUpdate()->firstOrFail();

            // Loại bỏ chữ ký trước khi lưu JSON log phản hồi
            $safePayload = collect($params)
                ->reject(fn ($v, $k) => in_array($k, ['vnp_SecureHash', 'vnp_SecureHashType'], true))
                ->all();

            $now = Carbon::now('Asia/Ho_Chi_Minh');

            if ($responseCode === '00' && $transactionStatus === '00') {
                $tt->update([
                    'trang_thai' => ThanhToan::TRANG_THAI_THANH_CONG,
                    'ma_giao_dich_cong' => $transactionNo !== '' ? $transactionNo : null,
                    'thoi_diem_thanh_toan' => $now,
                    'du_lieu_phan_hoi' => $safePayload,
                ]);

                $trangThaiCu = $don->trang_thai;
                $don->update([
                    'tien_coc_da_thanh_toan' => (int) $don->tien_coc_da_thanh_toan + (int) $tt->so_tien,
                    'trang_thai' => in_array($trangThaiCu, [DatSan::TRANG_THAI_CHO_COC, DatSan::TRANG_THAI_CHO_XAC_NHAN], true)
                        ? DatSan::TRANG_THAI_DA_XAC_NHAN
                        : $trangThaiCu,
                ]);

                LichSuTrangThaiDatSan::create([
                    'dat_san_id' => $don->id,
                    'tu_trang_thai' => $trangThaiCu,
                    'den_trang_thai' => $don->trang_thai,
                    'ghi_chu' => 'IPN VNPay xác nhận đặt cọc thành công (vnp_TransactionNo: ' . $transactionNo . ')',
                    'created_at' => $now,
                ]);

                NhatKyService::ghi($don->nguoi_dung_id, 'vnpay_ipn_confirmed', 'dat_san', $don->id, [
                    'txn_ref' => $txnRef,
                    'vnp_transaction_no' => $transactionNo,
                    'so_tien' => (int) $tt->so_tien,
                ]);

                return ['RspCode' => '00', 'Message' => 'Confirm Success'];
            }

            $tt->update([
                'trang_thai' => ThanhToan::TRANG_THAI_THAT_BAI,
                'ma_giao_dich_cong' => $transactionNo !== '' ? $transactionNo : null,
                'du_lieu_phan_hoi' => $safePayload,
            ]);

            return ['RspCode' => '00', 'Message' => 'Confirm Success'];
        });
    }
}
