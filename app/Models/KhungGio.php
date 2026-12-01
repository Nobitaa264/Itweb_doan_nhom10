<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KhungGio extends Model
{
    use HasFactory;

    protected $table = 'khung_gio';

    protected $fillable = [
        'ma',
        'ten',
        'gio_bat_dau',
        'gio_ket_thuc',
        'thu_tu',
        'la_gio_vang',
        'trang_thai',
    ];

    protected function casts(): array
    {
        return [
            'thu_tu' => 'integer',
            'la_gio_vang' => 'boolean',
            'trang_thai' => 'boolean',
        ];
    }

    public function bangGias(): HasMany
    {
        return $this->hasMany(BangGia::class, 'khung_gio_id');
    }
}
