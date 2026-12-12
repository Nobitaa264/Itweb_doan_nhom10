@extends('layouts.app')

@section('title', 'Quản lý khung giờ - SportZone')

@section('content')
    <h1 class="sz-page-title">Quản lý khung giờ</h1>
    @include('admin._nav')

    <section class="sz-card">
        <h2 class="sz-section-title">Thêm khung giờ mới</h2>
        <form method="post" action="{{ route('admin.khung-gio.store') }}" class="sz-form-grid sz-form-grid-4">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <div class="sz-field">
                <label for="kg_ma">Mã khung</label>
                <input class="sz-input" type="text" id="kg_ma" name="ma" placeholder="KG_22_23" required>
            </div>
            <div class="sz-field">
                <label for="kg_ten">Tên hiển thị</label>
                <input class="sz-input" type="text" id="kg_ten" name="ten" placeholder="22:00 - 23:00" required>
            </div>
            <div class="sz-field">
                <label for="kg_bd">Giờ bắt đầu</label>
                <input class="sz-input" type="time" id="kg_bd" name="gio_bat_dau" required>
            </div>
            <div class="sz-field">
                <label for="kg_kt">Giờ kết thúc</label>
                <input class="sz-input" type="time" id="kg_kt" name="gio_ket_thuc" required>
            </div>
            <div class="sz-field">
                <label for="kg_tt">Thứ tự</label>
                <input class="sz-input" type="number" id="kg_tt" name="thu_tu" min="1" max="50" required>
            </div>
            <div class="sz-field">
                <label for="kg_vang">Giờ vàng</label>
                <input type="checkbox" id="kg_vang" name="la_gio_vang" value="1">
            </div>
            <div class="sz-field">
                <span class="sz-field-spacer" aria-hidden="true">&nbsp;</span>
                <button id="kg_submit" class="sz-btn" type="submit">Thêm khung giờ</button>
            </div>
        </form>
    </section>

    <section class="sz-card sz-table-wrap">
        <table class="sz-table">
            <thead>
                <tr>
                    <th>Thứ tự</th>
                    <th>Mã</th>
                    <th>Khung giờ</th>
                    <th>Loại giờ &amp; Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                @foreach($khungGios as $kg)
                    <tr>
                        <td>{{ $kg->thu_tu }}</td>
                        <td><strong>{{ $kg->ma }}</strong></td>
                        <td>{{ substr($kg->gio_bat_dau, 0, 5) }} - {{ substr($kg->gio_ket_thuc, 0, 5) }}</td>
                        <td>
                            <form method="post" action="{{ route('admin.khung-gio.update', $kg) }}" class="sz-form-grid sz-form-grid-4">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                @method('PUT')
                                <input class="sz-input" type="text" name="ten" value="{{ $kg->ten }}" aria-label="Tên khung {{ $kg->id }}" required>
                                <label><input type="checkbox" name="la_gio_vang" value="1" {{ $kg->la_gio_vang ? 'checked' : '' }}> Giờ vàng</label>
                                <label><input type="checkbox" name="trang_thai" value="1" {{ $kg->trang_thai ? 'checked' : '' }}> Hoạt động</label>
                                <button class="sz-btn sz-btn-sm" type="submit">Cập nhật</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
