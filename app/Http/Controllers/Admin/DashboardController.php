<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NhatKyHoatDong;
use App\Services\ThongKeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ThongKeService $thongKeService): View
    {
        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $macDinhTu = $now->copy()->subDays(13)->startOfDay();
        $macDinhDen = $now->copy()->addDays(2)->startOfDay();

        try {
            $tuNgay = is_string($request->query('tu_ngay')) && $request->query('tu_ngay') !== ''
                ? Carbon::createFromFormat('Y-m-d', $request->query('tu_ngay'), 'Asia/Ho_Chi_Minh')->startOfDay()
                : $macDinhTu;
        } catch (\Throwable) {
            $tuNgay = $macDinhTu;
        }

        try {
            $denNgay = is_string($request->query('den_ngay')) && $request->query('den_ngay') !== ''
                ? Carbon::createFromFormat('Y-m-d', $request->query('den_ngay'), 'Asia/Ho_Chi_Minh')->startOfDay()
                : $macDinhDen;
        } catch (\Throwable) {
            $denNgay = $macDinhDen;
        }

        if ($denNgay->lessThan($tuNgay)) {
            [$tuNgay, $denNgay] = [$denNgay, $tuNgay];
        }

        $thongKe = $thongKeService->tongHop($tuNgay, $denNgay);
        $nhatKyGanDay = NhatKyHoatDong::with('nguoiDung')->orderByDesc('id')->take(12)->get();

        return view('admin.dashboard', [
            'thongKe' => $thongKe,
            'nhatKyGanDay' => $nhatKyGanDay,
        ]);
    }
}
