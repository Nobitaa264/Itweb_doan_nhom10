<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\San;
use App\Services\LichSanService;
use App\Support\VietnameseText;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SanApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'q' => 'sometimes|nullable|string|max:150',
            'loai_san_id' => 'sometimes|nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'thanh_cong' => false,
                'loi' => 'Dữ liệu tìm kiếm không hợp lệ.',
                'chi_tiet' => $validator->errors(),
            ], 422);
        }

        $tuKhoa = trim((string) $request->query('q', ''));
        $loaiSanId = $request->query('loai_san_id');

        $query = San::with('loaiSan')->orderBy('ma_san');

        if ($tuKhoa !== '') {
            $ascii = VietnameseText::escapeLike(
                VietnameseText::toAsciiLower($tuKhoa)
            );

            $raw = VietnameseText::escapeLike($tuKhoa);

            $query->where(fn ($q) => $q
                ->where('ten_khong_dau', 'like', "%{$ascii}%")
                ->orWhere('ten', 'like', "%{$raw}%")
                ->orWhere('ma_san', 'like', "%{$raw}%")
            );
        }

        if ($loaiSanId !== null && $loaiSanId !== '') {
            $query->where('loai_san_id', (int) $loaiSanId);
        }

        $sans = $query->paginate(12);

        return response()->json([
            'thanh_cong' => true,
            'tong_so' => $sans->total(),
            'trang_hien_tai' => $sans->currentPage(),
            'du_lieu' => $sans->items(),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $san = San::with(['loaiSan', 'tienIchs'])->find($id);

        if ($san === null) {
            return response()->json([
                'thanh_cong' => false,
                'loi' => 'Không tìm thấy sân.',
            ], 404);
        }

        return response()->json([
            'thanh_cong' => true,
            'du_lieu' => $san,
        ]);
    }

    public function schedule(
        Request $request,
        int $id,
        LichSanService $lichSanService
    ): JsonResponse {
        $san = San::find($id);

        if ($san === null) {
            return response()->json([
                'thanh_cong' => false,
                'loi' => 'Không tìm thấy sân.',
            ], 404);
        }

        $ngayStr = $request->query(
            'ngay',
            Carbon::now('Asia/Ho_Chi_Minh')->toDateString()
        );

        $validator = Validator::make(
            ['ngay' => $ngayStr],
            ['ngay' => 'required|date_format:Y-m-d']
        );

        if ($validator->fails()) {
            return response()->json([
                'thanh_cong' => false,
                'loi' => 'Ngày không hợp lệ. Định dạng yêu cầu: YYYY-MM-DD.',
                'chi_tiet' => $validator->errors(),
            ], 422);
        }

        $ngay = Carbon::createFromFormat(
            '!Y-m-d',
            $ngayStr,
            'Asia/Ho_Chi_Minh'
        );

        return response()->json([
            'thanh_cong' => true,
            'san_id' => $san->id,
            'ma_san' => $san->ma_san,
            'ngay' => $ngay->toDateString(),
            'ty_le_coc' => (int) round(
                config('sportzone.deposit_rate', 0.50) * 100
            ),
            'khung_gio' => $lichSanService->layLichNgay($san, $ngay),
        ]);
    }
}
