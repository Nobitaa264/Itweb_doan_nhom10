<?php

namespace App\Models;

use App\Support\VietnameseText;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class San extends Model
{
    use HasFactory;

    protected $table = 'san';

    public const TRANG_THAI_HOAT_DONG = 'hoat_dong';
    public const TRANG_THAI_BAO_TRI = 'bao_tri';
    public const TRANG_THAI_NGUNG = 'ngung_hoat_dong';

    protected $fillable = [
        'ma_san',
        'loai_san_id',
        'ten',
        'ten_khong_dau',
        'khu_vuc',
        'suc_chua',
        'mo_ta',
        'hinh_anh',
        'trang_thai',
    ];

    protected static function booted(): void
    {
        static::saving(function (San $san): void {
            $san->ten_khong_dau = VietnameseText::toAsciiLower($san->ten . ' ' . $san->khu_vuc);
        });
    }

    public function loaiSan(): BelongsTo
    {
        return $this->belongsTo(LoaiSan::class, 'loai_san_id');
    }

    public function tienIchs(): BelongsToMany
    {
        return $this->belongsToMany(TienIch::class, 'san_tien_ich', 'san_id', 'tien_ich_id');
    }

    public function datSans(): HasMany
    {
        return $this->hasMany(DatSan::class, 'san_id');
    }

    public function khoaSans(): HasMany
    {
        return $this->hasMany(KhoaSan::class, 'san_id');
    }

    public function danhGias(): HasMany
    {
        return $this->hasMany(DanhGia::class, 'san_id');
    }
}
