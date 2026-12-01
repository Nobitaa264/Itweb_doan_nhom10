<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SportZone - Hệ thống quản lý và đặt sân thể thao theo khung giờ (Bóng đá mini, Cầu lông, Pickleball).">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SportZone - Đặt sân thể thao theo khung giờ')</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="{{ asset('css/sportzone.css') }}">
    @stack('styles')
</head>
<body>
<a class="skip-link" href="#noi-dung-chinh">Chuyển đến nội dung chính</a>

<header class="sz-header">
    <div class="sz-container sz-header-inner">
        <a class="sz-brand" href="{{ route('home') }}">
            <span class="sz-brand-badge">SZ</span>
            <span>SportZone</span>
        </a>

        <button
            type="button"
            class="sz-nav-toggle"
            id="sz-nav-toggle"
            aria-expanded="false"
            aria-controls="sz-main-nav"
        >
            Menu
        </button>

        <nav class="sz-nav" id="sz-main-nav" aria-label="Điều hướng chính">
            <ul class="sz-nav-list">
                <li>
                    <a class="sz-nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}">
                        Trang chủ
                    </a>
                </li>
                <li>
                    <a class="sz-nav-link {{ request()->routeIs('courts.*') ? 'is-active' : '' }}" href="{{ route('courts.index') }}">
                        Danh sách sân
                    </a>
                </li>

                @auth
                    <li>
                        <a class="sz-nav-link {{ request()->routeIs('bookings.*') ? 'is-active' : '' }}" href="{{ route('bookings.index') }}">
                            Đơn đặt của tôi
                        </a>
                    </li>

                    @if(auth()->user()->laNhanVienHoacQuanTri())
                        <li>
                            <a class="sz-nav-link {{ request()->routeIs('staff.*') ? 'is-active' : '' }}" href="{{ route('staff.bookings.index') }}">
                                Điều phối sân
                            </a>
                        </li>
                    @endif

                    @if(auth()->user()->laQuanTri())
                        <li>
                            <a class="sz-nav-link {{ request()->routeIs('admin.*') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}">
                                Quản trị
                            </a>
                        </li>
                    @endif

                    <li>
                        <a class="sz-nav-link {{ request()->routeIs('password.*') ? 'is-active' : '' }}" href="{{ route('password.edit') }}">
                            Tài khoản ({{ auth()->user()->ten_dang_nhap }})
                        </a>
                    </li>

                    <li>
                        <form method="post" action="{{ route('logout') }}" class="sz-inline-form">
                            @csrf
                            <button type="submit" class="sz-btn-nav-logout">Đăng xuất</button>
                        </form>
                    </li>
                @else
                    <li>
                        <a class="sz-nav-link {{ request()->routeIs('login') ? 'is-active' : '' }}" href="{{ route('login') }}">
                            Đăng nhập
                        </a>
                    </li>
                    <li>
                        <a class="sz-nav-link {{ request()->routeIs('register') ? 'is-active' : '' }}" href="{{ route('register') }}">
                            Đăng ký
                        </a>
                    </li>
                @endauth
            </ul>
        </nav>
    </div>
</header>

<main id="noi-dung-chinh" class="sz-main">
    <div class="sz-container">
        @if(session('flash_success'))
            <div class="sz-alert sz-alert-success" role="status" aria-live="polite">
                {{ session('flash_success') }}
            </div>
        @endif

        @if(session('flash_error'))
            <div class="sz-alert sz-alert-error" role="alert">
                {{ session('flash_error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="sz-alert sz-alert-error" role="alert">
                <strong>Vui lòng kiểm tra lại thông tin:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>
</main>

<footer class="sz-footer">
    <div class="sz-container sz-footer-inner">
        <div>
            <strong>SportZone</strong> — Hệ thống đặt sân thể thao trực tuyến (Bóng đá mini, Cầu lông, Pickleball).
        </div>
        <div>
            Múi giờ hệ thống: Asia/Ho_Chi_Minh · Quy định đặt cọc: {{ (int) round(config('sportzone.deposit_rate', 0.5) * 100) }}% · Hủy trước 24h hoàn cọc.
        </div>
    </div>
</footer>

<script src="{{ asset('js/app.js') }}" defer></script>
@stack('scripts')
</body>
</html>
