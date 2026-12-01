<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoaiSan;
use App\Services\NhatKyService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoaiSanController extends Controller
{
    public function index(): View
    {
        $loaiSans = LoaiSan::withCount('sans')->orderBy('id')->paginate(10);

        return view('admin.loai-san.index', ['loaiSans' => $loaiSans]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ma' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]{2,20}$/'],
            'ten' => ['required', 'string', 'min:2', 'max:100'],
            'mo_ta' => ['nullable', 'string', 'max:1000'],
            'trang_thai' => ['nullable', 'boolean'],
        ]);

        try {
            $loaiSan = LoaiSan::create([
                'ma' => strtoupper(trim($validated['ma'])),
                'ten' => trim($validated['ten']),
                'mo_ta' => $validated['mo_ta'] ?? null,
                'trang_thai' => $request->boolean('trang_thai', true),
            ]);

            NhatKyService::ghi($request->user()->id, 'loai_san_created', 'loai_san', $loaiSan->id, ['ma' => $loaiSan->ma], $request);

            return redirect()->route('admin.loai-san.index')->with('flash_success', 'Đã thêm loại sân mới.');
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? '') === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1062) {
                return back()->withInput()->with('flash_error', 'Mã hoặc tên loại sân đã tồn tại (Lỗi trùng khóa 1062).');
            }
            throw $e;
        }
    }

    public function update(Request $request, LoaiSan $loaiSan): RedirectResponse
    {
        $validated = $request->validate([
            'ma' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]{2,20}$/'],
            'ten' => ['required', 'string', 'min:2', 'max:100'],
            'mo_ta' => ['nullable', 'string', 'max:1000'],
            'trang_thai' => ['nullable', 'boolean'],
        ]);

        try {
            $loaiSan->update([
                'ma' => strtoupper(trim($validated['ma'])),
                'ten' => trim($validated['ten']),
                'mo_ta' => $validated['mo_ta'] ?? null,
                'trang_thai' => $request->boolean('trang_thai', false),
            ]);

            NhatKyService::ghi($request->user()->id, 'loai_san_updated', 'loai_san', $loaiSan->id, ['ma' => $loaiSan->ma], $request);

            return redirect()->route('admin.loai-san.index')->with('flash_success', 'Đã cập nhật loại sân.');
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? '') === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1062) {
                return back()->withInput()->with('flash_error', 'Mã hoặc tên loại sân bị trùng với mục khác.');
            }
            throw $e;
        }
    }

    public function destroy(Request $request, LoaiSan $loaiSan): RedirectResponse
    {
        try {
            $id = $loaiSan->id;
            $loaiSan->delete();
            NhatKyService::ghi($request->user()->id, 'loai_san_deleted', 'loai_san', $id, [], $request);

            return redirect()->route('admin.loai-san.index')->with('flash_success', 'Đã xóa loại sân.');
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? '') === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1451) {
                return redirect()->route('admin.loai-san.index')
                    ->with('flash_error', 'Không thể xóa loại sân vì vẫn còn sân hoặc bảng giá đang tham chiếu (Ràng buộc khóa ngoại 1451).');
            }
            throw $e;
        }
    }
}
