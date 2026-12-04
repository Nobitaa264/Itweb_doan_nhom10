<?php

namespace App\Http\Controllers;

use App\Models\DatSan;
use App\Services\VNPayService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ThanhToanVNPayController extends Controller
{
    public function payDeposit(Request $request, DatSan $datSan, VNPayService $vnPayService): RedirectResponse
    {
        Gate::authorize('cancel', $datSan);

        try {
            $payUrl = $vnPayService->taoUrlThanhToanCoc($datSan, $request->ip());

            return redirect()->away($payUrl);
        } catch (DomainException $e) {
            return redirect()->route('bookings.show', $datSan)
                ->with('flash_error', $e->getMessage());
        }
    }

    public function handleReturn(Request $request, VNPayService $vnPayService): RedirectResponse
    {
        $result = $vnPayService->xuLyReturnUrl($request->query());

        if ($result['dat_san_id'] !== null) {
            $route = redirect()->route('bookings.show', $result['dat_san_id']);

            return $result['ok']
                ? $route->with('flash_success', $result['message'])
                : $route->with('flash_error', $result['message']);
        }

        return redirect()->route('bookings.index')
            ->with($result['ok'] ? 'flash_success' : 'flash_error', $result['message']);
    }

    public function handleIpn(Request $request, VNPayService $vnPayService): JsonResponse
    {
        $result = $vnPayService->xuLyIpn($request->all());

        return response()->json($result, 200);
    }
}
