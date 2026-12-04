<?php

namespace App\Http\Controllers;

use App\Models\BangGia;
use App\Models\KhungGio;
use App\Models\LoaiSan;
use App\Models\San;
use App\Models\TienIch;
use App\Services\LichSanService;
use App\Services\VNPayService;
use App\Support\VietnameseText;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SanController extends Controller
{
    public function index(Request $request): View
    {
        $tuKhoa = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $loaiSanId = is_string($request->query('loai_san')) ? $request->query('loai_san') : '';
        $khuVuc = is_string($request->query('khu_vuc')) ? trim($request->query('khu_vuc')) : '';
        $trangThai = is_string($request->query('trang_thai')) ? trim($request->query('trang_thai')) : '';
        $sapXep = is_string($request->query('sap_xep')) ? $request->query('sap_xep') : 'mac-dinh';

        $query = San::query()
            ->with(['loaiSan', 'tienIchs'])
            ->withAvg(['danhGias' => fn ($q) => $q->where('hien_thi', true)], 'so_sao')
            ->withCount(['danhGias' => fn ($q) => $q->where('hien_thi', true)]);

        if ($tuKhoa !== '') {
            $tuKhoaAscii = VietnameseText::escapeLike(VietnameseText::toAsciiLower($tuKhoa));
            $tuKhoaGoc = VietnameseText::escapeLike($tuKhoa);
            $query->where(function ($q) use ($tuKhoaAscii, $tuKhoaGoc): void {
                $q->where('ten_khong_dau', 'like', "%{$tuKhoaAscii}%")
                    ->orWhere('ten', 'like', "%{$tuKhoaGoc}%")
                    ->orWhere('ma_san', 'like', "%{$tuKhoaGoc}%")
                    ->orWhereHas('loaiSan', fn ($ql) => $ql->where('ten_khong_dau', 'like', "%{$tuKhoaAscii}%"));
            });
        }

        if ($loaiSanId !== '' && ctype_digit($loaiSanId)) {
            $query->where('loai_san_id', (int) $loaiSanId);
        }

        if ($khuVuc !== '') {
            $query->where('khu_vuc', $khuVuc);
        }

        if (in_array($trangThai, [San::TRANG_THAI_HOAT_DONG, San::TRANG_THAI_BAO_TRI], true)) {
            $query->where('trang_thai', $trangThai);
        }

        match ($sapXep) {
            'ten-a-z' => $query->orderBy('ten', 'asc'),
            'ten-z-a' => $query->orderBy('ten', 'desc'),
            'suc-chua-giam' => $query->orderBy('suc_chua', 'desc')->orderBy('ma_san', 'asc'),
            'danh-gia-cao' => $query->orderByDesc('danh_gias_avg_so_sao')->orderBy('ma_san', 'asc'),
            default => $query->orderBy('ma_san', 'asc'),
        };

        $sans = $query->paginate(9)->withQueryString();
        $loaiSans = LoaiSan::where('trang_thai', true)->orderBy('ten')->get();
        $khuVucs = San::query()->select('khu_vuc')->distinct()->orderBy('khu_vuc')->pluck('khu_vuc');

        $giaThapNhatTheoLoai = BangGia::query()
            ->selectRaw('loai_san_id, MIN(don_gia) as gia_tu')
            ->where('trang_thai', true)
            ->groupBy('loai_san_id')
            ->pluck('gia_tu', 'loai_san_id');

        return view('san.index', [
            'sans' => $sans,
            'loaiSans' => $loaiSans,
            'khuVucs' => $khuVucs,
            'giaThapNhatTheoLoai' => $giaThapNhatTheoLoai,
            'tuKhoa' => $tuKhoa,
            'loaiSanId' => $loaiSanId,
            'khuVuc' => $khuVuc,
            'trangThai' => $trangThai,
            'sapXep' => $sapXep,
        ]);
    }

    public function show(Request $request, San $san, LichSanService $lichSanService, VNPayService $vnPayService): View
    {
        $san->load(['loaiSan', 'tienIchs']);

        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $ngayNhap = is_string($request->query('ngay')) ? $request->query('ngay') : $now->toDateString();

        try {
            $ngay = Carbon::createFromFormat('Y-m-d', $ngayNhap, 'Asia/Ho_Chi_Minh')->startOfDay();
            if ($ngay->lessThan($now->copy()->startOfDay())) {
                $ngay = $now->copy()->startOfDay();
            }
        } catch (\Throwable) {
            $ngay = $now->copy()->startOfDay();
        }

        $luoiLich = $lichSanService->layLichNgay($san, $ngay);

        $khungGios = KhungGio::where('trang_thai', true)->orderBy('thu_tu')->get();
        $bangGias = BangGia::query()
            ->where('loai_san_id', $san->loai_san_id)
            ->where('trang_thai', true)
            ->get()
            ->groupBy('khung_gio_id');

        $danhGias = $san->danhGias()
            ->with('nguoiDung')
            ->where('hien_thi', true)
            ->latest()
            ->paginate(5);

        $diemTrungBinh = $san->danhGias()->where('hien_thi', true)->avg('so_sao');

        return view('san.show', [
            'san' => $san,
            'ngayChon' => $ngay->toDateString(),
            'ngayToiThieu' => $now->toDateString(),
            'ngayToiDa' => $now->copy()->addDays((int) config('sportzone.max_advance_days', 30))->toDateString(),
            'luoiLich' => $luoiLich,
            'khungGios' => $khungGios,
            'bangGias' => $bangGias,
            'danhGias' => $danhGias,
            'diemTrungBinh' => $diemTrungBinh ? round((float) $diemTrungBinh, 1) : null,
            'tyLeCoc' => (int) round(config('sportzone.deposit_rate', 0.50) * 100),
            'vnpayDaCauHinh' => $vnPayService->daCauHinh(),
        ]);
    }
}
