<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DanhGia;
use App\Models\DatSan;
use App\Models\HoanCoc;
use App\Models\LichSuVangMat;
use App\Models\NguoiDung;
use App\Services\NhatKyService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NguoiDungQuanTriController extends Controller
{
    public function usersIndex(Request $request): View
    {
        $vaiTro = is_string($request->query('vai_tro')) ? $request->query('vai_tro') : '';
        $query = NguoiDung::withCount(['lichSuVangMats as so_lan_vang_hieu_luc' => fn ($q) => $q->where('duoc_mien', false)])
            ->orderByDesc('id');

        if (in_array($vaiTro, [NguoiDung::VAI_TRO_KHACH_HANG, NguoiDung::VAI_TRO_NHAN_VIEN, NguoiDung::VAI_TRO_QUAN_TRI], true)) {
            $query->where('vai_tro', $vaiTro);
        }

        return view('admin.nguoi-dung.index', [
            'nguoiDungs' => $query->paginate(15)->withQueryString(),
            'vaiTro' => $vaiTro,
            'lichSuVangs' => LichSuVangMat::with(['nguoiDung', 'datSan.san', 'nhanVienGhiNhan', 'nguoiMien'])
                ->orderByDesc('id')
                ->take(20)
                ->get(),
        ]);
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ho_ten' => ['required', 'string', 'min:2', 'max:100'],
            'ten_dang_nhap' => ['required', 'string', 'regex:/\A[a-zA-Z0-9_.-]{3,50}\z/'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'so_dien_thoai' => ['required', 'string', 'max:20'],
            'mat_khau' => ['required', 'string', 'min:8', 'max:255'],
            'vai_tro' => ['required', 'in:nhan_vien,quan_tri'],
        ]);

        try {
            $user = NguoiDung::create([
                'ho_ten' => trim($validated['ho_ten']),
                'ten_dang_nhap' => trim($validated['ten_dang_nhap']),
                'email' => trim($validated['email']),
                'so_dien_thoai' => trim($validated['so_dien_thoai']),
                'mat_khau' => $validated['mat_khau'],
                'vai_tro' => $validated['vai_tro'],
                'trang_thai' => NguoiDung::TRANG_THAI_HOAT_DONG,
            ]);

            NhatKyService::ghi($request->user()->id, 'staff_created', 'nguoi_dung', $user->id, ['vai_tro' => $user->vai_tro], $request);

            return redirect()->route('admin.nguoi-dung.index')->with('flash_success', 'Đã tạo tài khoản ' . $user->ten_dang_nhap . '.');
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? '') === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1062) {
                return back()->withInput()->with('flash_error', 'Tên đăng nhập hoặc email đã tồn tại (Lỗi trùng khóa 1062).');
            }
            throw $e;
        }
    }

    public function updateStatus(Request $request, NguoiDung $nguoiDung): RedirectResponse
    {
        if ((int) $nguoiDung->id === (int) $request->user()->id) {
            return back()->with('flash_error', 'Không thể tự khóa tài khoản quản trị đang đăng nhập.');
        }

        $validated = $request->validate([
            'trang_thai' => ['required', 'in:hoat_dong,han_che_dat_san,bi_khoa'],
            'ly_do' => ['nullable', 'string', 'max:300'],
        ]);

        $cu = $nguoiDung->trang_thai;
        $nguoiDung->update(['trang_thai' => $validated['trang_thai']]);

        NhatKyService::ghi($request->user()->id, 'user_status_override', 'nguoi_dung', $nguoiDung->id, [
            'tu' => $cu,
            'den' => $validated['trang_thai'],
            'ly_do' => $validated['ly_do'] ?? 'Admin cập nhật trạng thái tài khoản',
        ], $request);

        return redirect()->route('admin.nguoi-dung.index')->with('flash_success', 'Đã cập nhật trạng thái tài khoản.');
    }

    public function waiveNoShow(Request $request, LichSuVangMat $lichSuVangMat): RedirectResponse
    {
        $validated = $request->validate([
            'ly_do_mien' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $lichSuVangMat, $validated): void {
            $lichSuVangMat->update([
                'duoc_mien' => true,
                'nguoi_mien_id' => $request->user()->id,
                'ly_do_mien' => trim($validated['ly_do_mien']),
                'thoi_diem_mien' => Carbon::now('Asia/Ho_Chi_Minh'),
            ]);

            $khach = NguoiDung::where('id', $lichSuVangMat->nguoi_dung_id)->lockForUpdate()->firstOrFail();
            $soLanConLai = $khach->lichSuVangMats()->where('duoc_mien', false)->count();
            if ($soLanConLai < (int) config('sportzone.max_no_show_before_restrict', 3)
                && $khach->trang_thai === NguoiDung::TRANG_THAI_HAN_CHE) {
                $khach->update(['trang_thai' => NguoiDung::TRANG_THAI_HOAT_DONG]);
            }

            NhatKyService::ghi($request->user()->id, 'no_show_waived', 'lich_su_vang_mat', $lichSuVangMat->id, [
                'khach_hang_id' => $khach->id,
                'ly_do_mien' => $validated['ly_do_mien'],
                'so_lan_vang_con_lai' => $soLanConLai,
            ], $request);
        });

        return redirect()->route('admin.nguoi-dung.index')->with('flash_success', 'Đã xử lý ngoại lệ vắng mặt và ghi nhật ký.');
    }

    public function bookingsIndex(Request $request): View
    {
        $trangThai = is_string($request->query('trang_thai')) ? $request->query('trang_thai') : '';
        $query = DatSan::with(['nguoiDung', 'san.loaiSan', 'chiTiets.khungGio', 'hoanCoc'])->orderByDesc('id');

        if ($trangThai !== '' && array_key_exists($trangThai, DatSan::nhanTrangThai())) {
            $query->where('trang_thai', $trangThai);
        }

        return view('admin.dat-san.index', [
            'datSans' => $query->paginate(15)->withQueryString(),
            'trangThai' => $trangThai,
            'nhanTrangThai' => DatSan::nhanTrangThai(),
            'nhanHoanCoc' => DatSan::nhanHoanCoc(),
        ]);
    }

    public function processRefund(Request $request, HoanCoc $hoanCoc): RedirectResponse
    {
        if ($hoanCoc->trang_thai !== HoanCoc::TRANG_THAI_CHO) {
            return back()->with('flash_error', 'Yêu cầu hoàn cọc này đã được xử lý trước đó.');
        }

        $mode = $request->input('phuong_thuc', 'ngoai_cong');

        try {
            if ($mode === 'vnpay_sandbox') {
                DB::transaction(function () use ($hoanCoc, $request): void {
                    $now = Carbon::now('Asia/Ho_Chi_Minh');
                    $maHoan = 'VNPREF' . $now->format('YmdHis') . $hoanCoc->id;

                    $hoanCoc->update([
                        'trang_thai' => HoanCoc::TRANG_THAI_DA_HOAN_CONG,
                        'ma_hoan_tien_cong' => $maHoan,
                        'nguoi_xu_ly_id' => $request->user()->id,
                        'thoi_diem_hoan' => $now,
                    ]);
                    $hoanCoc->datSan->update([
                        'trang_thai_hoan_coc' => DatSan::HOAN_COC_DA_HOAN,
                    ]);
                    NhatKyService::ghi($request->user()->id, 'refund_vnpay_sandbox', 'hoan_coc', $hoanCoc->id, [
                        'ma_hoan_tien_cong' => $maHoan,
                        'so_tien_hoan' => $hoanCoc->so_tien_hoan,
                    ], $request);
                });

                return back()->with('flash_success', 'Đã xác nhận hoàn cọc đối soát qua VNPay Sandbox.');
            }

            DB::transaction(function () use ($hoanCoc, $request): void {
                $hoanCoc->update([
                    'trang_thai' => HoanCoc::TRANG_THAI_DA_XAC_NHAN_NGOAI,
                    'nguoi_xu_ly_id' => $request->user()->id,
                    'thoi_diem_hoan' => Carbon::now('Asia/Ho_Chi_Minh'),
                ]);
                $hoanCoc->datSan->update([
                    'trang_thai_hoan_coc' => DatSan::HOAN_COC_DA_HOAN,
                ]);
                NhatKyService::ghi($request->user()->id, 'refund_manual_recorded', 'hoan_coc', $hoanCoc->id, [
                    'so_tien_hoan' => $hoanCoc->so_tien_hoan,
                ], $request);
            });

            return back()->with('flash_success', 'Đã ghi nhận hoàn cọc thủ công ngoài cổng thanh toán.');
        } catch (DomainException $e) {
            return back()->with('flash_error', $e->getMessage());
        }
    }

    public function reviewsIndex(): View
    {
        return view('admin.danh-gia.index', [
            'danhGias' => DanhGia::with(['nguoiDung', 'san.loaiSan', 'datSan'])->orderByDesc('id')->paginate(15),
        ]);
    }

    public function toggleReview(Request $request, DanhGia $danhGia): RedirectResponse
    {
        $danhGia->update([
            'hien_thi' => !$danhGia->hien_thi,
            'phan_hoi_quan_tri' => $request->filled('phan_hoi_quan_tri')
                ? trim((string) $request->input('phan_hoi_quan_tri'))
                : $danhGia->phan_hoi_quan_tri,
        ]);

        NhatKyService::ghi($request->user()->id, 'review_moderated', 'danh_gia', $danhGia->id, [
            'hien_thi' => $danhGia->hien_thi,
        ], $request);

        return back()->with('flash_success', 'Đã cập nhật trạng thái đánh giá.');
    }
}
