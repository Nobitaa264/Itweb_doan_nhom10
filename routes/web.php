<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KhungGioBangGiaController;
use App\Http\Controllers\Admin\LoaiSanController;
use App\Http\Controllers\Admin\NguoiDungQuanTriController;
use App\Http\Controllers\Admin\SanQuanTriController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DatSanController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NhanVien\DatSanNhanVienController;
use App\Http\Controllers\SanController;
use App\Http\Controllers\ThanhToanMoMoController;
use App\Http\Controllers\ThanhToanVNPayController;
use Illuminate\Support\Facades\Route;

// Công khai (Khách & Khách hàng)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/san', [SanController::class, 'index'])->name('courts.index');
Route::get('/san/{san}', [SanController::class, 'show'])->name('courts.show');

// Xác thực tài khoản
Route::middleware('guest')->group(function (): void {
    Route::get('/dang-nhap', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/dang-nhap', [AuthController::class, 'login'])->name('login.post');
    Route::get('/dang-ky', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/dang-ky', [AuthController::class, 'register'])->name('register.post');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/dang-xuat', [AuthController::class, 'logout'])->name('logout');
    Route::get('/tai-khoan/doi-mat-khau', [AuthController::class, 'showChangePassword'])->name('password.edit');
    Route::post('/tai-khoan/doi-mat-khau', [AuthController::class, 'changePassword'])->name('password.update');

    // Khách hàng đặt sân & quản lý đơn cá nhân
    Route::get('/dat-san-cua-toi', [DatSanController::class, 'index'])->name('bookings.index');
    Route::get('/dat-san/{datSan}', [DatSanController::class, 'show'])->name('bookings.show');
    Route::post('/dat-san', [DatSanController::class, 'store'])->name('bookings.store');
    Route::post('/dat-san/{datSan}/huy', [DatSanController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/dat-san/{datSan}/danh-gia', [DatSanController::class, 'review'])->name('bookings.review');

    // Thanh toán cọc VNPay (và giữ route MoMo để đối chiếu)
    Route::post('/dat-san/{datSan}/thanh-toan-vnpay', [ThanhToanVNPayController::class, 'payDeposit'])->name('vnpay.pay');
    Route::post('/dat-san/{datSan}/thanh-toan-momo', [ThanhToanMoMoController::class, 'payDeposit'])->name('momo.pay');
});

// Callback chuyển hướng từ VNPay & MoMo
Route::get('/payment/vnpay/return', [ThanhToanVNPayController::class, 'handleReturn'])->name('vnpay.return');
Route::get('/thanh-toan/momo/return', [ThanhToanMoMoController::class, 'handleReturn'])->name('momo.return');

// Khu vực Nhân viên sân (và Quản trị viên)
Route::prefix('nhan-vien')
    ->name('staff.')
    ->middleware(['auth', 'role:nhan_vien,quan_tri'])
    ->group(function (): void {
        Route::get('/dat-san', [DatSanNhanVienController::class, 'index'])->name('bookings.index');
        Route::post('/dat-san/{datSan}/trang-thai', [DatSanNhanVienController::class, 'updateStatus'])->name('bookings.status');
    });

// Khu vực Quản trị viên (Chủ sân)
Route::prefix('quan-tri')
    ->name('admin.')
    ->middleware(['auth', 'role:quan_tri'])
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Quản lý loại sân
        Route::get('/loai-san', [LoaiSanController::class, 'index'])->name('loai-san.index');
        Route::post('/loai-san', [LoaiSanController::class, 'store'])->name('loai-san.store');
        Route::put('/loai-san/{loaiSan}', [LoaiSanController::class, 'update'])->name('loai-san.update');
        Route::delete('/loai-san/{loaiSan}', [LoaiSanController::class, 'destroy'])->name('loai-san.destroy');

        // Quản lý sân thể thao
        Route::get('/san', [SanQuanTriController::class, 'index'])->name('san.index');
        Route::get('/san/tao-moi', [SanQuanTriController::class, 'create'])->name('san.create');
        Route::post('/san', [SanQuanTriController::class, 'store'])->name('san.store');
        Route::get('/san/{san}/sua', [SanQuanTriController::class, 'edit'])->name('san.edit');
        Route::put('/san/{san}', [SanQuanTriController::class, 'update'])->name('san.update');
        Route::delete('/san/{san}', [SanQuanTriController::class, 'destroy'])->name('san.destroy');

        // Quản lý khung giờ, bảng giá, khóa bảo trì
        Route::get('/khung-gio', [KhungGioBangGiaController::class, 'khungGioIndex'])->name('khung-gio.index');
        Route::post('/khung-gio', [KhungGioBangGiaController::class, 'khungGioStore'])->name('khung-gio.store');
        Route::put('/khung-gio/{khungGio}', [KhungGioBangGiaController::class, 'khungGioUpdate'])->name('khung-gio.update');

        Route::get('/bang-gia', [KhungGioBangGiaController::class, 'bangGiaIndex'])->name('bang-gia.index');
        Route::post('/bang-gia', [KhungGioBangGiaController::class, 'bangGiaStoreOrUpdate'])->name('bang-gia.save');

        Route::get('/khoa-san', [KhungGioBangGiaController::class, 'khoaSanIndex'])->name('khoa-san.index');
        Route::post('/khoa-san', [KhungGioBangGiaController::class, 'khoaSanStore'])->name('khoa-san.store');
        Route::post('/khoa-san/{khoaSan}/mo', [KhungGioBangGiaController::class, 'khoaSanUnlock'])->name('khoa-san.unlock');

        // Quản lý tài khoản, vắng mặt, đơn đặt, hoàn cọc, đánh giá
        Route::get('/nguoi-dung', [NguoiDungQuanTriController::class, 'usersIndex'])->name('nguoi-dung.index');
        Route::post('/nguoi-dung/nhan-vien', [NguoiDungQuanTriController::class, 'storeStaff'])->name('nguoi-dung.store-staff');
        Route::post('/nguoi-dung/{nguoiDung}/trang-thai', [NguoiDungQuanTriController::class, 'updateStatus'])->name('nguoi-dung.status');
        Route::post('/vang-mat/{lichSuVangMat}/mien', [NguoiDungQuanTriController::class, 'waiveNoShow'])->name('vang-mat.waive');

        Route::get('/dat-san', [NguoiDungQuanTriController::class, 'bookingsIndex'])->name('dat-san.index');
        Route::post('/hoan-coc/{hoanCoc}', [NguoiDungQuanTriController::class, 'processRefund'])->name('hoan-coc.process');

        Route::get('/danh-gia', [NguoiDungQuanTriController::class, 'reviewsIndex'])->name('danh-gia.index');
        Route::post('/danh-gia/{danhGia}/duyet', [NguoiDungQuanTriController::class, 'toggleReview'])->name('danh-gia.toggle');
    });
