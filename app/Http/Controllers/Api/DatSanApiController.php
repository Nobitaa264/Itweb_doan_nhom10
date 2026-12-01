<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DatSan;
use App\Services\BangGiaService;
use App\Services\DatSanService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DatSanApiController extends Controller
{
    public function previewPrice(Request $request, BangGiaService $bangGiaService): JsonResponse
    {
        $validated = $request->validate([
            'loai_san_id' => ['required', 'integer', 'exists:loai_san,id'],
            'ngay' => ['required', 'date_format:Y-m-d'],
            'khung_gio_ids' => ['required', 'array', 'min:1'],
            'khung_gio_ids.*' => ['integer', 'exists:khung_gio,id'],
        ]);

        try {
            $ngay = Carbon::createFromFormat('Y-m-d', $validated['ngay'], 'Asia/Ho_Chi_Minh')->startOfDay();
            $ketQua = $bangGiaService->tinhChiTietVaCoc((int) $validated['loai_san_id'], $ngay, $validated['khung_gio_ids']);

            return response()->json([
                'thanh_cong' => true,
                'nhom_ngay' => $ketQua['nhom_ngay'],
                'tong_tien' => $ketQua['tong_tien'],
                'ty_le_coc' => $ketQua['ty_le_coc'],
                'tien_coc' => $ketQua['tien_coc'],
            ]);
        } catch (DomainException $e) {
            return response()->json(['thanh_cong' => false, 'loi' => $e->getMessage()], 422);
        }
    }

    public function index(Request $request): JsonResponse
    {
        $donHangs = DatSan::with(['san.loaiSan', 'chiTiets.khungGio'])
            ->where('nguoi_dung_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(10);

        return response()->json([
            'thanh_cong' => true,
            'du_lieu' => $donHangs,
        ]);
    }

    public function show(DatSan $datSan): JsonResponse
    {
        if (Gate::denies('view', $datSan)) {
            return response()->json(['thanh_cong' => false, 'loi' => 'Bạn không có quyền xem đơn đặt sân này.'], 403);
        }

        $datSan->load(['san.loaiSan', 'chiTiets.khungGio', 'thanhToans', 'hoanCoc']);

        return response()->json([
            'thanh_cong' => true,
            'du_lieu' => $datSan,
        ]);
    }

    public function store(Request $request, DatSanService $datSanService): JsonResponse
    {
        $validated = $request->validate([
            'san_id' => ['required', 'integer', 'exists:san,id'],
            'ngay_dat_san' => ['required', 'date_format:Y-m-d'],
            'khung_gio_ids' => ['required', 'array', 'min:1'],
            'khung_gio_ids.*' => ['integer', 'exists:khung_gio,id'],
            'ghi_chu' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $datSan = $datSanService->taoDonDatSan(
                $request->user(),
                (int) $validated['san_id'],
                (string) $validated['ngay_dat_san'],
                $validated['khung_gio_ids'],
                $validated['ghi_chu'] ?? null,
                'tai_quay'
            );

            return response()->json([
                'thanh_cong' => true,
                'thong_bao' => 'Đặt sân thành công.',
                'du_lieu' => $datSan,
            ], 201);
        } catch (DomainException $e) {
            return response()->json(['thanh_cong' => false, 'loi' => $e->getMessage()], 422);
        }
    }
}
