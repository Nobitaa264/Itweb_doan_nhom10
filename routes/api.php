<?php

use App\Http\Controllers\Api\DatSanApiController;
use App\Http\Controllers\Api\SanApiController;
use App\Http\Controllers\ThanhToanMoMoController;
use App\Http\Controllers\ThanhToanVNPayController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

// Public read-only REST APIs
Route::get('/san', [SanApiController::class, 'index']);
Route::get('/san/{id}', [SanApiController::class, 'show'])->whereNumber('id');
Route::get('/san/{id}/lich', [SanApiController::class, 'schedule'])->whereNumber('id');
Route::get('/tinh-gia', [DatSanApiController::class, 'previewPrice']);

// VNPay & MoMo IPN Webhook (xác thực chữ ký phía máy chủ)
Route::match(['get', 'post'], '/payment/vnpay/ipn', [ThanhToanVNPayController::class, 'handleIpn'])->name('vnpay.ipn');
Route::post('/thanh-toan/momo/ipn', [ThanhToanMoMoController::class, 'handleIpn']);

// Authenticated JSON APIs sử dụng Session + CSRF giống Fetch API cùng nguồn
Route::middleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ValidateCsrfToken::class,
    'auth',
])->group(function (): void {
    Route::get('/dat-san', [DatSanApiController::class, 'index']);
    Route::get('/dat-san/{datSan}', [DatSanApiController::class, 'show']);
    Route::post('/dat-san', [DatSanApiController::class, 'store']);
});
