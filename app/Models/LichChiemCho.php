<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LichChiemCho extends Model
{
    protected $table = 'lich_chiem_cho';

    public $timestamps = false;

    protected $fillable = [
        'san_id',
        'ngay',
        'khung_gio_id',
        'dat_san_id',
        'chi_tiet_dat_san_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'ngay' => 'date',
            'created_at' => 'datetime',
        ];
    }

    public function datSan(): BelongsTo
    {
        return $this->belongsTo(DatSan::class, 'dat_san_id');
    }
}
