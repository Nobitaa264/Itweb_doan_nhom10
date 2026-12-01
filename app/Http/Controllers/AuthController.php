<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\NguoiDung;
use App\Services\NhatKyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $loginInput = trim((string) $request->validated('ten_dang_nhap'));
        $password = (string) $request->validated('mat_khau');
        $ip = (string) $request->ip();

        $accountKey = 'login:u:' . hash('sha256', mb_strtolower($loginInput, 'UTF-8'));
        $ipKey = 'login:ip:' . hash('sha256', $ip);

        if (RateLimiter::tooManyAttempts($accountKey, 5) || RateLimiter::tooManyAttempts($ipKey, 15)) {
            $seconds = max(
                RateLimiter::availableIn($accountKey),
                RateLimiter::availableIn($ipKey)
            );
            Log::warning('login_blocked', ['username_hash' => $accountKey, 'ip' => $ip]);
            NhatKyService::ghi(null, 'login_blocked', 'nguoi_dung', null, ['tai_khoan' => mb_substr($loginInput, 0, 50)], $request);

            return back()
                ->withInput($request->only('ten_dang_nhap'))
                ->withErrors(['ten_dang_nhap' => "Bạn đã thử đăng nhập sai quá nhiều lần. Vui lòng thử lại sau {$seconds} giây."]);
        }

        $user = NguoiDung::where('ten_dang_nhap', $loginInput)
            ->orWhere('email', $loginInput)
            ->first();

        // Luôn gọi Hash::check để hạn chế timing attack khi tài khoản không tồn tại
        $dummyHash = '$2y$10$UrmUvJLJFIWJKarMqkjrX.hSgmmdrdxtZ01/qusZ5/izj13b8yKfK';
        $passwordValid = Hash::check($password, $user?->mat_khau ?? $dummyHash) && $user !== null;

        if (!$passwordValid) {
            RateLimiter::hit($accountKey, 900);
            RateLimiter::hit($ipKey, 900);
            Log::warning('login_failed', ['tai_khoan' => mb_substr($loginInput, 0, 50), 'ip' => $ip]);
            NhatKyService::ghi($user?->id, 'login_failed', 'nguoi_dung', $user?->id, ['tai_khoan' => mb_substr($loginInput, 0, 50)], $request);

            return back()
                ->withInput($request->only('ten_dang_nhap'))
                ->withErrors(['ten_dang_nhap' => 'Tên đăng nhập hoặc mật khẩu không chính xác.']);
        }

        if ($user->trang_thai === NguoiDung::TRANG_THAI_BI_KHOA) {
            NhatKyService::ghi($user->id, 'login_locked_account', 'nguoi_dung', $user->id, [], $request);

            return back()
                ->withInput($request->only('ten_dang_nhap'))
                ->withErrors(['ten_dang_nhap' => 'Tài khoản của bạn đang bị khóa. Vui lòng liên hệ quản trị viên.']);
        }

        RateLimiter::clear($accountKey);

        Auth::login($user);
        $request->session()->regenerate();
        NhatKyService::ghi($user->id, 'login_success', 'nguoi_dung', $user->id, [], $request);

        if ($user->laQuanTri()) {
            return redirect()->intended(route('admin.dashboard'))->with('flash_success', 'Đăng nhập quản trị thành công.');
        }

        if ($user->laNhanVien()) {
            return redirect()->intended(route('staff.bookings.index'))->with('flash_success', 'Đăng nhập nhân viên thành công.');
        }

        return redirect()->intended(route('home'))->with('flash_success', 'Đăng nhập thành công.');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = NguoiDung::create([
            'ho_ten' => trim($data['ho_ten']),
            'ten_dang_nhap' => trim($data['ten_dang_nhap']),
            'email' => trim($data['email']),
            'so_dien_thoai' => trim($data['so_dien_thoai']),
            'mat_khau' => $data['mat_khau'],
            'vai_tro' => NguoiDung::VAI_TRO_KHACH_HANG,
            'trang_thai' => NguoiDung::TRANG_THAI_HOAT_DONG,
        ]);

        NhatKyService::ghi($user->id, 'register', 'nguoi_dung', $user->id, [], $request);

        return redirect()->route('login')
            ->with('flash_success', 'Đăng ký tài khoản thành công. Vui lòng đăng nhập.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = $request->user()?->id;
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($userId !== null) {
            NhatKyService::ghi($userId, 'logout', 'nguoi_dung', $userId, [], $request);
        }

        return redirect()->route('home')->with('flash_success', 'Bạn đã đăng xuất.');
    }

    public function showChangePassword(Request $request): View
    {
        $user = $request->user();
        $soLanVang = $user->soLanVangHieuLuc();

        return view('auth.change-password', [
            'user' => $user,
            'soLanVang' => $soLanVang,
        ]);
    }

    public function changePassword(ChangePasswordRequest $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = $request->user();
        $data = $request->validated();

        if (!Hash::check($data['mat_khau_hien_tai'], $user->mat_khau)) {
            return back()->withErrors(['mat_khau_hien_tai' => 'Mật khẩu hiện tại không đúng.']);
        }

        $user->update([
            'mat_khau' => $data['mat_khau_moi'],
        ]);

        $request->session()->regenerate();
        NhatKyService::ghi($user->id, 'change_password', 'nguoi_dung', $user->id, [], $request);

        return redirect()->route('password.edit')
            ->with('flash_success', 'Đổi mật khẩu thành công.');
    }
}
