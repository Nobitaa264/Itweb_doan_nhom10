<?php

namespace App\Http\Controllers;

use App\Models\BangGia;
use App\Models\DanhGia;
use App\Models\KhungGio;
use App\Models\LoaiSan;
use App\Models\San;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $loaiSans = LoaiSan::query()
            ->where('trang_thai', true)
            ->withCount(['sans' => fn ($q) => $q->where('trang_thai', San::TRANG_THAI_HOAT_DONG)])
            ->orderBy('id')
            ->get();

        $sanNoiBat = San::query()
            ->with(['loaiSan', 'tienIchs'])
            ->withAvg(['danhGias' => fn ($q) => $q->where('hien_thi', true)], 'so_sao')
            ->where('trang_thai', San::TRANG_THAI_HOAT_DONG)
            ->orderBy('ma_san')
            ->take(6)
            ->get();

        $giaThapNhatTheoLoai = BangGia::query()
            ->selectRaw('loai_san_id, MIN(don_gia) as gia_tu')
            ->where('trang_thai', true)
            ->groupBy('loai_san_id')
            ->pluck('gia_tu', 'loai_san_id');

        $danhGiaMoi = DanhGia::query()
            ->with(['nguoiDung', 'san.loaiSan'])
            ->where('hien_thi', true)
            ->latest()
            ->take(3)
            ->get();

        $tongSan = San::where('trang_thai', San::TRANG_THAI_HOAT_DONG)->count();
        $tongKhungGio = KhungGio::where('trang_thai', true)->count();

        return view('home', [
            'loaiSans' => $loaiSans,
            'sanNoiBat' => $sanNoiBat,
            'giaThapNhatTheoLoai' => $giaThapNhatTheoLoai,
            'danhGiaMoi' => $danhGiaMoi,
            'tongSan' => $tongSan,
            'tongKhungGio' => $tongKhungGio,
        ]);
    }
}
