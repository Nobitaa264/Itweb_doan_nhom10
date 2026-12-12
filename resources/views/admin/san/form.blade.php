@extends('layouts.app')

@section('title', ($isEdit ? 'Cập nhật sân ' . $san->ma_san : 'Thêm sân mới') . ' - SportZone')

@section('content')
    <h1 class="sz-page-title">{{ $isEdit ? 'Cập nhật sân ' . $san->ma_san : 'Thêm sân mới' }}</h1>
    @include('admin._nav')

    <section class="sz-card">
        <form
            method="post"
            action="{{ $isEdit ? route('admin.san.update', $san) : route('admin.san.store') }}"
            enctype="multipart/form-data"
        >
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            @if($isEdit) @method('PUT') @endif

            <div class="sz-form-grid sz-form-grid-2">
                <div class="sz-field">
                    <label for="ma_san">Mã sân</label>
                    <input class="sz-input" type="text" id="ma_san" name="ma_san" value="{{ old('ma_san', $san->ma_san) }}" required>
                </div>
                <div class="sz-field">
                    <label for="loai_san_id">Loại sân</label>
                    <select class="sz-select" id="loai_san_id" name="loai_san_id" required>
                        @foreach($loaiSans as $ls)
                            <option value="{{ $ls->id }}" {{ (string) old('loai_san_id', $san->loai_san_id) === (string) $ls->id ? 'selected' : '' }}>
                                {{ $ls->ten }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="sz-field">
                    <label for="ten">Tên sân</label>
                    <input class="sz-input" type="text" id="ten" name="ten" value="{{ old('ten', $san->ten) }}" required>
                </div>
                <div class="sz-field">
                    <label for="khu_vuc">Khu vực</label>
                    <input class="sz-input" type="text" id="khu_vuc" name="khu_vuc" value="{{ old('khu_vuc', $san->khu_vuc) }}" required>
                </div>
                <div class="sz-field">
                    <label for="suc_chua">Sức chứa (người)</label>
                    <input class="sz-input" type="number" id="suc_chua" name="suc_chua" value="{{ old('suc_chua', $san->suc_chua) }}" min="2" max="30" required>
                </div>
                <div class="sz-field">
                    <label for="trang_thai">Trạng thái</label>
                    <select class="sz-select" id="trang_thai" name="trang_thai" required>
                        <option value="hoat_dong" {{ old('trang_thai', $san->trang_thai) === 'hoat_dong' ? 'selected' : '' }}>Hoạt động</option>
                        <option value="bao_tri" {{ old('trang_thai', $san->trang_thai) === 'bao_tri' ? 'selected' : '' }}>Bảo trì</option>
                        <option value="ngung_hoat_dong" {{ old('trang_thai', $san->trang_thai) === 'ngung_hoat_dong' ? 'selected' : '' }}>Ngừng hoạt động</option>
                    </select>
                </div>
            </div>

            <div class="sz-field">
                <label for="mo_ta">Mô tả chi tiết</label>
                <textarea class="sz-textarea" id="mo_ta" name="mo_ta" rows="3" required>{{ old('mo_ta', $san->mo_ta) }}</textarea>
            </div>

            <div class="sz-form-grid sz-form-grid-2">
                <div class="sz-field">
                    <label for="hinh_anh_file">Tải ảnh sân mới (JPG/PNG/WebP ≤ 2MB)</label>
                    <input class="sz-input" type="file" id="hinh_anh_file" name="hinh_anh_file" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="sz-field">
                    <label for="hinh_anh">Hoặc đường dẫn ảnh có sẵn</label>
                    <input class="sz-input" type="text" id="hinh_anh" name="hinh_anh" value="{{ old('hinh_anh', $san->hinh_anh) }}">
                </div>
            </div>

            <div class="sz-field">
                <span class="sz-field-label" id="nhan-tien-ich">Tiện ích sân</span>
                @php $selectedTi = old('tien_ich_ids', $san->tienIchs?->pluck('id')->all() ?? []); @endphp
                <div class="sz-tags" role="group" aria-labelledby="nhan-tien-ich">
                    @foreach($tienIchs as $ti)
                        <label>
                            <input type="checkbox" name="tien_ich_ids[]" value="{{ $ti->id }}" {{ in_array($ti->id, $selectedTi) ? 'checked' : '' }}>
                            {{ $ti->ten }}
                        </label>
                    @endforeach
                </div>
            </div>

            <button class="sz-btn" type="submit">{{ $isEdit ? 'Lưu thay đổi' : 'Tạo sân mới' }}</button>
            <a class="sz-btn sz-btn-secondary" href="{{ route('admin.san.index') }}">Quay lại</a>
        </form>
    </section>
@endsection
