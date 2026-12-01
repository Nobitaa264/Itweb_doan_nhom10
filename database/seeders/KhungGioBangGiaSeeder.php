<?php

namespace Database\Seeders;

use App\Models\BangGia;
use App\Models\KhungGio;
use App\Models\LoaiSan;
use Illuminate\Database\Seeder;

class KhungGioBangGiaSeeder extends Seeder
{
    public function run(): void
    {
        $khungGios = [];
        for ($gio = 6; $gio <= 21; $gio++) {
            $thuTu = $gio - 5;
            $batDau = sprintf('%02d:00:00', $gio);
            $ketThuc = sprintf('%02d:00:00', $gio + 1);
            $ten = sprintf('%02d:00 - %02d:00', $gio, $gio + 1);
            $ma = sprintf('KG_%02d_%02d', $gio, $gio + 1);
            $laGioVang = $gio >= 17 && $gio <= 20;

            $khungGios[] = KhungGio::updateOrCreate(
                ['ma' => $ma],
                [
                    'ten' => $ten,
                    'gio_bat_dau' => $batDau,
                    'gio_ket_thuc' => $ketThuc,
                    'thu_tu' => $thuTu,
                    'la_gio_vang' => $laGioVang,
                    'trang_thai' => true,
                ]
            );
        }

        // Giá gốc theo loại sân (VND / 1 giờ ngày thường giờ thấp điểm)
        $giaCoSo = [
            'BDM' => ['thuong' => 250000, 'gio_vang' => 420000, 'cuoi_tuan_them' => 60000],
            'CL' => ['thuong' => 90000, 'gio_vang' => 140000, 'cuoi_tuan_them' => 25000],
            'PKB' => ['thuong' => 130000, 'gio_vang' => 210000, 'cuoi_tuan_them' => 40000],
        ];

        $loaiSans = LoaiSan::all()->keyBy('ma');

        foreach ($loaiSans as $ma => $loaiSan) {
            if (!isset($giaCoSo[$ma])) {
                continue;
            }
            $cauHinh = $giaCoSo[$ma];

            foreach ($khungGios as $kg) {
                $giaNgayThuong = $kg->la_gio_vang ? $cauHinh['gio_vang'] : $cauHinh['thuong'];
                $giaCuoiTuan = $giaNgayThuong + $cauHinh['cuoi_tuan_them'];

                BangGia::updateOrCreate(
                    [
                        'loai_san_id' => $loaiSan->id,
                        'khung_gio_id' => $kg->id,
                        'nhom_ngay' => BangGia::NHOM_NGAY_THUONG,
                    ],
                    [
                        'don_gia' => $giaNgayThuong,
                        'ghi_chu' => $kg->la_gio_vang ? 'Giờ vàng ngày thường' : 'Khung giờ thường',
                        'trang_thai' => true,
                    ]
                );

                BangGia::updateOrCreate(
                    [
                        'loai_san_id' => $loaiSan->id,
                        'khung_gio_id' => $kg->id,
                        'nhom_ngay' => BangGia::NHOM_CUOI_TUAN,
                    ],
                    [
                        'don_gia' => $giaCuoiTuan,
                        'ghi_chu' => $kg->la_gio_vang ? 'Giờ vàng cuối tuần' : 'Cuối tuần',
                        'trang_thai' => true,
                    ]
                );
            }
        }
    }
}
