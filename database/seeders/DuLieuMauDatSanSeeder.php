<?php

namespace Database\Seeders;

use App\Models\BangGia;
use App\Models\ChiTietDatSan;
use App\Models\DanhGia;
use App\Models\DatSan;
use App\Models\HoanCoc;
use App\Models\KhoaSan;
use App\Models\KhungGio;
use App\Models\LichChiemCho;
use App\Models\LichSuTrangThaiDatSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\ThanhToan;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DuLieuMauDatSanSeeder extends Seeder
{
    public function run(): void
    {
        if (DatSan::count() > 0) {
            return;
        }

        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();
        $nhanVien = NguoiDung::where('ten_dang_nhap', 'nhanvien1')->firstOrFail();
        $khachs = NguoiDung::where('vai_tro', NguoiDung::VAI_TRO_KHACH_HANG)->get();

        $khungGios = KhungGio::orderBy('thu_tu')->get()->keyBy('thu_tu');
        $sans = San::where('trang_thai', San::TRANG_THAI_HOAT_DONG)->get()->keyBy('ma_san');

        // 1. Khóa bảo trì mẫu (ngày mai khung 08:00-09:00 trên sân BD02 và CL03)
        $ngayMai = $now->copy()->addDay()->toDateString();
        KhoaSan::create([
            'san_id' => $sans['BD02']->id,
            'ngay' => $ngayMai,
            'khung_gio_id' => $khungGios[3]->id,
            'ly_do' => 'Bảo dưỡng mặt cỏ và kiểm tra lưới khung thành định kỳ',
            'nguoi_tao_id' => $admin->id,
            'trang_thai' => KhoaSan::TRANG_THAI_DANG_KHOA,
        ]);

        KhoaSan::create([
            'san_id' => $sans['CL03']->id,
            'ngay' => $now->toDateString(),
            'khung_gio_id' => $khungGios[16]->id,
            'ly_do' => 'Thay bóng đèn LED khu vực sân số 3',
            'nguoi_tao_id' => $admin->id,
            'trang_thai' => KhoaSan::TRANG_THAI_DANG_KHOA,
        ]);

        // 2. Tạo 8 đơn hoàn thành trong 10 ngày qua để có doanh thu & đánh giá thật
        $mauQuaKhu = [
            ['ma_san' => 'BD01', 'ngay_tru' => 7, 'slots' => [12, 13], 'sao' => 5, 'nhan_xet' => 'Cỏ rất êm, đèn sáng rõ, nhận sân nhanh gọn.'],
            ['ma_san' => 'CL01', 'ngay_tru' => 6, 'slots' => [13, 14], 'sao' => 5, 'nhan_xet' => 'Thảm cầu lông mới, trần cao không bị chói đèn.'],
            ['ma_san' => 'PK01', 'ngay_tru' => 5, 'slots' => [12, 13], 'sao' => 4, 'nhan_xet' => 'Sân Pickleball chuẩn đẹp, bãi xe rộng rãi.'],
            ['ma_san' => 'BD03', 'ngay_tru' => 4, 'slots' => [14, 15], 'sao' => 5, 'nhan_xet' => 'Đặt khung giờ vàng rất tiện, đội ngũ nhân viên nhiệt tình.'],
            ['ma_san' => 'CL02', 'ngay_tru' => 3, 'slots' => [11, 12], 'sao' => 4, 'nhan_xet' => 'Không gian thoáng mát, sẽ quay lại đặt tuần sau.'],
            ['ma_san' => 'PK02', 'ngay_tru' => 2, 'slots' => [13, 14], 'sao' => 5, 'nhan_xet' => 'Mặt sân bám tốt, có nước uống và cho thuê vợt.'],
            ['ma_san' => 'BD04', 'ngay_tru' => 1, 'slots' => [12, 13], 'sao' => 5, 'nhan_xet' => 'Chất lượng sân ổn định, giá minh bạch rõ ràng.'],
            ['ma_san' => 'CL04', 'ngay_tru' => 1, 'slots' => [14], 'sao' => 4, 'nhan_xet' => 'Check-in nhanh, sân sạch sẽ.'],
        ];

        $stt = 1;
        foreach ($mauQuaKhu as $idx => $item) {
            $ngay = $now->copy()->subDays($item['ngay_tru']);
            $san = $sans[$item['ma_san']];
            $khach = $khachs[$idx % $khachs->count()];

            $this->taoDonMau(
                maDon: 'SZ' . $ngay->format('Ymd') . sprintf('%04d', $stt++),
                khach: $khach,
                san: $san,
                ngay: $ngay,
                thuTuSlots: $item['slots'],
                khungGios: $khungGios,
                trangThai: DatSan::TRANG_THAI_HOAN_THANH,
                nguoiXacNhan: $nhanVien,
                daThanhToanDu: true,
                danhGia: ['so_sao' => $item['sao'], 'noi_dung' => $item['nhan_xet']]
            );
        }

        // 3. Tạo 3 đơn đã xác nhận cho hôm nay / ngày mai (chiếm ô trên lưới lịch)
        $this->taoDonMau(
            maDon: 'SZ' . $now->format('Ymd') . sprintf('%04d', $stt++),
            khach: $khachs[0],
            san: $sans['BD01'],
            ngay: $now->copy()->addDay(),
            thuTuSlots: [12, 13], // 17:00 - 19:00
            khungGios: $khungGios,
            trangThai: DatSan::TRANG_THAI_DA_XAC_NHAN,
            nguoiXacNhan: $nhanVien
        );

        $this->taoDonMau(
            maDon: 'SZ' . $now->format('Ymd') . sprintf('%04d', $stt++),
            khach: $khachs[1],
            san: $sans['CL01'],
            ngay: $now->copy()->addDay(),
            thuTuSlots: [13, 14], // 18:00 - 20:00
            khungGios: $khungGios,
            trangThai: DatSan::TRANG_THAI_CHO_XAC_NHAN,
            nguoiXacNhan: null
        );

        $this->taoDonMau(
            maDon: 'SZ' . $now->format('Ymd') . sprintf('%04d', $stt++),
            khach: $khachs[2],
            san: $sans['PK01'],
            ngay: $now->copy()->addDays(2),
            thuTuSlots: [4, 5], // 09:00 - 11:00
            khungGios: $khungGios,
            trangThai: DatSan::TRANG_THAI_DA_XAC_NHAN,
            nguoiXacNhan: $nhanVien
        );

        // 4. Tạo 1 đơn đã hủy có hoàn cọc (hủy trước > 24h) để thể hiện lịch sử hủy không giữ ô lịch
        $ngayHuy = $now->copy()->addDays(4);
        $donHuy = $this->taoDonMau(
            maDon: 'SZ' . $ngayHuy->format('Ymd') . sprintf('%04d', $stt++),
            khach: $khachs[0],
            san: $sans['BD05'],
            ngay: $ngayHuy,
            thuTuSlots: [12],
            khungGios: $khungGios,
            trangThai: DatSan::TRANG_THAI_DA_HUY,
            nguoiXacNhan: $nhanVien,
            giuCho: false
        );

        $donHuy->update([
            'so_tien_hoan' => $donHuy->tien_coc_da_thanh_toan,
            'trang_thai_hoan_coc' => DatSan::HOAN_COC_DA_HOAN,
            'ly_do_huy' => 'Thay đổi lịch thi đấu nội bộ của nhóm',
            'thoi_diem_huy' => $now->copy()->subHours(2),
        ]);

        HoanCoc::create([
            'dat_san_id' => $donHuy->id,
            'thanh_toan_id' => $donHuy->thanhToans()->first()?->id,
            'so_tien_coc' => $donHuy->tien_coc_da_thanh_toan,
            'so_tien_hoan' => $donHuy->tien_coc_da_thanh_toan,
            'phuong_thuc' => HoanCoc::PHUONG_THUC_THU_CONG,
            'trang_thai' => HoanCoc::TRANG_THAI_DA_XAC_NHAN_NGOAI,
            'ly_do' => 'Hủy trước giờ chơi trên 24 giờ',
            'nguoi_xu_ly_id' => $admin->id,
            'thoi_diem_hoan' => $now->copy()->subHour(),
        ]);
    }

    private function taoDonMau(
        string $maDon,
        NguoiDung $khach,
        San $san,
        Carbon $ngay,
        array $thuTuSlots,
        $khungGios,
        string $trangThai,
        ?NguoiDung $nguoiXacNhan,
        bool $daThanhToanDu = false,
        ?array $danhGia = null,
        bool $giuCho = true
    ): DatSan {
        $laCuoiTuan = $ngay->isWeekend();
        $nhomNgay = $laCuoiTuan ? BangGia::NHOM_CUOI_TUAN : BangGia::NHOM_NGAY_THUONG;

        $tongTien = 0;
        $dongChiTiets = [];
        foreach ($thuTuSlots as $tt) {
            $kg = $khungGios[$tt];
            $gia = BangGia::where('loai_san_id', $san->loai_san_id)
                ->where('khung_gio_id', $kg->id)
                ->where('nhom_ngay', $nhomNgay)
                ->value('don_gia') ?? 150000;
            $gia = (int) $gia;
            $tongTien += $gia;
            $dongChiTiets[] = ['khung_gio' => $kg, 'don_gia' => $gia];
        }

        $tienCoc = (int) round($tongTien * 0.5);

        $datSan = DatSan::create([
            'ma_don' => $maDon,
            'nguoi_dung_id' => $khach->id,
            'san_id' => $san->id,
            'ngay_dat_san' => $ngay->toDateString(),
            'tong_tien' => $tongTien,
            'ty_le_coc' => 50.00,
            'tien_coc' => $tienCoc,
            'tien_coc_da_thanh_toan' => $tienCoc,
            'so_tien_hoan' => 0,
            'trang_thai' => $trangThai,
            'trang_thai_hoan_coc' => DatSan::HOAN_COC_KHONG_AP_DUNG,
            'thoi_diem_dat' => $ngay->copy()->subDays(2),
            'nguoi_xac_nhan_id' => $nguoiXacNhan?->id,
        ]);

        foreach ($dongChiTiets as $dong) {
            $ct = ChiTietDatSan::create([
                'dat_san_id' => $datSan->id,
                'san_id' => $san->id,
                'ngay' => $ngay->toDateString(),
                'khung_gio_id' => $dong['khung_gio']->id,
                'don_gia' => $dong['don_gia'],
                'thanh_tien' => $dong['don_gia'],
            ]);

            if ($giuCho && $trangThai !== DatSan::TRANG_THAI_DA_HUY) {
                LichChiemCho::create([
                    'san_id' => $san->id,
                    'ngay' => $ngay->toDateString(),
                    'khung_gio_id' => $dong['khung_gio']->id,
                    'dat_san_id' => $datSan->id,
                    'chi_tiet_dat_san_id' => $ct->id,
                    'created_at' => $datSan->thoi_diem_dat,
                ]);
            }
        }

        ThanhToan::create([
            'dat_san_id' => $datSan->id,
            'ma_giao_dich' => 'MOMO_' . $maDon,
            'request_id' => 'REQ_' . $maDon,
            'ma_giao_dich_cong' => 'TRANS_' . $maDon,
            'cong_thanh_toan' => ThanhToan::CONG_MOMO,
            'loai_thanh_toan' => ThanhToan::LOAI_DAT_COC,
            'so_tien' => $tienCoc,
            'trang_thai' => ThanhToan::TRANG_THAI_THANH_CONG,
            'thoi_diem_thanh_toan' => $datSan->thoi_diem_dat,
        ]);

        if ($daThanhToanDu && ($tongTien - $tienCoc) > 0) {
            ThanhToan::create([
                'dat_san_id' => $datSan->id,
                'ma_giao_dich' => 'CASH_' . $maDon,
                'cong_thanh_toan' => ThanhToan::CONG_TIEN_MAT,
                'loai_thanh_toan' => ThanhToan::LOAI_CON_LAI,
                'so_tien' => $tongTien - $tienCoc,
                'trang_thai' => ThanhToan::TRANG_THAI_THANH_CONG,
                'thoi_diem_thanh_toan' => $ngay->copy()->setTime(21, 0),
            ]);
        }

        LichSuTrangThaiDatSan::create([
            'dat_san_id' => $datSan->id,
            'tu_trang_thai' => null,
            'den_trang_thai' => $trangThai,
            'nguoi_thuc_hien_id' => $khach->id,
            'ghi_chu' => 'Khởi tạo dữ liệu mẫu',
            'created_at' => $datSan->thoi_diem_dat,
        ]);

        if ($danhGia !== null && $trangThai === DatSan::TRANG_THAI_HOAN_THANH) {
            DanhGia::create([
                'dat_san_id' => $datSan->id,
                'nguoi_dung_id' => $khach->id,
                'san_id' => $san->id,
                'so_sao' => $danhGia['so_sao'],
                'noi_dung' => $danhGia['noi_dung'],
                'hien_thi' => true,
            ]);
        }

        return $datSan;
    }
}
