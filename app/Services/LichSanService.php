<?php

namespace App\Services;

use App\Models\KhoaSan;
use App\Models\KhungGio;
use App\Models\LichChiemCho;
use App\Models\San;
use Carbon\Carbon;

class LichSanService
{
    public function __construct(private readonly BangGiaService $bangGiaService)
    {
    }

    /**
     * Trả về lưới lịch các khung giờ trong ngày cho một sân cụ thể.
     *
     * @return array<int, array<string, mixed>>
     */
    public function layLichNgay(San $san, Carbon $ngay): array
    {
        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $ngayStr = $ngay->toDateString();

        $khungGios = KhungGio::query()
            ->where('trang_thai', true)
            ->orderBy('thu_tu')
            ->get();

        $giaMap = $this->bangGiaService->giaTheoLoaiSanVaNgay($san->loai_san_id, $ngay);

        $daDatIds = LichChiemCho::query()
            ->where('san_id', $san->id)
            ->whereDate('ngay', $ngayStr)
            ->pluck('khung_gio_id')
            ->all();

        $khoaSans = KhoaSan::query()
            ->where('san_id', $san->id)
            ->whereDate('ngay', $ngayStr)
            ->where('trang_thai', KhoaSan::TRANG_THAI_DANG_KHOA)
            ->get();

        $khoaCaNgay = $khoaSans->first(fn (KhoaSan $k) => $k->khung_gio_id === null);
        $khoaTheoKhung = $khoaSans->filter(fn (KhoaSan $k) => $k->khung_gio_id !== null)
            ->keyBy('khung_gio_id');

        $sanBaoTriChung = $san->trang_thai !== San::TRANG_THAI_HOAT_DONG;
        $ketQua = [];

        foreach ($khungGios as $kg) {
            $thoiDiemBatDau = Carbon::parse($ngayStr . ' ' . $kg->gio_bat_dau, 'Asia/Ho_Chi_Minh');
            $daQuaGio = $thoiDiemBatDau->lessThanOrEqualTo($now);

            $lyDoKhoa = null;
            if ($sanBaoTriChung) {
                $trangThai = 'bao_tri';
                $lyDoKhoa = 'Sân đang tạm khóa/bảo trì';
            } elseif ($khoaCaNgay !== null) {
                $trangThai = 'bao_tri';
                $lyDoKhoa = $khoaCaNgay->ly_do;
            } elseif ($khoaTheoKhung->has($kg->id)) {
                $trangThai = 'bao_tri';
                $lyDoKhoa = $khoaTheoKhung->get($kg->id)->ly_do;
            } elseif (in_array($kg->id, $daDatIds, true)) {
                $trangThai = 'da_dat';
            } elseif ($daQuaGio) {
                $trangThai = 'qua_gio';
            } else {
                $trangThai = 'trong';
            }

            $ketQua[] = [
                'khung_gio_id' => $kg->id,
                'ma' => $kg->ma,
                'ten' => $kg->ten,
                'gio_bat_dau' => substr((string) $kg->gio_bat_dau, 0, 5),
                'gio_ket_thuc' => substr((string) $kg->gio_ket_thuc, 0, 5),
                'thu_tu' => $kg->thu_tu,
                'la_gio_vang' => $kg->la_gio_vang,
                'don_gia' => (int) ($giaMap->get($kg->id) ?? 0),
                'trang_thai' => $trangThai,
                'ly_do_khoa' => $lyDoKhoa,
                'co_the_dat' => $trangThai === 'trong' && ($giaMap->get($kg->id) ?? 0) > 0,
            ];
        }

        return $ketQua;
    }

    /**
     * Kiểm tra danh sách khung giờ được chọn có tạo thành dãy liên tiếp hay không.
     *
     * @param  array<int, KhungGio>  $khungGios
     */
    public function laDayLienTiep(iterable $khungGios): bool
    {
        $thuTus = [];
        foreach ($khungGios as $kg) {
            $thuTus[] = (int) $kg->thu_tu;
        }

        if ($thuTus === []) {
            return false;
        }

        sort($thuTus);
        $count = count($thuTus);
        for ($i = 1; $i < $count; $i++) {
            if ($thuTus[$i] !== $thuTus[$i - 1] + 1) {
                return false;
            }
        }

        return true;
    }
}
