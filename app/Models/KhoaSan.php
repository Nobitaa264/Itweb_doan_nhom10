<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KhoaSan extends Model
{
    protected $table = 'khoa_san';

    public const TRANG_THAI_DANG_KHOA = 'dang_khoa';
    public const TRANG_THAI_DA_MO = 'da_mo';

    protected $fillable = [
        'san_id',
        'ngay',
        'khung_gio_id',
        'ly_do',
        'nguoi_tao_id',
        'trang_thai',
    ];

    protected function casts(): array
    {
        return [
            'ngay' => 'date',
        ];
    }

    public function san(): BelongsTo
    {
        return $this->belongsTo(San::class, 'san_id');
    }

    public function khungGio(): BelongsTo
    {
        return $this->belongsTo(KhungGio::class, 'khung_gio_id');
    }

    public function nguoiTao(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_tao_id');
    }
}
