<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DanhGia extends Model
{
    protected $table = 'danh_gia';

    protected $fillable = [
        'dat_san_id',
        'nguoi_dung_id',
        'san_id',
        'so_sao',
        'noi_dung',
        'hien_thi',
        'phan_hoi_quan_tri',
    ];

    protected function casts(): array
    {
        return [
            'so_sao' => 'integer',
            'hien_thi' => 'boolean',
        ];
    }

    public function datSan(): BelongsTo
    {
        return $this->belongsTo(DatSan::class, 'dat_san_id');
    }

    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_dung_id');
    }

    public function san(): BelongsTo
    {
        return $this->belongsTo(San::class, 'san_id');
    }
}
