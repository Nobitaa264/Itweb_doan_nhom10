<?php

namespace App\Services;

use App\Models\NhatKyHoatDong;
use Illuminate\Http\Request;

class NhatKyService
{
    public static function ghi(
        ?int $nguoiDungId,
        string $hanhDong,
        ?string $doiTuong = null,
        string|int|null $doiTuongId = null,
        array $chiTiet = [],
        ?Request $request = null
    ): void {
        NhatKyHoatDong::create([
            'nguoi_dung_id' => $nguoiDungId,
            'hanh_dong' => $hanhDong,
            'doi_tuong' => $doiTuong,
            'doi_tuong_id' => $doiTuongId !== null ? (string) $doiTuongId : null,
            'chi_tiet' => $chiTiet === [] ? null : $chiTiet,
            'ip_address' => $request?->ip() ?? request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
