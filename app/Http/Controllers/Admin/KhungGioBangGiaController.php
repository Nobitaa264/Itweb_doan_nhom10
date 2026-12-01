<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BangGia;
use App\Models\KhoaSan;
use App\Models\KhungGio;
use App\Models\LoaiSan;
use App\Models\San;
use App\Services\NhatKyService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KhungGioBangGiaController extends Controller
{
    public function khungGioIndex(): View
    {
        return view('admin.khung-gio.index', [
            'khungGios' => KhungGio::orderBy('thu_tu')->get(),
        ]);
    }

    public function khungGioStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ma' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_]+$/'],
            'ten' => ['required', 'string', 'max:50'],
            'gio_bat_dau' => ['required', 'date_format:H:i'],
            'gio_ket_thuc' => ['required', 'date_format:H:i', 'after:gio_bat_dau'],
            'thu_tu' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        try {
            $kg = KhungGio::create([
                'ma' => strtoupper(trim($validated['ma'])),
                'ten' => trim($validated['ten']),
                'gio_bat_dau' => $validated['gio_bat_dau'] . ':00',
                'gio_ket_thuc' => $validated['gio_ket_thuc'] . ':00',
                'thu_tu' => (int) $validated['thu_tu'],
                'la_gio_vang' => $request->boolean('la_gio_vang'),
                'trang_thai' => $request->boolean('trang_thai', true),
            ]);

            NhatKyService::ghi($request->user()->id, 'khung_gio_created', 'khung_gio', $kg->id, ['ma' => $kg->ma], $request);

            return redirect()->route('admin.khung-gio.index')->with('flash_success', 'Đã thêm khung giờ mới.');
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? '') === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1062) {
                return back()->withInput()->with('flash_error', 'Mã khung giờ, thứ tự hoặc khoảng thời gian đã tồn tại (1062).');
            }
            throw $e;
        }
    }

    public function khungGioUpdate(Request $request, KhungGio $khungGio): RedirectResponse
    {
        $validated = $request->validate([
            'ten' => ['required', 'string', 'max:50'],
            'la_gio_vang' => ['nullable', 'boolean'],
            'trang_thai' => ['nullable', 'boolean'],
        ]);

        $khungGio->update([
            'ten' => trim($validated['ten']),
            'la_gio_vang' => $request->boolean('la_gio_vang'),
            'trang_thai' => $request->boolean('trang_thai'),
        ]);

        NhatKyService::ghi($request->user()->id, 'khung_gio_updated', 'khung_gio', $khungGio->id, [], $request);

        return redirect()->route('admin.khung-gio.index')->with('flash_success', 'Đã cập nhật khung giờ.');
    }

    public function bangGiaIndex(Request $request): View
    {
        $loaiSans = LoaiSan::orderBy('id')->get();
        $loaiSanId = is_string($request->query('loai_san')) && ctype_digit($request->query('loai_san'))
            ? (int) $request->query('loai_san')
            : ($loaiSans->first()?->id ?? 0);

        $bangGias = BangGia::with(['loaiSan', 'khungGio'])
            ->where('loai_san_id', $loaiSanId)
            ->join('khung_gio', 'khung_gio.id', '=', 'bang_gia.khung_gio_id')
            ->orderBy('khung_gio.thu_tu')
            ->orderBy('bang_gia.nhom_ngay')
            ->select('bang_gia.*')
            ->get();

        return view('admin.bang-gia.index', [
            'loaiSans' => $loaiSans,
            'loaiSanId' => $loaiSanId,
            'bangGias' => $bangGias,
            'khungGios' => KhungGio::orderBy('thu_tu')->get(),
        ]);
    }

    public function bangGiaStoreOrUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'loai_san_id' => ['required', 'integer', 'exists:loai_san,id'],
            'khung_gio_id' => ['required', 'integer', 'exists:khung_gio,id'],
            'nhom_ngay' => ['required', 'in:ngay_thuong,cuoi_tuan'],
            'don_gia' => ['required', 'integer', 'min:10000', 'max:10000000'],
            'ghi_chu' => ['nullable', 'string', 'max:255'],
        ]);

        $bangGia = BangGia::updateOrCreate(
            [
                'loai_san_id' => (int) $validated['loai_san_id'],
                'khung_gio_id' => (int) $validated['khung_gio_id'],
                'nhom_ngay' => $validated['nhom_ngay'],
            ],
            [
                'don_gia' => (int) $validated['don_gia'],
                'ghi_chu' => $validated['ghi_chu'] ?? null,
                'trang_thai' => true,
            ]
        );

        NhatKyService::ghi($request->user()->id, 'bang_gia_saved', 'bang_gia', $bangGia->id, [
            'don_gia' => $bangGia->don_gia,
        ], $request);

        return redirect()->route('admin.bang-gia.index', ['loai_san' => $validated['loai_san_id']])
            ->with('flash_success', 'Đã lưu mức giá mới (các đơn đặt trước đây vẫn giữ nguyên đơn giá cũ).');
    }

    public function khoaSanIndex(): View
    {
        return view('admin.khoa-san.index', [
            'khoaSans' => KhoaSan::with(['san.loaiSan', 'khungGio', 'nguoiTao'])->orderByDesc('ngay')->orderByDesc('id')->paginate(15),
            'sans' => San::orderBy('ma_san')->get(),
            'khungGios' => KhungGio::where('trang_thai', true)->orderBy('thu_tu')->get(),
        ]);
    }

    public function khoaSanStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'san_id' => ['required', 'integer', 'exists:san,id'],
            'ngay' => ['required', 'date_format:Y-m-d'],
            'khung_gio_id' => ['nullable', 'integer', 'exists:khung_gio,id'],
            'ly_do' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $khoa = KhoaSan::create([
            'san_id' => (int) $validated['san_id'],
            'ngay' => $validated['ngay'],
            'khung_gio_id' => $validated['khung_gio_id'] ?: null,
            'ly_do' => trim($validated['ly_do']),
            'nguoi_tao_id' => $request->user()->id,
            'trang_thai' => KhoaSan::TRANG_THAI_DANG_KHOA,
        ]);

        NhatKyService::ghi($request->user()->id, 'khoa_san_created', 'khoa_san', $khoa->id, [
            'san_id' => $khoa->san_id,
            'ngay' => $validated['ngay'],
        ], $request);

        return redirect()->route('admin.khoa-san.index')->with('flash_success', 'Đã khóa lịch bảo trì sân.');
    }

    public function khoaSanUnlock(Request $request, KhoaSan $khoaSan): RedirectResponse
    {
        $khoaSan->update(['trang_thai' => KhoaSan::TRANG_THAI_DA_MO]);
        NhatKyService::ghi($request->user()->id, 'khoa_san_unlocked', 'khoa_san', $khoaSan->id, [], $request);

        return redirect()->route('admin.khoa-san.index')->with('flash_success', 'Đã mở khóa bảo trì sân.');
    }
}
