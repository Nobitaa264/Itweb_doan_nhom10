@extends('layouts.app')

@section('title', 'Quản lý bảng giá - SportZone')

@section('content')
    <h1 class="sz-page-title">Quản lý bảng giá theo loại sân, khung giờ &amp; nhóm ngày</h1>
    @include('admin._nav')

    <section class="sz-card">
        <div class="sz-tags">
            @foreach($loaiSans as $ls)
                <a class="sz-btn sz-btn-sm {{ $ls->id === $loaiSanId ? '' : 'sz-btn-secondary' }}" href="{{ route('admin.bang-gia.index', ['loai_san' => $ls->id]) }}">
                    {{ $ls->ten }}
                </a>
            @endforeach
        </div>
    </section>

    <section class="sz-card">
        <h2 class="sz-section-title">Cập nhật nhanh đơn giá</h2>
        <form method="post" action="{{ route('admin.bang-gia.save') }}" class="sz-form-grid sz-form-grid-4">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="hidden" name="loai_san_id" value="{{ $loaiSanId }}">
            <div class="sz-field">
                <label for="bg_kg">Khung giờ</label>
                <select class="sz-select" id="bg_kg" name="khung_gio_id" required>
                    @foreach($khungGios as $kg)
                        <option value="{{ $kg->id }}">{{ $kg->ten }} {{ $kg->la_gio_vang ? '(Giờ vàng)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sz-field">
                <label for="bg_nhom">Nhóm ngày</label>
                <select class="sz-select" id="bg_nhom" name="nhom_ngay" required>
                    <option value="ngay_thuong">Ngày thường (T2–T6)</option>
                    <option value="cuoi_tuan">Cuối tuần (T7–CN)</option>
                </select>
            </div>
            <div class="sz-field">
                <label for="bg_gia">Đơn giá (VNĐ)</label>
                <input class="sz-input" type="number" id="bg_gia" name="don_gia" min="10000" step="1000" required>
            </div>
            <div class="sz-field">
                <span class="sz-field-spacer" aria-hidden="true">&nbsp;</span>
                <button id="bg_save" class="sz-btn" type="submit">Lưu bảng giá</button>
            </div>
        </form>
    </section>

    <section class="sz-card sz-table-wrap">
        <table class="sz-table">
            <thead>
                <tr>
                    <th>Khung giờ</th>
                    <th>Nhóm ngày</th>
                    <th>Đơn giá hiện tại</th>
                    <th>Ghi chú</th>
                </tr>
            </thead>
            <tbody>
                @foreach($bangGias as $bg)
                    <tr>
                        <td>{{ $bg->khungGio->ten }} @if($bg->khungGio->la_gio_vang) <span class="sz-badge sz-badge-warn">Giờ vàng</span> @endif</td>
                        <td>{{ $bg->nhom_ngay === 'cuoi_tuan' ? 'Cuối tuần (T7–CN)' : 'Ngày thường (T2–T6)' }}</td>
                        <td><strong>{{ number_format((float) $bg->don_gia, 0, ',', '.') }} ₫</strong></td>
                        <td>{{ $bg->ghi_chu }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
