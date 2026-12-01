<?php

namespace App\Http\Controllers;

use App\Models\DatSan;
use App\Services\MoMoService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ThanhToanMoMoController extends Controller
{
    public function payDeposit(DatSan $datSan, MoMoService $moMoService): RedirectResponse
    {
        Gate::authorize('cancel', $datSan);

        try {
            $moMoService->taoGiaoDichCoc($datSan);

            return redirect()->route('bookings.show', $datSan)
                ->with('flash_success', 'Đã tạo mã QR & liên kết thanh toán MoMo Sandbox.');
        } catch (DomainException $e) {
            return redirect()->route('bookings.show', $datSan)
                ->with('flash_error', $e->getMessage());
        }
    }

    public function handleReturn(Request $request, MoMoService $moMoService): RedirectResponse
    {
        $result = $moMoService->xuLyKetQuaGiaoDich($request->query());

        if ($result['dat_san_id'] !== null) {
            $route = redirect()->route('bookings.show', $result['dat_san_id']);

            return $result['ok']
                ? $route->with('flash_success', $result['message'])
                : $route->with('flash_error', $result['message']);
        }

        return redirect()->route('bookings.index')
            ->with($result['ok'] ? 'flash_success' : 'flash_error', $result['message']);
    }

    public function handleIpn(Request $request, MoMoService $moMoService): JsonResponse
    {
        $result = $moMoService->xuLyKetQuaGiaoDich($request->all());

        return response()->json([
            'resultCode' => $result['ok'] ? 0 : 1,
            'message' => $result['message'],
        ], $result['ok'] ? 200 : 400);
    }
}
