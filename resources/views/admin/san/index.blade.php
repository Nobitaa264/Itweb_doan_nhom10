@extends('layouts.app')

@section('title', 'Quản lý sân thể thao - SportZone')

@section('content')
    <h1 class="sz-page-title">Quản lý sân thể thao</h1>
    @include('admin._nav')

    <section class="sz-card">
        <div class="sz-hero-actions">
            <a class="sz-btn" href="{{ route('admin.san.create') }}">+ Thêm sân mới</a>
        </div>
        <form method="get" action="{{ route('admin.san.index') }}" class="sz-form-grid sz-form-grid-4 sz-section-gap">
            <div class="sz-field">
                <label for="admin_san_q">Tìm mã hoặc tên sân</label>
                <input class="sz-input" type="search" id="admin_san_q" name="q" value="{{ $q }}">
            </div>
            <div class="sz-field">
                <label for="admin_san_loai">Loại sân</label>
                <select class="sz-select" id="admin_san_loai" name="loai_san">
                    <option value="">Tất cả</option>
                    @foreach($loaiSans as $ls)
                        <option value="{{ $ls->id }}" {{ (string) $loaiSanId === (string) $ls->id ? 'selected' : '' }}>{{ $ls->ten }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sz-field">
                <span class="sz-field-spacer" aria-hidden="true">&nbsp;</span>
                <button id="admin_san_loc" class="sz-btn" type="submit">Lọc</button>
            </div>
        </form>
    </section>

    <section class="sz-card sz-table-wrap">
        <table class="sz-table">
            <thead>
                <tr>
                    <th>Mã sân</th>
                    <th>Tên sân</th>
                    <th>Loại sân</th>
                    <th>Khu vực</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sans as $san)
                    <tr>
                        <td><strong>{{ $san->ma_san }}</strong></td>
                        <td>{{ $san->ten }}</td>
                        <td>{{ $san->loaiSan->ten }}</td>
                        <td>{{ $san->khu_vuc }}</td>
                        <td>
                            <span class="sz-badge {{ $san->trang_thai === 'hoat_dong' ? 'sz-badge-success' : 'sz-badge-danger' }}">
                                {{ $san->trang_thai }}
                            </span>
                        </td>
                        <td>
                            <a class="sz-btn sz-btn-sm sz-btn-secondary" href="{{ route('courts.show', $san) }}">Xem</a>
                            <a class="sz-btn sz-btn-sm" href="{{ route('admin.san.edit', $san) }}">Sửa</a>
                            <form method="post" action="{{ route('admin.san.destroy', $san) }}" class="sz-inline-form" data-confirm="Bạn chắc chắn muốn xóa sân {{ $san->ma_san }}?">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                @method('DELETE')
                                <button class="sz-btn sz-btn-sm sz-btn-danger" type="submit">Xóa</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="sz-pagination">{{ $sans->links() }}</div>
    </section>
@endsection
