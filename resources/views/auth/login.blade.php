@extends('layouts.app')

@section('title', 'Đăng nhập - SportZone')

@section('content')
    <div class="sz-auth-box sz-card">
        <h1 class="sz-page-title">Đăng nhập SportZone</h1>
        <form method="post" action="{{ route('login.post') }}">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <div class="sz-field">
                <label for="ten_dang_nhap">Tên đăng nhập hoặc Email</label>
                <input
                    class="sz-input"
                    type="text"
                    id="ten_dang_nhap"
                    name="ten_dang_nhap"
                    value="{{ old('ten_dang_nhap') }}"
                    autocomplete="username"
                    required
                >
            </div>
            <div class="sz-field">
                <label for="mat_khau">Mật khẩu</label>
                <input
                    class="sz-input"
                    type="password"
                    id="mat_khau"
                    name="mat_khau"
                    autocomplete="current-password"
                    required
                >
            </div>
            <button class="sz-btn" type="submit">Đăng nhập</button>
        </form>
        <p class="sz-meta">
            Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký ngay</a>
        </p>
    </div>
@endsection
