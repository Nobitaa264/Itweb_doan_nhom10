@extends('layouts.app')

@section('title', 'Khóa sân bảo trì - SportZone')

@section('content')
    <h1 class="sz-page-title">Quản lý khóa sân bảo trì</h1>
    @include('admin._nav')

    <section class="sz-card">
        <h2 class="sz-section-title">Tạo lịch khóa bảo trì</h2>
        <form method="post" action="{{ route('admin.khoa-san.store') }}" class="sz-form-grid sz-form-grid-4">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <div class="sz-field">
                <label for="ks_san">Sân</label>
                <select class="sz-select" id="ks_san" name="san_id" required>
                    @foreach($sans as $san)
                        <option value="{{ $san->id }}">{{ $san->ma_san }} — {{ $san->ten }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sz-field">
                <label for="ks_ngay">Ngày bảo trì</label>
                <input class="sz-input" type="date" id="ks_ngay" name="ngay" required>
            </div>
            <div class="sz-field">
                <label for="ks_kg">Khung giờ (để trống = cả ngày)</label>
                <select class="sz-select" id="ks_kg" name="khung_gio_id">
                    <option value="">Khóa cả ngày</option>
                    @foreach($khungGios as $kg)
                        <option value="{{ $kg->id }}">{{ $kg->ten }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sz-field">
                <label for="ks_ly_do">Lý do bảo trì</label>
                <input class="sz-input" type="text" id="ks_ly_do" name="ly_do" required minlength="3">
            </div>
            <div class="sz-field">
                <button class="sz-btn" type="submit">Khóa lịch sân</button>
            </div>
        </form>
    </section>

    <section class="sz-card sz-table-wrap">
        <table class="sz-table">
            <thead>
                <tr>
                    <th>Sân</th>
                    <th>Ngày</th>
                    <th>Khung giờ</th>
                    <th>Lý do</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @foreach($khoaSans as $ks)
                    <tr>
                        <td>{{ $ks->san->ma_san }} — {{ $ks->san->ten }}</td>
                        <td>{{ $ks->ngay->format('d/m/Y') }}</td>
                        <td>{{ $ks->khungGio?->ten ?? 'Cả ngày' }}</td>
                        <td>{{ $ks->ly_do }}</td>
                        <td>
                            <span class="sz-badge {{ $ks->trang_thai === 'dang_khoa' ? 'sz-badge-danger' : 'sz-badge-muted' }}">
                                {{ $ks->trang_thai === 'dang_khoa' ? 'Đang khóa' : 'Đã mở' }}
                            </span>
                        </td>
                        <td>
                            @if($ks->trang_thai === 'dang_khoa')
                                <form method="post" action="{{ route('admin.khoa-san.unlock', $ks) }}">
                                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                    <button class="sz-btn sz-btn-sm sz-btn-secondary" type="submit">Mở khóa</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="sz-pagination">{{ $khoaSans->links() }}</div>
    </section>
@endsection
