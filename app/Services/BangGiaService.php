<?php

namespace App\Services;

use App\Models\BangGia;
use App\Models\KhungGio;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;

class BangGiaService
{
    public function nhomNgayTuNgay(Carbon $ngay): string
    {
        return $ngay->isWeekend()
            ? BangGia::NHOM_CUOI_TUAN
            : BangGia::NHOM_NGAY_THUONG;
    }

    /**
     * Lấy map [khung_gio_id => don_gia] theo loại sân và ngày chơi.
     *
     * @return Collection<int, int>
     */
    public function giaTheoLoaiSanVaNgay(int $loaiSanId, Carbon $ngay): Collection
    {
        $nhomNgay = $this->nhomNgayTuNgay($ngay);

        return BangGia::query()
            ->where('loai_san_id', $loaiSanId)
            ->where('nhom_ngay', $nhomNgay)
            ->where('trang_thai', true)
            ->pluck('don_gia', 'khung_gio_id')
            ->map(fn ($v) => (int) $v);
    }

    /**
     * Tính chi tiết từng khung giờ, tổng tiền và tiền đặt cọc trên máy chủ.
     *
     * @param  array<int, int>  $khungGioIds
     * @return array{
     *     nhom_ngay: string,
     *     chi_tiet: array<int, array{khung_gio: KhungGio, don_gia: int}>,
     *     tong_tien: int,
     *     ty_le_coc: float,
     *     tien_coc: int
     * }
     */
    public function tinhChiTietVaCoc(int $loaiSanId, Carbon $ngay, array $khungGioIds): array
    {
        $nhomNgay = $this->nhomNgayTuNgay($ngay);

        $khungGios = KhungGio::query()
            ->whereIn('id', $khungGioIds)
            ->where('trang_thai', true)
            ->orderBy('thu_tu')
            ->get();

        if ($khungGios->count() !== count($khungGioIds)) {
            throw new DomainException('Một hoặc nhiều khung giờ được chọn không tồn tại hoặc đang ngừng phục vụ.');
        }

        $bangGiaMap = $this->giaTheoLoaiSanVaNgay($loaiSanId, $ngay);
        $chiTiet = [];
        $tongTien = 0;

        foreach ($khungGios as $kg) {
            $donGia = $bangGiaMap->get($kg->id);
            if ($donGia === null || $donGia <= 0) {
                throw new DomainException("Chưa có bảng giá hợp lệ cho khung giờ {$kg->ten}.");
            }
            $tongTien += $donGia;
            $chiTiet[] = [
                'khung_gio' => $kg,
                'don_gia' => $donGia,
            ];
        }

        $tyLeCoc = (float) config('sportzone.deposit_rate', 0.50);
        $tienCoc = (int) round($tongTien * $tyLeCoc);

        return [
            'nhom_ngay' => $nhomNgay,
            'chi_tiet' => $chiTiet,
            'tong_tien' => $tongTien,
            'ty_le_coc' => round($tyLeCoc * 100, 2),
            'tien_coc' => $tienCoc,
        ];
    }
}
