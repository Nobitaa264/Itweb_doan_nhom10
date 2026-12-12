@extends('layouts.app')

@section('title', 'Tài khoản & Đổi mật khẩu - SportZone')

@section('content')
    <div class="sz-grid sz-grid-2">
        <section class="sz-card">
            <h1 class="sz-page-title">Thông tin tài khoản</h1>
            <p><strong>Họ tên:</strong> {{ $user->ho_ten }}</p>
            <p><strong>Tên đăng nhập:</strong> {{ $user->ten_dang_nhap }}</p>
            <p><strong>Email:</strong> {{ $user->email }}</p>
            <p><strong>Số điện thoại:</strong> {{ $user->so_dien_thoai ?: 'Chưa cập nhật' }}</p>
            <p><strong>Vai trò:</strong> {{ $user->vai_tro }}</p>
            <p><strong>Trạng thái tài khoản:</strong> {{ $user->trang_thai }}</p>
            <p><strong>Số lần vắng mặt hiệu lực:</strong> {{ $soLanVang }} / {{ config('sportzone.max_no_show_before_restrict', 3) }}</p>
        </section>

        <section class="sz-card">
            <h2 class="sz-section-title">Đổi mật khẩu</h2>
            <form method="post" action="{{ route('password.update') }}">
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <div class="sz-field">
                    <label for="mat_khau_hien_tai">Mật khẩu hiện tại</label>
                    <input class="sz-input" type="password" id="mat_khau_hien_tai" name="mat_khau_hien_tai" required>
                </div>
                <div class="sz-field">
                    <label for="mat_khau_moi">Mật khẩu mới (tối thiểu 8 ký tự)</label>
                    <input class="sz-input" type="password" id="mat_khau_moi" name="mat_khau_moi" minlength="8" required>
                </div>
                <div class="sz-field">
                    <label for="mat_khau_moi_confirmation">Xác nhận mật khẩu mới</label>
                    <input class="sz-input" type="password" id="mat_khau_moi_confirmation" name="mat_khau_moi_confirmation" minlength="8" required>
                </div>
                <button class="sz-btn" type="submit">Cập nhật mật khẩu</button>
            </form>
        </section>
    </div>
@endsection
