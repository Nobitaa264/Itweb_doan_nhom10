<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DatSan extends Model
{
    use HasFactory;

    protected $table = 'dat_san';

    public const TRANG_THAI_CHO_COC = 'cho_thanh_toan_coc';
    public const TRANG_THAI_CHO_XAC_NHAN = 'cho_xac_nhan';
    public const TRANG_THAI_DA_XAC_NHAN = 'da_xac_nhan';
    public const TRANG_THAI_DA_NHAN_SAN = 'da_nhan_san';
    public const TRANG_THAI_HOAN_THANH = 'hoan_thanh';
    public const TRANG_THAI_DA_HUY = 'da_huy';
    public const TRANG_THAI_VANG_MAT = 'vang_mat';

    public const HOAN_COC_KHONG_AP_DUNG = 'khong_ap_dung';
    public const HOAN_COC_CHO_HOAN = 'cho_hoan';
    public const HOAN_COC_DA_HOAN = 'da_hoan';
    public const HOAN_COC_MAT_COC = 'mat_coc';

    protected $fillable = [
        'ma_don',
        'nguoi_dung_id',
        'san_id',
        'ngay_dat_san',
        'tong_tien',
        'ty_le_coc',
        'tien_coc',
        'tien_coc_da_thanh_toan',
        'so_tien_hoan',
        'trang_thai',
        'trang_thai_hoan_coc',
        'ghi_chu',
        'ly_do_huy',
        'thoi_diem_dat',
        'thoi_diem_huy',
        'nguoi_xac_nhan_id',
    ];

    protected function casts(): array
    {
        return [
            'ngay_dat_san' => 'date',
            'tong_tien' => 'decimal:0',
            'ty_le_coc' => 'decimal:2',
            'tien_coc' => 'decimal:0',
            'tien_coc_da_thanh_toan' => 'decimal:0',
            'so_tien_hoan' => 'decimal:0',
            'thoi_diem_dat' => 'datetime',
            'thoi_diem_huy' => 'datetime',
        ];
    }

    public static function nhanTrangThai(): array
    {
        return [
            self::TRANG_THAI_CHO_COC => 'Chờ thanh toán cọc',
            self::TRANG_THAI_CHO_XAC_NHAN => 'Chờ xác nhận',
            self::TRANG_THAI_DA_XAC_NHAN => 'Đã xác nhận',
            self::TRANG_THAI_DA_NHAN_SAN => 'Đã nhận sân',
            self::TRANG_THAI_HOAN_THANH => 'Hoàn thành',
            self::TRANG_THAI_DA_HUY => 'Đã hủy',
            self::TRANG_THAI_VANG_MAT => 'Vắng mặt',
        ];
    }

    public static function nhanHoanCoc(): array
    {
        return [
            self::HOAN_COC_KHONG_AP_DUNG => 'Không áp dụng',
            self::HOAN_COC_CHO_HOAN => 'Chờ hoàn cọc',
            self::HOAN_COC_DA_HOAN => 'Đã hoàn cọc',
            self::HOAN_COC_MAT_COC => 'Mất cọc (hủy dưới 24h)',
        ];
    }

    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_dung_id');
    }

    public function san(): BelongsTo
    {
        return $this->belongsTo(San::class, 'san_id');
    }

    public function nguoiXacNhan(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_xac_nhan_id');
    }

    public function chiTiets(): HasMany
    {
        return $this->hasMany(ChiTietDatSan::class, 'dat_san_id');
    }

    public function lichSuTrangThais(): HasMany
    {
        return $this->hasMany(LichSuTrangThaiDatSan::class, 'dat_san_id')->orderByDesc('id');
    }

    public function thanhToans(): HasMany
    {
        return $this->hasMany(ThanhToan::class, 'dat_san_id');
    }

    public function hoanCoc(): HasOne
    {
        return $this->hasOne(HoanCoc::class, 'dat_san_id');
    }

    public function lichSuVangMat(): HasOne
    {
        return $this->hasOne(LichSuVangMat::class, 'dat_san_id');
    }

    public function danhGia(): HasOne
    {
        return $this->hasOne(DanhGia::class, 'dat_san_id');
    }

    public function coTheHuy(): bool
    {
        return in_array($this->trang_thai, [
            self::TRANG_THAI_CHO_COC,
            self::TRANG_THAI_CHO_XAC_NHAN,
            self::TRANG_THAI_DA_XAC_NHAN,
        ], true);
    }
}
