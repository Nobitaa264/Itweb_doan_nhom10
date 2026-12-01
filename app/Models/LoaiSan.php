<?php

namespace App\Models;

use App\Support\VietnameseText;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoaiSan extends Model
{
    use HasFactory;

    protected $table = 'loai_san';

    protected $fillable = [
        'ma',
        'ten',
        'ten_khong_dau',
        'mo_ta',
        'hinh_anh',
        'trang_thai',
    ];

    protected function casts(): array
    {
        return [
            'trang_thai' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (LoaiSan $loaiSan): void {
            $loaiSan->ten_khong_dau = VietnameseText::toAsciiLower($loaiSan->ten);
        });
    }

    public function sans(): HasMany
    {
        return $this->hasMany(San::class, 'loai_san_id');
    }

    public function bangGias(): HasMany
    {
        return $this->hasMany(BangGia::class, 'loai_san_id');
    }
}
