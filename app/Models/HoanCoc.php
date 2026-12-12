<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HoanCoc extends Model
{
    protected $table = 'hoan_coc';

    public const PHUONG_THUC_VNPAY = 'vnpay_sandbox';
    public const PHUONG_THUC_THU_CONG = 'chuyen_khoan_thu_cong';
    public const PHUONG_THUC_KHONG_HOAN = 'khong_hoan';

    public const TRANG_THAI_CHO = 'cho_xu_ly';
    public const TRANG_THAI_DA_HOAN_CONG = 'da_hoan_qua_cong';
    public const TRANG_THAI_DA_XAC_NHAN_NGOAI = 'da_xac_nhan_ngoai_cong';
    public const TRANG_THAI_TU_CHOI = 'tu_choi_mat_coc';

    protected $fillable = [
        'dat_san_id',
        'thanh_toan_id',
        'so_tien_coc',
        'so_tien_hoan',
        'phuong_thuc',
        'trang_thai',
        'ma_hoan_tien_cong',
        'ly_do',
        'nguoi_xu_ly_id',
        'thoi_diem_hoan',
    ];

    protected function casts(): array
    {
        return [
            'so_tien_coc' => 'decimal:0',
            'so_tien_hoan' => 'decimal:0',
            'thoi_diem_hoan' => 'datetime',
        ];
    }

    public function datSan(): BelongsTo
    {
        return $this->belongsTo(DatSan::class, 'dat_san_id');
    }

    public function thanhToan(): BelongsTo
    {
        return $this->belongsTo(ThanhToan::class, 'thanh_toan_id');
    }

    public function nguoiXuLy(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_xu_ly_id');
    }
}
