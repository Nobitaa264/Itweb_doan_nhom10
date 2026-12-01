<?php

namespace App\Http\Controllers\NhanVien;

use App\Http\Controllers\Controller;
use App\Models\DatSan;
use App\Models\San;
use App\Services\DatSanService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DatSanNhanVienController extends Controller
{
    public function index(Request $request): View
    {
        $ngay = is_string($request->query('ngay')) && $request->query('ngay') !== ''
            ? $request->query('ngay')
            : Carbon::now('Asia/Ho_Chi_Minh')->toDateString();
        $trangThai = is_string($request->query('trang_thai')) ? $request->query('trang_thai') : '';
        $tuKhoa = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $query = DatSan::query()
            ->with(['nguoiDung', 'san.loaiSan', 'chiTiets.khungGio'])
            ->whereDate('ngay_dat_san', $ngay)
            ->orderBy('id', 'desc');

        if ($trangThai !== '' && array_key_exists($trangThai, DatSan::nhanTrangThai())) {
            $query->where('trang_thai', $trangThai);
        }

        if ($tuKhoa !== '') {
            $query->where(function ($q) use ($tuKhoa): void {
                $q->where('ma_don', 'like', "%{$tuKhoa}%")
                    ->orWhereHas('nguoiDung', fn ($qu) => $qu->where('ho_ten', 'like', "%{$tuKhoa}%")->orWhere('so_dien_thoai', 'like', "%{$tuKhoa}%"));
            });
        }

        $sansTrongNgay = San::with('loaiSan')->orderBy('ma_san')->get();

        return view('staff.bookings.index', [
            'datSans' => $query->paginate(15)->withQueryString(),
            'ngay' => $ngay,
            'trangThai' => $trangThai,
            'tuKhoa' => $tuKhoa,
            'nhanTrangThai' => DatSan::nhanTrangThai(),
            'sansTrongNgay' => $sansTrongNgay,
        ]);
    }

    public function updateStatus(Request $request, DatSan $datSan, DatSanService $datSanService): RedirectResponse
    {
        $validated = $request->validate([
            'trang_thai_moi' => ['required', 'in:da_xac_nhan,da_nhan_san,hoan_thanh,vang_mat,da_huy'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $datSanService->chuyenTrangThaiNhanVien(
                $datSan,
                $request->user(),
                $validated['trang_thai_moi'],
                $validated['ghi_chu'] ?? null
            );

            return back()->with('flash_success', 'Đã cập nhật trạng thái đơn ' . $datSan->ma_don . '.');
        } catch (DomainException $e) {
            return back()->with('flash_error', $e->getMessage());
        }
    }
}
