<?php

namespace App\Http\Middleware;

use App\Models\NguoiDung;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user instanceof NguoiDung) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['loi' => 'Vui lòng đăng nhập để tiếp tục.'], 401);
            }

            return redirect()->route('login')
                ->with('flash_error', 'Vui lòng đăng nhập để tiếp tục.');
        }

        if ($user->trang_thai === NguoiDung::TRANG_THAI_BI_KHOA) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['loi' => 'Tài khoản của bạn đã bị khóa.'], 403);
            }

            return redirect()->route('login')
                ->with('flash_error', 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.');
        }

        if ($roles !== [] && !in_array($user->vai_tro, $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['loi' => 'Bạn không có quyền thực hiện thao tác này.'], 403);
            }

            abort(403, 'Bạn không có quyền truy cập chức năng này.');
        }

        return $next($request);
    }
}
