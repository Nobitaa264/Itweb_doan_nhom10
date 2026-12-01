<nav class="sz-admin-tabs" aria-label="Menu quản trị">
    <a class="sz-btn sz-btn-sm {{ request()->routeIs('admin.dashboard') ? '' : 'sz-btn-secondary' }}" href="{{ route('admin.dashboard') }}">Thống kê</a>
    <a class="sz-btn sz-btn-sm {{ request()->routeIs('admin.loai-san.*') ? '' : 'sz-btn-secondary' }}" href="{{ route('admin.loai-san.index') }}">Loại sân</a>
    <a class="sz-btn sz-btn-sm {{ request()->routeIs('admin.san.*') ? '' : 'sz-btn-secondary' }}" href="{{ route('admin.san.index') }}">Sân</a>
    <a class="sz-btn sz-btn-sm {{ request()->routeIs('admin.khung-gio.*') ? '' : 'sz-btn-secondary' }}" href="{{ route('admin.khung-gio.index') }}">Khung giờ</a>
    <a class="sz-btn sz-btn-sm {{ request()->routeIs('admin.bang-gia.*') ? '' : 'sz-btn-secondary' }}" href="{{ route('admin.bang-gia.index') }}">Bảng giá</a>
    <a class="sz-btn sz-btn-sm {{ request()->routeIs('admin.khoa-san.*') ? '' : 'sz-btn-secondary' }}" href="{{ route('admin.khoa-san.index') }}">Khóa bảo trì</a>
    <a class="sz-btn sz-btn-sm {{ request()->routeIs('admin.dat-san.*') ? '' : 'sz-btn-secondary' }}" href="{{ route('admin.dat-san.index') }}">Đơn đặt &amp; Hoàn cọc</a>
    <a class="sz-btn sz-btn-sm {{ request()->routeIs('admin.nguoi-dung.*') ? '' : 'sz-btn-secondary' }}" href="{{ route('admin.nguoi-dung.index') }}">Tài khoản &amp; Vắng mặt</a>
    <a class="sz-btn sz-btn-sm {{ request()->routeIs('admin.danh-gia.*') ? '' : 'sz-btn-secondary' }}" href="{{ route('admin.danh-gia.index') }}">Đánh giá</a>
</nav>
