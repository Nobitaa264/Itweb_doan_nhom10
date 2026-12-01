<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LichSuTrangThaiDatSan extends Model
{
    protected $table = 'lich_su_trang_thai_dat_san';

    public $timestamps = false;

    protected $fillable = [
        'dat_san_id',
        'tu_trang_thai',
        'den_trang_thai',
        'nguoi_thuc_hien_id',
        'ghi_chu',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function nguoiThucHien(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_thuc_hien_id');
    }
}
