<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThanhToan extends Model
{
    protected $table = 'thanh_toan';

    public const CONG_MOMO = 'momo';
    public const CONG_VNPAY = 'vnpay';
    public const CONG_TIEN_MAT = 'tien_mat_tai_san';

    public const LOAI_DAT_COC = 'dat_coc';
    public const LOAI_CON_LAI = 'thanh_toan_con_lai';

    public const TRANG_THAI_KHOI_TAO = 'khoi_tao';
    public const TRANG_THAI_THANH_CONG = 'thanh_cong';
    public const TRANG_THAI_THAT_BAI = 'that_bai';
    public const TRANG_THAI_HET_HAN = 'het_han';

    protected $fillable = [
        'dat_san_id',
        'ma_giao_dich',
        'request_id',
        'ma_giao_dich_cong',
        'cong_thanh_toan',
        'loai_thanh_toan',
        'so_tien',
        'trang_thai',
        'du_lieu_phan_hoi',
        'thoi_diem_thanh_toan',
    ];

    protected function casts(): array
    {
        return [
            'so_tien' => 'decimal:0',
            'du_lieu_phan_hoi' => 'array',
            'thoi_diem_thanh_toan' => 'datetime',
        ];
    }

    public function datSan(): BelongsTo
    {
        return $this->belongsTo(DatSan::class, 'dat_san_id');
    }
}
