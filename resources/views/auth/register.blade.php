@extends('layouts.app')

@section('title', 'Đăng ký tài khoản - SportZone')

@section('content')
    <div class="sz-auth-box sz-card">
        <h1 class="sz-page-title">Đăng ký tài khoản SportZone</h1>
        <form id="form-register" method="post" action="{{ route('register.post') }}">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <div class="sz-field">
                <label for="ho_ten">Họ và tên</label>
                <input class="sz-input" type="text" id="ho_ten" name="ho_ten" value="{{ old('ho_ten') }}" maxlength="100" required>
            </div>
            <div class="sz-field">
                <label for="ten_dang_nhap">Tên đăng nhập</label>
                <input class="sz-input" type="text" id="ten_dang_nhap" name="ten_dang_nhap" value="{{ old('ten_dang_nhap') }}" minlength="3" maxlength="50" required>
            </div>
            <div class="sz-field">
                <label for="email">Email</label>
                <input class="sz-input" type="email" id="email" name="email" value="{{ old('email') }}" maxlength="150" required>
            </div>
            <div class="sz-field">
                <label for="so_dien_thoai">Số điện thoại</label>
                <input class="sz-input" type="tel" id="so_dien_thoai" name="so_dien_thoai" value="{{ old('so_dien_thoai') }}" placeholder="09xxxxxxxx" required>
            </div>
            <div class="sz-field">
                <label for="mat_khau">Mật khẩu (tối thiểu 8 ký tự)</label>
                <input class="sz-input" type="password" id="mat_khau" name="mat_khau" minlength="8" required>
            </div>
            <div class="sz-field">
                <label for="mat_khau_confirmation">Xác nhận mật khẩu</label>
                <input class="sz-input" type="password" id="mat_khau_confirmation" name="mat_khau_confirmation" minlength="8" required>
            </div>
            <p id="client-register-error" class="sz-text-error sz-hidden" role="alert"></p>
            <button class="sz-btn" type="submit">Tạo tài khoản</button>
        </form>
        <p class="sz-meta">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></p>
    </div>
@endsection
