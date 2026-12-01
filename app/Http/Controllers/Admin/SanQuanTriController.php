<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoaiSan;
use App\Models\San;
use App\Models\TienIch;
use App\Services\ImageUploadService;
use App\Services\NhatKyService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class SanQuanTriController extends Controller
{
    public function index(Request $request): View
    {
        $loaiSanId = is_string($request->query('loai_san')) ? $request->query('loai_san') : '';
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $query = San::with(['loaiSan', 'tienIchs'])->orderBy('ma_san');
        if ($loaiSanId !== '' && ctype_digit($loaiSanId)) {
            $query->where('loai_san_id', (int) $loaiSanId);
        }
        if ($q !== '') {
            $query->where(fn ($sub) => $sub->where('ten', 'like', "%{$q}%")->orWhere('ma_san', 'like', "%{$q}%"));
        }

        return view('admin.san.index', [
            'sans' => $query->paginate(12)->withQueryString(),
            'loaiSans' => LoaiSan::orderBy('ten')->get(),
            'tienIchs' => TienIch::orderBy('ten')->get(),
            'loaiSanId' => $loaiSanId,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.san.form', [
            'san' => new San(['trang_thai' => San::TRANG_THAI_HOAT_DONG, 'suc_chua' => 10]),
            'loaiSans' => LoaiSan::where('trang_thai', true)->orderBy('ten')->get(),
            'tienIchs' => TienIch::orderBy('ten')->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request, ImageUploadService $uploadService): RedirectResponse
    {
        $validated = $request->validate([
            'ma_san' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]{2,20}$/'],
            'loai_san_id' => ['required', 'integer', 'exists:loai_san,id'],
            'ten' => ['required', 'string', 'min:3', 'max:150'],
            'khu_vuc' => ['required', 'string', 'max:100'],
            'suc_chua' => ['required', 'integer', 'min:2', 'max:30'],
            'mo_ta' => ['required', 'string', 'max:3000'],
            'trang_thai' => ['required', 'in:hoat_dong,bao_tri,ngung_hoat_dong'],
            'hinh_anh_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hinh_anh' => ['nullable', 'string', 'max:500'],
            'tien_ich_ids' => ['nullable', 'array'],
            'tien_ich_ids.*' => ['integer', 'exists:tien_ich,id'],
        ]);

        try {
            $hinhAnh = 'images/courts/bong-da-mini.svg';
            if ($request->hasFile('hinh_anh_file')) {
                $hinhAnh = $uploadService->storeCourtImage($request->file('hinh_anh_file'));
            } elseif (!empty($validated['hinh_anh'])) {
                $hinhAnh = trim($validated['hinh_anh']);
            } else {
                $loai = LoaiSan::find($validated['loai_san_id']);
                if ($loai?->hinh_anh) {
                    $hinhAnh = $loai->hinh_anh;
                }
            }

            $san = San::create([
                'ma_san' => strtoupper(trim($validated['ma_san'])),
                'loai_san_id' => (int) $validated['loai_san_id'],
                'ten' => trim($validated['ten']),
                'khu_vuc' => trim($validated['khu_vuc']),
                'suc_chua' => (int) $validated['suc_chua'],
                'mo_ta' => trim($validated['mo_ta']),
                'hinh_anh' => $hinhAnh,
                'trang_thai' => $validated['trang_thai'],
            ]);

            $san->tienIchs()->sync($validated['tien_ich_ids'] ?? []);
            NhatKyService::ghi($request->user()->id, 'san_created', 'san', $san->id, ['ma_san' => $san->ma_san], $request);

            return redirect()->route('admin.san.index')->with('flash_success', 'Đã thêm sân mới: ' . $san->ma_san);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['hinh_anh_file' => $e->getMessage()]);
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? '') === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1062) {
                return back()->withInput()->withErrors(['ma_san' => 'Mã sân đã tồn tại (Lỗi trùng khóa 1062).']);
            }
            throw $e;
        }
    }

    public function edit(San $san): View
    {
        $san->load('tienIchs');

        return view('admin.san.form', [
            'san' => $san,
            'loaiSans' => LoaiSan::orderBy('ten')->get(),
            'tienIchs' => TienIch::orderBy('ten')->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, San $san, ImageUploadService $uploadService): RedirectResponse
    {
        $validated = $request->validate([
            'ma_san' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]{2,20}$/'],
            'loai_san_id' => ['required', 'integer', 'exists:loai_san,id'],
            'ten' => ['required', 'string', 'min:3', 'max:150'],
            'khu_vuc' => ['required', 'string', 'max:100'],
            'suc_chua' => ['required', 'integer', 'min:2', 'max:30'],
            'mo_ta' => ['required', 'string', 'max:3000'],
            'trang_thai' => ['required', 'in:hoat_dong,bao_tri,ngung_hoat_dong'],
            'hinh_anh_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hinh_anh' => ['nullable', 'string', 'max:500'],
            'tien_ich_ids' => ['nullable', 'array'],
            'tien_ich_ids.*' => ['integer', 'exists:tien_ich,id'],
        ]);

        try {
            $hinhAnh = $san->hinh_anh;
            if ($request->hasFile('hinh_anh_file')) {
                $hinhAnh = $uploadService->storeCourtImage($request->file('hinh_anh_file'));
            } elseif (!empty($validated['hinh_anh'])) {
                $hinhAnh = trim($validated['hinh_anh']);
            }

            $san->update([
                'ma_san' => strtoupper(trim($validated['ma_san'])),
                'loai_san_id' => (int) $validated['loai_san_id'],
                'ten' => trim($validated['ten']),
                'khu_vuc' => trim($validated['khu_vuc']),
                'suc_chua' => (int) $validated['suc_chua'],
                'mo_ta' => trim($validated['mo_ta']),
                'hinh_anh' => $hinhAnh,
                'trang_thai' => $validated['trang_thai'],
            ]);

            $san->tienIchs()->sync($validated['tien_ich_ids'] ?? []);
            NhatKyService::ghi($request->user()->id, 'san_updated', 'san', $san->id, ['ma_san' => $san->ma_san], $request);

            return redirect()->route('admin.san.index')->with('flash_success', 'Đã cập nhật thông tin sân ' . $san->ma_san . '.');
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['hinh_anh_file' => $e->getMessage()]);
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? '') === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1062) {
                return back()->withInput()->withErrors(['ma_san' => 'Mã sân bị trùng với sân khác (Lỗi 1062).']);
            }
            throw $e;
        }
    }

    public function destroy(Request $request, San $san): RedirectResponse
    {
        try {
            $ma = $san->ma_san;
            $id = $san->id;
            $san->delete();
            NhatKyService::ghi($request->user()->id, 'san_deleted', 'san', $id, ['ma_san' => $ma], $request);

            return redirect()->route('admin.san.index')->with('flash_success', 'Đã xóa sân ' . $ma . '.');
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? '') === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1451) {
                return redirect()->route('admin.san.index')
                    ->with('flash_error', 'Không thể xóa sân này vì đã có lịch sử đặt sân hoặc khóa bảo trì (Lỗi ràng buộc khóa ngoại 1451). Hãy chuyển trạng thái sang Ngừng hoạt động.');
            }
            throw $e;
        }
    }
}
