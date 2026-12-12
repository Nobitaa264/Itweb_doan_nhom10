@extends('layouts.app')

@section('title', 'Quản lý loại sân - SportZone')

@section('content')
    <h1 class="sz-page-title">Quản lý loại sân</h1>
    @include('admin._nav')

    <section class="sz-card">
        <h2 class="sz-section-title">Thêm loại sân mới</h2>
        <form method="post" action="{{ route('admin.loai-san.store') }}" class="sz-form-grid sz-form-grid-4">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <div class="sz-field">
                <label for="ls_ma">Mã loại</label>
                <input class="sz-input" type="text" id="ls_ma" name="ma" value="{{ old('ma') }}" required placeholder="VD: TENNIS">
            </div>
            <div class="sz-field">
                <label for="ls_ten">Tên loại sân</label>
                <input class="sz-input" type="text" id="ls_ten" name="ten" value="{{ old('ten') }}" required>
            </div>
            <div class="sz-field">
                <label for="ls_mota">Mô tả</label>
                <input class="sz-input" type="text" id="ls_mota" name="mo_ta" value="{{ old('mo_ta') }}">
            </div>
            <div class="sz-field">
                <span class="sz-field-spacer" aria-hidden="true">&nbsp;</span>
                <button id="ls_add" class="sz-btn" type="submit">Thêm loại sân</button>
            </div>
        </form>
    </section>

    <section class="sz-card sz-table-wrap">
        <h2 class="sz-section-title">Danh sách loại sân</h2>
        <table class="sz-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Mã</th>
                    <th>Tên loại sân</th>
                    <th>Số sân</th>
                    <th>Cập nhật</th>
                    <th>Xóa</th>
                </tr>
            </thead>
            <tbody>
                @foreach($loaiSans as $ls)
                    <tr>
                        <td>{{ $ls->id }}</td>
                        <td><strong>{{ $ls->ma }}</strong></td>
                        <td>{{ $ls->ten }}</td>
                        <td>{{ $ls->sans_count }}</td>
                        <td>
                            <form method="post" action="{{ route('admin.loai-san.update', $ls) }}" class="sz-form-grid sz-form-grid-2">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                @method('PUT')
                                <input class="sz-input" type="text" name="ma" value="{{ $ls->ma }}" aria-label="Mã loại {{ $ls->id }}" required>
                                <input class="sz-input" type="text" name="ten" value="{{ $ls->ten }}" aria-label="Tên loại {{ $ls->id }}" required>
                                <input class="sz-input" type="text" name="mo_ta" value="{{ $ls->mo_ta }}" aria-label="Mô tả {{ $ls->id }}">
                                <label>
                                    <input type="checkbox" name="trang_thai" value="1" {{ $ls->trang_thai ? 'checked' : '' }}>
                                    Hoạt động
                                </label>
                                <button class="sz-btn sz-btn-sm" type="submit">Lưu</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="{{ route('admin.loai-san.destroy', $ls) }}" data-confirm="Xóa loại sân {{ $ls->ten }}?">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                @method('DELETE')
                                <button class="sz-btn sz-btn-sm sz-btn-danger" type="submit">Xóa</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="sz-pagination">{{ $loaiSans->links() }}</div>
    </section>
@endsection
