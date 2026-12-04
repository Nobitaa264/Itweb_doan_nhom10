<?php

namespace App\Services;

use App\Models\ChiTietDatSan;
use App\Models\DatSan;
use App\Models\HoanCoc;
use App\Models\KhoaSan;
use App\Models\KhungGio;
use App\Models\LichChiemCho;
use App\Models\LichSuTrangThaiDatSan;
use App\Models\LichSuVangMat;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\ThanhToan;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatSanService
{
    public function __construct(
        private readonly BangGiaService $bangGiaService,
        private readonly LichSanService $lichSanService
    ) {
    }

    /**
     * Tạo đơn đặt sân an toàn trong transaction với khóa bi quan và ràng buộc UNIQUE(san_id, ngay, khung_gio_id).
     *
     * @param  array<int, int|string>  $khungGioIds
     */
    public function taoDonDatSan(
        NguoiDung $nguoiDung,
        int $sanId,
        string $ngayStr,
        array $khungGioIds,
        ?string $ghiChu = null,
        string $phuongThucCoc = 'momo'
    ): DatSan {
        if ($nguoiDung->biHanCheDatSan()) {
            throw new DomainException(
                'Tài khoản của bạn đang bị hạn chế đặt sân do vắng mặt quá số lần quy định hoặc bị khóa. Vui lòng liên hệ quản trị viên.'
            );
        }

        $khungGioIds = array_values(array_unique(array_map('intval', $khungGioIds)));
        $khungGioIds = array_filter($khungGioIds, fn (int $id) => $id > 0);

        if ($khungGioIds === []) {
            throw new DomainException('Vui lòng chọn ít nhất một khung giờ.');
        }

        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $ngay = Carbon::createFromFormat('Y-m-d', $ngayStr, 'Asia/Ho_Chi_Minh')->startOfDay();
        $homNay = $now->copy()->startOfDay();
        $toiDaNgay = $homNay->copy()->addDays((int) config('sportzone.max_advance_days', 30));

        if ($ngay->lessThan($homNay)) {
            throw new DomainException('Không thể đặt sân cho ngày trong quá khứ.');
        }

        if ($ngay->greaterThan($toiDaNgay)) {
            throw new DomainException('Chỉ được đặt sân trước tối đa ' . config('sportzone.max_advance_days', 30) . ' ngày.');
        }

        try {
            return DB::transaction(function () use ($nguoiDung, $sanId, $ngay, $khungGioIds, $ghiChu, $phuongThucCoc, $now): DatSan {
                // Khóa tài khoản để kiểm tra lại giới hạn vắng mặt đồng thời
                $taiKhoan = NguoiDung::where('id', $nguoiDung->id)->lockForUpdate()->firstOrFail();
                if ($taiKhoan->biHanCheDatSan()) {
                    throw new DomainException('Tài khoản đang bị hạn chế đặt sân.');
                }

                $san = San::where('id', $sanId)->lockForUpdate()->first();
                if ($san === null) {
                    throw new DomainException('Sân được chọn không tồn tại.');
                }

                if ($san->trang_thai !== San::TRANG_THAI_HOAT_DONG) {
                    throw new DomainException('Sân hiện đang bảo trì hoặc ngừng hoạt động.');
                }

                $tinhGia = $this->bangGiaService->tinhChiTietVaCoc($san->loai_san_id, $ngay, $khungGioIds);
                $chiTietGia = $tinhGia['chi_tiet'];
                $khungGios = array_column($chiTietGia, 'khung_gio');

                if (!$this->lichSanService->laDayLienTiep($khungGios)) {
                    throw new DomainException('Vui lòng chỉ chọn các khung giờ liên tiếp nhau trong cùng một đơn.');
                }

                /** @var KhungGio $khungSomNhat */
                $khungSomNhat = $khungGios[0];
                $gioBatDau = Carbon::parse($ngay->toDateString() . ' ' . $khungSomNhat->gio_bat_dau, 'Asia/Ho_Chi_Minh');
                if ($gioBatDau->lessThanOrEqualTo($now)) {
                    throw new DomainException('Khung giờ đã qua hoặc đang diễn ra, không thể đặt mới.');
                }

                // Kiểm tra khóa bảo trì theo sân + ngày + khung giờ
                $biKhoa = KhoaSan::query()
                    ->where('san_id', $san->id)
                    ->whereDate('ngay', $ngay->toDateString())
                    ->where('trang_thai', KhoaSan::TRANG_THAI_DANG_KHOA)
                    ->where(function ($q) use ($khungGioIds): void {
                        $q->whereNull('khung_gio_id')
                            ->orWhereIn('khung_gio_id', $khungGioIds);
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($biKhoa) {
                    throw new DomainException('Sân hoặc khung giờ bạn chọn đang bị khóa bảo trì.');
                }

                $trangThaiBanDau = in_array($phuongThucCoc, ['vnpay', 'momo'], true)
                    ? DatSan::TRANG_THAI_CHO_COC
                    : DatSan::TRANG_THAI_CHO_XAC_NHAN;

                $maDon = 'SZ' . $now->format('YmdHis') . strtoupper(Str::random(4));

                $datSan = DatSan::create([
                    'ma_don' => $maDon,
                    'nguoi_dung_id' => $taiKhoan->id,
                    'san_id' => $san->id,
                    'ngay_dat_san' => $ngay->toDateString(),
                    'tong_tien' => $tinhGia['tong_tien'],
                    'ty_le_coc' => $tinhGia['ty_le_coc'],
                    'tien_coc' => $tinhGia['tien_coc'],
                    'tien_coc_da_thanh_toan' => 0,
                    'so_tien_hoan' => 0,
                    'trang_thai' => $trangThaiBanDau,
                    'trang_thai_hoan_coc' => DatSan::HOAN_COC_KHONG_AP_DUNG,
                    'ghi_chu' => $ghiChu !== null && trim($ghiChu) !== '' ? trim($ghiChu) : null,
                    'thoi_diem_dat' => $now,
                ]);

                foreach ($chiTietGia as $dong) {
                    /** @var KhungGio $kg */
                    $kg = $dong['khung_gio'];
                    $donGia = (int) $dong['don_gia'];

                    $ct = ChiTietDatSan::create([
                        'dat_san_id' => $datSan->id,
                        'san_id' => $san->id,
                        'ngay' => $ngay->toDateString(),
                        'khung_gio_id' => $kg->id,
                        'don_gia' => $donGia,
                        'thanh_tien' => $donGia,
                    ]);

                    // Chèn vào bảng chiếm chỗ có UNIQUE(san_id, ngay, khung_gio_id) để chống đặt trùng ở mức CSDL
                    LichChiemCho::create([
                        'san_id' => $san->id,
                        'ngay' => $ngay->toDateString(),
                        'khung_gio_id' => $kg->id,
                        'dat_san_id' => $datSan->id,
                        'chi_tiet_dat_san_id' => $ct->id,
                        'created_at' => $now,
                    ]);
                }

                LichSuTrangThaiDatSan::create([
                    'dat_san_id' => $datSan->id,
                    'tu_trang_thai' => null,
                    'den_trang_thai' => $trangThaiBanDau,
                    'nguoi_thuc_hien_id' => $taiKhoan->id,
                    'ghi_chu' => in_array($phuongThucCoc, ['vnpay', 'momo'], true)
                        ? 'Khởi tạo đơn đặt sân, chờ thanh toán cọc trực tuyến (' . strtoupper($phuongThucCoc) . ')'
                        : 'Tạo đơn đặt sân, chờ xác nhận và thu cọc',
                    'created_at' => $now,
                ]);

                NhatKyService::ghi($taiKhoan->id, 'booking_created', 'dat_san', $datSan->id, [
                    'ma_don' => $datSan->ma_don,
                    'san_id' => $san->id,
                    'ngay' => $ngay->toDateString(),
                    'khung_gio_ids' => $khungGioIds,
                    'tong_tien' => $tinhGia['tong_tien'],
                    'tien_coc' => $tinhGia['tien_coc'],
                ]);

                return $datSan->load(['san.loaiSan', 'chiTiets.khungGio']);
            });
        } catch (QueryException $e) {
            \Illuminate\Support\Facades\Log::warning('Booking QueryException', [
                'code' => $e->getCode(),
                'errorInfo' => $e->errorInfo,
                'message' => $e->getMessage(),
            ]);

            // Bắt lỗi trùng khóa UNIQUE MySQL 1062 / SQLSTATE 23000 -> rollback toàn bộ và báo rõ
            $sqlState = $e->errorInfo[0] ?? $e->getCode();
            $driverCode = (int) ($e->errorInfo[1] ?? 0);

            if ($sqlState === '23000' || $driverCode === 1062 || str_contains($e->getMessage(), 'UNIQUE constraint failed')) {
                throw new DomainException('Khung giờ bạn chọn vừa được người khác đặt. Vui lòng kiểm tra lại lịch trống.');
            }

            throw $e;
        }
    }

    /**
     * Hủy đơn đặt sân, giải phóng ô lịch an toàn và tính hoàn cọc theo mốc 24h (múi giờ Asia/Ho_Chi_Minh).
     */
    public function huyDonDatSan(DatSan $datSan, NguoiDung $nguoiThucHien, string $lyDo): DatSan
    {
        $now = Carbon::now('Asia/Ho_Chi_Minh');

        return DB::transaction(function () use ($datSan, $nguoiThucHien, $lyDo, $now): DatSan {
            /** @var DatSan $don */
            $don = DatSan::where('id', $datSan->id)
                ->with(['chiTiets.khungGio', 'thanhToans'])
                ->lockForUpdate()
                ->firstOrFail();

            if (!$don->coTheHuy()) {
                throw new DomainException('Đơn đặt sân ở trạng thái hiện tại không thể hủy.');
            }

            $trangThaiCu = $don->trang_thai;
            $chiTietsSorted = $don->chiTiets->sortBy(fn (ChiTietDatSan $ct) => $ct->khungGio->thu_tu);
            /** @var ChiTietDatSan|null $chiTietSomNhat */
            $chiTietSomNhat = $chiTietsSorted->first();

            if ($chiTietSomNhat === null) {
                throw new DomainException('Đơn đặt sân không có chi tiết khung giờ hợp lệ.');
            }

            $thoiDiemBatDauChoi = Carbon::parse(
                $don->ngay_dat_san->toDateString() . ' ' . $chiTietSomNhat->khungGio->gio_bat_dau,
                'Asia/Ho_Chi_Minh'
            );

            $soGiayConLai = $now->diffInSeconds($thoiDiemBatDauChoi, false);
            $duDieuKienHoanCoc = $soGiayConLai >= ((int) config('sportzone.cancel_free_hours', 24) * 3600);

            $daCoc = (int) $don->tien_coc_da_thanh_toan;
            $soTienHoan = 0;
            $trangThaiHoanCoc = DatSan::HOAN_COC_KHONG_AP_DUNG;

            if ($daCoc > 0) {
                if ($duDieuKienHoanCoc) {
                    $soTienHoan = $daCoc;
                    $trangThaiHoanCoc = DatSan::HOAN_COC_CHO_HOAN;

                    $thanhToanCoc = $don->thanhToans
                        ->where('loai_thanh_toan', ThanhToan::LOAI_DAT_COC)
                        ->where('trang_thai', ThanhToan::TRANG_THAI_THANH_CONG)
                        ->first();

                    HoanCoc::create([
                        'dat_san_id' => $don->id,
                        'thanh_toan_id' => $thanhToanCoc?->id,
                        'so_tien_coc' => $daCoc,
                        'so_tien_hoan' => $soTienHoan,
                        'phuong_thuc' => $thanhToanCoc?->cong_thanh_toan === ThanhToan::CONG_MOMO
                            ? HoanCoc::PHUONG_THUC_MOMO
                            : HoanCoc::PHUONG_THUC_THU_CONG,
                        'trang_thai' => HoanCoc::TRANG_THAI_CHO,
                        'ly_do' => 'Hủy trước giờ chơi >= 24h: ' . $lyDo,
                    ]);
                } else {
                    $trangThaiHoanCoc = DatSan::HOAN_COC_MAT_COC;
                    HoanCoc::create([
                        'dat_san_id' => $don->id,
                        'thanh_toan_id' => null,
                        'so_tien_coc' => $daCoc,
                        'so_tien_hoan' => 0,
                        'phuong_thuc' => HoanCoc::PHUONG_THUC_KHONG_HOAN,
                        'trang_thai' => HoanCoc::TRANG_THAI_TU_CHOI,
                        'ly_do' => 'Hủy dưới 24h trước giờ chơi: mất cọc theo quy định',
                    ]);
                }
            }

            // Giải phóng ô lịch để người khác có thể đặt lại mà vẫn giữ lịch sử đơn hủy
            LichChiemCho::where('dat_san_id', $don->id)->delete();

            $don->update([
                'trang_thai' => DatSan::TRANG_THAI_DA_HUY,
                'trang_thai_hoan_coc' => $trangThaiHoanCoc,
                'so_tien_hoan' => $soTienHoan,
                'ly_do_huy' => trim($lyDo),
                'thoi_diem_huy' => $now,
            ]);

            LichSuTrangThaiDatSan::create([
                'dat_san_id' => $don->id,
                'tu_trang_thai' => $trangThaiCu,
                'den_trang_thai' => DatSan::TRANG_THAI_DA_HUY,
                'nguoi_thuc_hien_id' => $nguoiThucHien->id,
                'ghi_chu' => 'Hủy đơn (' . DatSan::nhanHoanCoc()[$trangThaiHoanCoc] . '): ' . trim($lyDo),
                'created_at' => $now,
            ]);

            NhatKyService::ghi($nguoiThucHien->id, 'booking_cancelled', 'dat_san', $don->id, [
                'ma_don' => $don->ma_don,
                'trang_thai_hoan_coc' => $trangThaiHoanCoc,
                'so_tien_hoan' => $soTienHoan,
            ]);

            return $don->fresh(['san', 'chiTiets.khungGio', 'hoanCoc']);
        });
    }

    /**
     * Chuyển trạng thái đơn theo quy trình hợp lệ dành cho Nhân viên / Quản trị viên.
     */
    public function chuyenTrangThaiNhanVien(
        DatSan $datSan,
        NguoiDung $nhanVien,
        string $trangThaiMoi,
        ?string $ghiChu = null
    ): DatSan {
        $now = Carbon::now('Asia/Ho_Chi_Minh');

        $quyTrinh = [
            DatSan::TRANG_THAI_CHO_XAC_NHAN => [DatSan::TRANG_THAI_DA_XAC_NHAN, DatSan::TRANG_THAI_DA_HUY],
            DatSan::TRANG_THAI_DA_XAC_NHAN => [DatSan::TRANG_THAI_DA_NHAN_SAN, DatSan::TRANG_THAI_VANG_MAT],
            DatSan::TRANG_THAI_DA_NHAN_SAN => [DatSan::TRANG_THAI_HOAN_THANH],
        ];

        return DB::transaction(function () use ($datSan, $nhanVien, $trangThaiMoi, $ghiChu, $quyTrinh, $now): DatSan {
            /** @var DatSan $don */
            $don = DatSan::where('id', $datSan->id)
                ->with(['chiTiets.khungGio', 'nguoiDung'])
                ->lockForUpdate()
                ->firstOrFail();

            $trangThaiCu = $don->trang_thai;
            $choPhep = $quyTrinh[$trangThaiCu] ?? [];

            if (!in_array($trangThaiMoi, $choPhep, true)) {
                throw new DomainException('Không thể chuyển trạng thái từ "' . $trangThaiCu . '" sang "' . $trangThaiMoi . '".');
            }

            if ($trangThaiMoi === DatSan::TRANG_THAI_DA_HUY) {
                return $this->huyDonDatSan($don, $nhanVien, $ghiChu ?: 'Nhân viên hủy đơn chưa thanh toán cọc');
            }

            if ($trangThaiMoi === DatSan::TRANG_THAI_VANG_MAT) {
                $chiTietSomNhat = $don->chiTiets->sortBy(fn (ChiTietDatSan $ct) => $ct->khungGio->thu_tu)->first();
                if ($chiTietSomNhat === null) {
                    throw new DomainException('Đơn đặt không có chi tiết khung giờ.');
                }

                $grace = (int) config('sportzone.no_show_grace_minutes', 15);
                $hanCheckIn = Carbon::parse(
                    $don->ngay_dat_san->toDateString() . ' ' . $chiTietSomNhat->khungGio->gio_bat_dau,
                    'Asia/Ho_Chi_Minh'
                )->addMinutes($grace);

                if ($now->lessThan($hanCheckIn)) {
                    throw new DomainException("Chỉ được đánh dấu vắng mặt sau giờ bắt đầu {$grace} phút ({$hanCheckIn->format('H:i d/m/Y')}).");
                }

                LichSuVangMat::create([
                    'nguoi_dung_id' => $don->nguoi_dung_id,
                    'dat_san_id' => $don->id,
                    'nhan_vien_ghi_nhan_id' => $nhanVien->id,
                    'ghi_chu' => $ghiChu,
                ]);

                // Kiểm tra số lần vắng mặt hiệu lực -> hạn chế đặt sân khi >= 3
                $khach = NguoiDung::where('id', $don->nguoi_dung_id)->lockForUpdate()->firstOrFail();
                $soLanVang = $khach->lichSuVangMats()->where('duoc_mien', false)->count();
                if ($soLanVang >= (int) config('sportzone.max_no_show_before_restrict', 3)
                    && $khach->trang_thai === NguoiDung::TRANG_THAI_HOAT_DONG) {
                    $khach->update(['trang_thai' => NguoiDung::TRANG_THAI_HAN_CHE]);
                }

                // Giải phóng ô lịch các khung giờ chưa diễn ra (xóa khỏi lich_chiem_cho)
                LichChiemCho::where('dat_san_id', $don->id)->delete();
            }

            if ($trangThaiMoi === DatSan::TRANG_THAI_HOAN_THANH) {
                $conLai = (int) $don->tong_tien - (int) $don->tien_coc_da_thanh_toan;
                if ($conLai > 0) {
                    ThanhToan::create([
                        'dat_san_id' => $don->id,
                        'ma_giao_dich' => 'CASH_' . $don->ma_don . '_' . $now->format('His'),
                        'cong_thanh_toan' => ThanhToan::CONG_TIEN_MAT,
                        'loai_thanh_toan' => ThanhToan::LOAI_CON_LAI,
                        'so_tien' => $conLai,
                        'trang_thai' => ThanhToan::TRANG_THAI_THANH_CONG,
                        'thoi_diem_thanh_toan' => $now,
                    ]);
                }
            }

            $don->update([
                'trang_thai' => $trangThaiMoi,
                'nguoi_xac_nhan_id' => $nhanVien->id,
            ]);

            LichSuTrangThaiDatSan::create([
                'dat_san_id' => $don->id,
                'tu_trang_thai' => $trangThaiCu,
                'den_trang_thai' => $trangThaiMoi,
                'nguoi_thuc_hien_id' => $nhanVien->id,
                'ghi_chu' => $ghiChu,
                'created_at' => $now,
            ]);

            NhatKyService::ghi($nhanVien->id, 'booking_status_changed', 'dat_san', $don->id, [
                'tu' => $trangThaiCu,
                'den' => $trangThaiMoi,
                'ghi_chu' => $ghiChu,
            ]);

            return $don->fresh(['san', 'chiTiets.khungGio', 'nguoiDung']);
        });
    }
}
