<?php

namespace Database\Seeders;

use App\Models\LoaiSan;
use App\Models\San;
use App\Models\TienIch;
use Illuminate\Database\Seeder;

class SanTheThaoSeeder extends Seeder
{
    public function run(): void
    {
        $tienIchs = [
            ['ten' => 'Đèn LED chống chói', 'bieu_tuong' => 'light'],
            ['ten' => 'Mái che thoáng mát', 'bieu_tuong' => 'roof'],
            ['ten' => 'Bãi đỗ xe miễn phí', 'bieu_tuong' => 'parking'],
            ['ten' => 'Phòng thay đồ & Tủ khóa', 'bieu_tuong' => 'locker'],
            ['ten' => 'Nước uống & Khu nghỉ', 'bieu_tuong' => 'drink'],
            ['ten' => 'Cho thuê bóng / vợt', 'bieu_tuong' => 'gear'],
        ];

        $tienIchIds = [];
        foreach ($tienIchs as $ti) {
            $model = TienIch::updateOrCreate(['ten' => $ti['ten']], $ti);
            $tienIchIds[] = $model->id;
        }

        $loaiSans = [
            [
                'ma' => 'BDM',
                'ten' => 'Bóng đá mini',
                'mo_ta' => 'Sân cỏ nhân tạo 5 người và 7 người tiêu chuẩn, mặt cỏ êm giảm chấn thương, đèn LED thi đấu ban đêm.',
                'hinh_anh' => 'images/courts/bong-da-mini.svg',
                'trang_thai' => true,
            ],
            [
                'ma' => 'CL',
                'ten' => 'Cầu lông',
                'mo_ta' => 'Sân thảm PVC chống trượt tiêu chuẩn thi đấu trong nhà, ánh sáng không lóa mắt, khoảng cách trần cao.',
                'hinh_anh' => 'images/courts/cau-long.svg',
                'trang_thai' => true,
            ],
            [
                'ma' => 'PKB',
                'ten' => 'Pickleball',
                'mo_ta' => 'Sân sơn Acrylic đa lớp độ nảy chuẩn quốc tế, có khu vực ngoài trời có mái vòm và khu trong nhà.',
                'hinh_anh' => 'images/courts/pickleball.svg',
                'trang_thai' => true,
            ],
        ];

        $loaiMap = [];
        foreach ($loaiSans as $ls) {
            $model = LoaiSan::updateOrCreate(['ma' => $ls['ma']], $ls);
            $loaiMap[$ls['ma']] = $model;
        }

        $khuVucs = ['Khu A - Ngoài trời', 'Khu B - Mái vòm', 'Nhà thi đấu Trung tâm'];

        // 10 sân Bóng đá mini (BD01..BD10)
        for ($i = 1; $i <= 10; $i++) {
            $ma = sprintf('BD%02d', $i);
            $laSan7 = $i >= 8;
            $san = San::updateOrCreate(
                ['ma_san' => $ma],
                [
                    'loai_san_id' => $loaiMap['BDM']->id,
                    'ten' => $laSan7
                        ? "Sân Bóng Đá Mini 7 người số {$i}"
                        : "Sân Bóng Đá Mini 5 người số {$i}",
                    'khu_vuc' => $i <= 5 ? 'Khu A - Ngoài trời' : 'Khu B - Mái vòm',
                    'suc_chua' => $laSan7 ? 14 : 10,
                    'mo_ta' => ($laSan7 ? 'Sân cỏ nhân tạo 7v7 kích thước rộng rãi' : 'Sân cỏ nhân tạo 5v5 chuẩn phong trào')
                        . ', hệ thống thoát nước nhanh, lưới chắn bóng cao cấp.',
                    'hinh_anh' => 'images/courts/bong-da-mini.svg',
                    'trang_thai' => $i === 10 ? San::TRANG_THAI_BAO_TRI : San::TRANG_THAI_HOAT_DONG,
                ]
            );
            $san->tienIchs()->sync(array_slice($tienIchIds, 0, 5));
        }

        // 10 sân Cầu lông (CL01..CL10)
        for ($i = 1; $i <= 10; $i++) {
            $ma = sprintf('CL%02d', $i);
            $san = San::updateOrCreate(
                ['ma_san' => $ma],
                [
                    'loai_san_id' => $loaiMap['CL']->id,
                    'ten' => "Sân Cầu Lông Thảm PVC số {$i}",
                    'khu_vuc' => $khuVucs[2],
                    'suc_chua' => 4,
                    'mo_ta' => 'Sân cầu lông thảm Yonex/Enlio 4.5mm êm khớp gối, đèn LED không chói dọc hai biên, có quạt đối lưu.',
                    'hinh_anh' => 'images/courts/cau-long.svg',
                    'trang_thai' => San::TRANG_THAI_HOAT_DONG,
                ]
            );
            $san->tienIchs()->sync($tienIchIds);
        }

        // 10 sân Pickleball (PK01..PK10)
        for ($i = 1; $i <= 10; $i++) {
            $ma = sprintf('PK%02d', $i);
            $san = San::updateOrCreate(
                ['ma_san' => $ma],
                [
                    'loai_san_id' => $loaiMap['PKB']->id,
                    'ten' => "Sân Pickleball Tiêu Chuẩn số {$i}",
                    'khu_vuc' => $i <= 6 ? 'Khu B - Mái vòm' : 'Nhà thi đấu Trung tâm',
                    'suc_chua' => 4,
                    'mo_ta' => 'Mặt sân Acrylic 6 lớp chống trượt chuẩn USAPA, lưới thép cố định, vạch kẻ sắc nét.',
                    'hinh_anh' => 'images/courts/pickleball.svg',
                    'trang_thai' => San::TRANG_THAI_HOAT_DONG,
                ]
            );
            $san->tienIchs()->sync([$tienIchIds[0], $tienIchIds[1], $tienIchIds[2], $tienIchIds[4], $tienIchIds[5]]);
        }
    }
}
