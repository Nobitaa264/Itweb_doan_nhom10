<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NhatKyHoatDong extends Model
{
    protected $table = 'nhat_ky_hoat_dong';

    public $timestamps = false;

    protected $fillable = [
        'nguoi_dung_id',
        'hanh_dong',
        'doi_tuong',
        'doi_tuong_id',
        'chi_tiet',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'chi_tiet' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_dung_id');
    }
}
