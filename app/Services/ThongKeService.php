<?php

namespace App\Services;

use App\Models\ChiTietDatSan;
use App\Models\DatSan;
use App\Models\KhoaSan;
use App\Models\KhungGio;
use App\Models\San;
use App\Models\ThanhToan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ThongKeService
{
    /**
     * Tổng hợp các chỉ số thống kê, doanh thu ngày/tuần và tỷ lệ lấp đầy theo sân/khung giờ.
     *
     * @return array<string, mixed>
     */
    public function tongHop(Carbon $tuNgay, Carbon $denNgay): array
    {
        $tuStr = $tuNgay->toDateString();
        $denStr = $denNgay->toDateString();
        $soNgay = max(1, (int) $tuNgay->diffInDays($denNgay) + 1);

        // 1. Tổng hợp lượt đặt / hủy / vắng mặt bằng GROUP BY trạng thái
        $thongKeTrangThai = DatSan::query()
            ->select('trang_thai', DB::raw('COUNT(*) as so_luong'), DB::raw('COALESCE(SUM(tong_tien), 0) as tong_gia_tri'))
            ->whereBetween('ngay_dat_san', [$tuStr, $denStr])
            ->groupBy('trang_thai')
            ->get()
            ->keyBy('trang_thai');

        $tongLuotDat = (int) $thongKeTrangThai->sum('so_luong');
        $luotHuy = (int) ($thongKeTrangThai->get(DatSan::TRANG_THAI_DA_HUY)?->so_luong ?? 0);
        $luotVang = (int) ($thongKeTrangThai->get(DatSan::TRANG_THAI_VANG_MAT)?->so_luong ?? 0);
        $luotHoanThanh = (int) ($thongKeTrangThai->get(DatSan::TRANG_THAI_HOAN_THANH)?->so_luong ?? 0);

        // 2. Doanh thu đặt sân (chỉ các đơn hiệu lực không bị hủy) vs Tiền thực nhận vs Tiền đã hoàn
        $tongDatSanHopLe = (int) DatSan::query()
            ->whereBetween('ngay_dat_san', [$tuStr, $denStr])
            ->whereNotIn('trang_thai', [DatSan::TRANG_THAI_DA_HUY, DatSan::TRANG_THAI_CHO_COC])
            ->sum('tong_tien');

        $tienCocThucNhan = (int) ThanhToan::query()
            ->join('dat_san', 'dat_san.id', '=', 'thanh_toan.dat_san_id')
            ->whereBetween('dat_san.ngay_dat_san', [$tuStr, $denStr])
            ->where('thanh_toan.loai_thanh_toan', ThanhToan::LOAI_DAT_COC)
            ->where('thanh_toan.trang_thai', ThanhToan::TRANG_THAI_THANH_CONG)
            ->sum('thanh_toan.so_tien');

        $tongThucThu = (int) ThanhToan::query()
            ->join('dat_san', 'dat_san.id', '=', 'thanh_toan.dat_san_id')
            ->whereBetween('dat_san.ngay_dat_san', [$tuStr, $denStr])
            ->where('thanh_toan.trang_thai', ThanhToan::TRANG_THAI_THANH_CONG)
            ->sum('thanh_toan.so_tien');

        $tongDaHoan = (int) DatSan::query()
            ->whereBetween('ngay_dat_san', [$tuStr, $denStr])
            ->where('trang_thai_hoan_coc', DatSan::HOAN_COC_DA_HOAN)
            ->sum('so_tien_hoan');

        $doanhThuRong = max(0, $tongThucThu - $tongDaHoan);

        // 3. Doanh thu theo ngày (GROUP BY ngay_dat_san) - chỉ tính từ giao dịch thanh toán thành công trừ hoàn
        $thuTheoNgayRaw = ThanhToan::query()
            ->join('dat_san', 'dat_san.id', '=', 'thanh_toan.dat_san_id')
            ->select(
                'dat_san.ngay_dat_san as ngay',
                DB::raw('SUM(thanh_toan.so_tien) as thuc_thu')
            )
            ->whereBetween('dat_san.ngay_dat_san', [$tuStr, $denStr])
            ->where('thanh_toan.trang_thai', ThanhToan::TRANG_THAI_THANH_CONG)
            ->groupBy('dat_san.ngay_dat_san')
            ->orderBy('dat_san.ngay_dat_san')
            ->get()
            ->keyBy(fn ($r) => Carbon::parse($r->ngay)->toDateString());

        $hoanTheoNgayRaw = DatSan::query()
            ->select('ngay_dat_san as ngay', DB::raw('SUM(so_tien_hoan) as da_hoan'))
            ->whereBetween('ngay_dat_san', [$tuStr, $denStr])
            ->where('trang_thai_hoan_coc', DatSan::HOAN_COC_DA_HOAN)
            ->groupBy('ngay_dat_san')
            ->get()
            ->keyBy(fn ($r) => Carbon::parse($r->ngay)->toDateString());

        $luotTheoNgayRaw = DatSan::query()
            ->select('ngay_dat_san as ngay', DB::raw('COUNT(*) as so_don'))
            ->whereBetween('ngay_dat_san', [$tuStr, $denStr])
            ->groupBy('ngay_dat_san')
            ->get()
            ->keyBy(fn ($r) => Carbon::parse($r->ngay)->toDateString());

        $doanhThuTheoNgay = [];
        $doanhThuTheoTuan = [];
        $cursor = $tuNgay->copy();
        while ($cursor->lessThanOrEqualTo($denNgay)) {
            $dStr = $cursor->toDateString();
            $thu = (int) ($thuTheoNgayRaw->get($dStr)?->thuc_thu ?? 0);
            $hoan = (int) ($hoanTheoNgayRaw->get($dStr)?->da_hoan ?? 0);
            $rong = max(0, $thu - $hoan);
            $soDon = (int) ($luotTheoNgayRaw->get($dStr)?->so_don ?? 0);

            $doanhThuTheoNgay[] = [
                'ngay' => $cursor->format('d/m'),
                'ngay_iso' => $dStr,
                'thuc_thu' => $thu,
                'da_hoan' => $hoan,
                'doanh_thu' => $rong,
                'so_don' => $soDon,
            ];

            $tuanKey = $cursor->format('o-\WW');
            if (!isset($doanhThuTheoTuan[$tuanKey])) {
                $doanhThuTheoTuan[$tuanKey] = [
                    'tuan' => 'Tuần ' . $cursor->format('W/o'),
                    'doanh_thu' => 0,
                    'so_don' => 0,
                ];
            }
            $doanhThuTheoTuan[$tuanKey]['doanh_thu'] += $rong;
            $doanhThuTheoTuan[$tuanKey]['so_don'] += $soDon;

            $cursor->addDay();
        }

        // 4. Tỷ lệ lấp đầy từng sân & tổng thể (dùng GROUP BY san_id)
        $soKhungGioHoatDong = max(1, KhungGio::where('trang_thai', true)->count());
        $sans = San::with('loaiSan')->orderBy('ma_san')->get();

        $slotsTheoSan = ChiTietDatSan::query()
            ->join('dat_san', 'dat_san.id', '=', 'chi_tiet_dat_san.dat_san_id')
            ->select('chi_tiet_dat_san.san_id', DB::raw('COUNT(*) as so_slot'))
            ->whereBetween('chi_tiet_dat_san.ngay', [$tuStr, $denStr])
            ->whereNotIn('dat_san.trang_thai', [DatSan::TRANG_THAI_DA_HUY])
            ->groupBy('chi_tiet_dat_san.san_id')
            ->pluck('so_slot', 'san_id');

        $khoaTheoSan = KhoaSan::query()
            ->select('san_id', DB::raw('COUNT(*) as so_khoa'))
            ->whereBetween('ngay', [$tuStr, $denStr])
            ->where('trang_thai', KhoaSan::TRANG_THAI_DANG_KHOA)
            ->whereNotNull('khung_gio_id')
            ->groupBy('san_id')
            ->pluck('so_khoa', 'san_id');

        $tongSlotKhaDungToanHeThong = 0;
        $tongSlotDaSuDung = 0;
        $suDungTheoSan = [];

        foreach ($sans as $san) {
            $khaDung = $san->trang_thai === San::TRANG_THAI_HOAT_DONG
                ? max(1, ($soKhungGioHoatDong * $soNgay) - (int) ($khoaTheoSan[$san->id] ?? 0))
                : 0;
            $daDung = (int) ($slotsTheoSan[$san->id] ?? 0);
            $tyLe = $khaDung > 0 ? round(($daDung / $khaDung) * 100, 1) : 0.0;

            $tongSlotKhaDungToanHeThong += $khaDung;
            $tongSlotDaSuDung += $daDung;

            $suDungTheoSan[] = [
                'ma_san' => $san->ma_san,
                'ten' => $san->ten,
                'loai_san' => $san->loaiSan?->ten ?? '',
                'so_slot' => $daDung,
                'kha_dung' => $khaDung,
                'ty_le' => min(100.0, $tyLe),
            ];
        }

        // 5. Tỷ lệ sử dụng theo khung giờ (GROUP BY khung_gio_id)
        $khungGios = KhungGio::where('trang_thai', true)->orderBy('thu_tu')->get();
        $soSanHoatDong = max(1, $sans->where('trang_thai', San::TRANG_THAI_HOAT_DONG)->count());
        $slotsTheoKhung = ChiTietDatSan::query()
            ->join('dat_san', 'dat_san.id', '=', 'chi_tiet_dat_san.dat_san_id')
            ->select('chi_tiet_dat_san.khung_gio_id', DB::raw('COUNT(*) as so_slot'))
            ->whereBetween('chi_tiet_dat_san.ngay', [$tuStr, $denStr])
            ->whereNotIn('dat_san.trang_thai', [DatSan::TRANG_THAI_DA_HUY])
            ->groupBy('chi_tiet_dat_san.khung_gio_id')
            ->pluck('so_slot', 'khung_gio_id');

        $suDungTheoKhungGio = [];
        $tongSlotKhungKhaDung = $soSanHoatDong * $soNgay;
        foreach ($khungGios as $kg) {
            $daDung = (int) ($slotsTheoKhung[$kg->id] ?? 0);
            $tyLe = $tongSlotKhungKhaDung > 0 ? round(($daDung / $tongSlotKhungKhaDung) * 100, 1) : 0.0;
            $suDungTheoKhungGio[] = [
                'ten' => $kg->ten,
                'la_gio_vang' => $kg->la_gio_vang,
                'so_slot' => $daDung,
                'ty_le' => min(100.0, $tyLe),
            ];
        }

        $tyLeLapDayChung = $tongSlotKhaDungToanHeThong > 0
            ? round(($tongSlotDaSuDung / $tongSlotKhaDungToanHeThong) * 100, 1)
            : 0.0;

        return [
            'tu_ngay' => $tuStr,
            'den_ngay' => $denStr,
            'tong_luot_dat' => $tongLuotDat,
            'luot_hoan_thanh' => $luotHoanThanh,
            'luot_huy' => $luotHuy,
            'luot_vang' => $luotVang,
            'tong_gia_tri_dat_san' => $tongDatSanHopLe,
            'tien_coc_thuc_nhan' => $tienCocThucNhan,
            'tong_thuc_thu' => $tongThucThu,
            'tong_da_hoan' => $tongDaHoan,
            'doanh_thu_rong' => $doanhThuRong,
            'ty_le_lap_day' => min(100.0, $tyLeLapDayChung),
            'doanh_thu_theo_ngay' => $doanhThuTheoNgay,
            'doanh_thu_theo_tuan' => array_values($doanhThuTheoTuan),
            'su_dung_theo_san' => $suDungTheoSan,
            'su_dung_theo_khung_gio' => $suDungTheoKhungGio,
        ];
    }
}
