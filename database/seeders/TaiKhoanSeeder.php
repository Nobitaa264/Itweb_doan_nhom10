<?php

namespace Database\Seeders;

use App\Models\NguoiDung;
use Illuminate\Database\Seeder;

class TaiKhoanSeeder extends Seeder
{
    public function run(): void
    {
        $taiKhoans = [
            [
                'ho_ten' => 'Quản trị viên SportZone',
                'ten_dang_nhap' => 'admin',
                'email' => 'admin@sportzone.test',
                'so_dien_thoai' => '0900000001',
                'mat_khau' => 'Admin@123',
                'vai_tro' => NguoiDung::VAI_TRO_QUAN_TRI,
                'trang_thai' => NguoiDung::TRANG_THAI_HOAT_DONG,
            ],
            [
                'ho_ten' => 'Nhân viên trực sân SportZone',
                'ten_dang_nhap' => 'nhanvien1',
                'email' => 'nhanvien1@sportzone.test',
                'so_dien_thoai' => '0900000002',
                'mat_khau' => 'NhanVien@123',
                'vai_tro' => NguoiDung::VAI_TRO_NHAN_VIEN,
                'trang_thai' => NguoiDung::TRANG_THAI_HOAT_DONG,
            ],
            [
                'ho_ten' => 'Nguyễn Minh Khách',
                'ten_dang_nhap' => 'khach1',
                'email' => 'khach1@sportzone.test',
                'so_dien_thoai' => '0900000003',
                'mat_khau' => 'Khach@123',
                'vai_tro' => NguoiDung::VAI_TRO_KHACH_HANG,
                'trang_thai' => NguoiDung::TRANG_THAI_HOAT_DONG,
            ],
            [
                'ho_ten' => 'Trần Thể Thao',
                'ten_dang_nhap' => 'khach2',
                'email' => 'khach2@sportzone.test',
                'so_dien_thoai' => '0900000004',
                'mat_khau' => 'Khach@123',
                'vai_tro' => NguoiDung::VAI_TRO_KHACH_HANG,
                'trang_thai' => NguoiDung::TRANG_THAI_HOAT_DONG,
            ],
            [
                'ho_ten' => 'Lê Hoàng Cầm',
                'ten_dang_nhap' => 'khach3',
                'email' => 'khach3@sportzone.test',
                'so_dien_thoai' => '0900000005',
                'mat_khau' => 'Khach@123',
                'vai_tro' => NguoiDung::VAI_TRO_KHACH_HANG,
                'trang_thai' => NguoiDung::TRANG_THAI_HOAT_DONG,
            ],
        ];

        foreach ($taiKhoans as $tk) {
            NguoiDung::updateOrCreate(
                ['ten_dang_nhap' => $tk['ten_dang_nhap']],
                $tk
            );
        }
    }
}
