<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class NguoiDung extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'nguoi_dung';

    public const VAI_TRO_KHACH_HANG = 'khach_hang';
    public const VAI_TRO_NHAN_VIEN = 'nhan_vien';
    public const VAI_TRO_QUAN_TRI = 'quan_tri';

    public const TRANG_THAI_HOAT_DONG = 'hoat_dong';
    public const TRANG_THAI_HAN_CHE = 'han_che_dat_san';
    public const TRANG_THAI_BI_KHOA = 'bi_khoa';

    protected $fillable = [
        'ho_ten',
        'ten_dang_nhap',
        'email',
        'so_dien_thoai',
        'mat_khau',
        'vai_tro',
        'trang_thai',
    ];

    protected $hidden = [
        'mat_khau',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'mat_khau' => 'hashed',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'mat_khau';
    }

    public function getAuthPassword(): string
    {
        return $this->mat_khau;
    }

    public function datSans(): HasMany
    {
        return $this->hasMany(DatSan::class, 'nguoi_dung_id');
    }

    public function lichSuVangMats(): HasMany
    {
        return $this->hasMany(LichSuVangMat::class, 'nguoi_dung_id');
    }

    public function danhGias(): HasMany
    {
        return $this->hasMany(DanhGia::class, 'nguoi_dung_id');
    }

    public function laQuanTri(): bool
    {
        return $this->vai_tro === self::VAI_TRO_QUAN_TRI;
    }

    public function laNhanVien(): bool
    {
        return $this->vai_tro === self::VAI_TRO_NHAN_VIEN;
    }

    public function laNhanVienHoacQuanTri(): bool
    {
        return in_array($this->vai_tro, [self::VAI_TRO_NHAN_VIEN, self::VAI_TRO_QUAN_TRI], true);
    }

    public function soLanVangHieuLuc(): int
    {
        return $this->lichSuVangMats()->where('duoc_mien', false)->count();
    }

    public function biHanCheDatSan(): bool
    {
        return $this->trang_thai !== self::TRANG_THAI_HOAT_DONG
            || $this->soLanVangHieuLuc() >= config('sportzone.max_no_show_before_restrict', 3);
    }
}
