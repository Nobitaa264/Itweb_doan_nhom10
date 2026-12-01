<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LichSuVangMat extends Model
{
    protected $table = 'lich_su_vang_mat';

    protected $fillable = [
        'nguoi_dung_id',
        'dat_san_id',
        'nhan_vien_ghi_nhan_id',
        'ghi_chu',
        'duoc_mien',
        'nguoi_mien_id',
        'ly_do_mien',
        'thoi_diem_mien',
    ];

    protected function casts(): array
    {
        return [
            'duoc_mien' => 'boolean',
            'thoi_diem_mien' => 'datetime',
        ];
    }

    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_dung_id');
    }

    public function datSan(): BelongsTo
    {
        return $this->belongsTo(DatSan::class, 'dat_san_id');
    }

    public function nhanVienGhiNhan(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nhan_vien_ghi_nhan_id');
    }

    public function nguoiMien(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_mien_id');
    }
}
