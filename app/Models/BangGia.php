<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BangGia extends Model
{
    use HasFactory;

    protected $table = 'bang_gia';

    public const NHOM_NGAY_THUONG = 'ngay_thuong';
    public const NHOM_CUOI_TUAN = 'cuoi_tuan';

    protected $fillable = [
        'loai_san_id',
        'khung_gio_id',
        'nhom_ngay',
        'don_gia',
        'ghi_chu',
        'trang_thai',
    ];

    protected function casts(): array
    {
        return [
            'don_gia' => 'decimal:0',
            'trang_thai' => 'boolean',
        ];
    }

    public function loaiSan(): BelongsTo
    {
        return $this->belongsTo(LoaiSan::class, 'loai_san_id');
    }

    public function khungGio(): BelongsTo
    {
        return $this->belongsTo(KhungGio::class, 'khung_gio_id');
    }
}
