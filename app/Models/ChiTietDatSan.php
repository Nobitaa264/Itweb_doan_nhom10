<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChiTietDatSan extends Model
{
    protected $table = 'chi_tiet_dat_san';

    protected $fillable = [
        'dat_san_id',
        'san_id',
        'ngay',
        'khung_gio_id',
        'don_gia',
        'thanh_tien',
    ];

    protected function casts(): array
    {
        return [
            'ngay' => 'date',
            'don_gia' => 'decimal:0',
            'thanh_tien' => 'decimal:0',
        ];
    }

    public function datSan(): BelongsTo
    {
        return $this->belongsTo(DatSan::class, 'dat_san_id');
    }

    public function san(): BelongsTo
    {
        return $this->belongsTo(San::class, 'san_id');
    }

    public function khungGio(): BelongsTo
    {
        return $this->belongsTo(KhungGio::class, 'khung_gio_id');
    }
}
