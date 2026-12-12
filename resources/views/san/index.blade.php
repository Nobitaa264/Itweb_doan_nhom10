@extends('layouts.app')

@section('title', 'Danh sách sân thể thao - SportZone')

@section('content')
    <h1 class="sz-page-title">Danh sách sân thể thao ({{ $sans->total() }} sân)</h1>

    <section class="sz-card" aria-labelledby="bo-loc-san">
        <h2 id="bo-loc-san" class="sz-section-title">Tìm kiếm và lọc sân</h2>
        <form method="get" action="{{ route('courts.index') }}" class="sz-form-grid sz-form-grid-4">
            <div class="sz-field">
                <label for="q">Từ khóa (có dấu / không dấu)</label>
                <input class="sz-input" type="search" id="q" name="q" value="{{ $tuKhoa }}" placeholder="Tên sân, mã sân, loại sân...">
            </div>

            <div class="sz-field">
                <label for="loai_san">Loại sân</label>
                <select class="sz-select" id="loai_san" name="loai_san">
                    <option value="">Tất cả</option>
                    @foreach($loaiSans as $ls)
                        <option value="{{ $ls->id }}" {{ (string) $loaiSanId === (string) $ls->id ? 'selected' : '' }}>
                            {{ $ls->ten }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sz-field">
                <label for="khu_vuc">Khu vực</label>
                <select class="sz-select" id="khu_vuc" name="khu_vuc">
                    <option value="">Tất cả khu vực</option>
                    @foreach($khuVucs as $kv)
                        <option value="{{ $kv }}" {{ $khuVuc === $kv ? 'selected' : '' }}>{{ $kv }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sz-field">
                <label for="sap_xep">Sắp xếp</label>
                <select class="sz-select" id="sap_xep" name="sap_xep">
                    <option value="mac-dinh" {{ $sapXep === 'mac-dinh' ? 'selected' : '' }}>Mã sân (Mặc định)</option>
                    <option value="ten-a-z" {{ $sapXep === 'ten-a-z' ? 'selected' : '' }}>Tên A → Z</option>
                    <option value="ten-z-a" {{ $sapXep === 'ten-z-a' ? 'selected' : '' }}>Tên Z → A</option>
                    <option value="suc-chua-giam" {{ $sapXep === 'suc-chua-giam' ? 'selected' : '' }}>Sức chứa giảm dần</option>
                    <option value="danh-gia-cao" {{ $sapXep === 'danh-gia-cao' ? 'selected' : '' }}>Đánh giá cao nhất</option>
                </select>
            </div>

            <div class="sz-field">
                <label for="trang_thai">Trạng thái</label>
                <select class="sz-select" id="trang_thai" name="trang_thai">
                    <option value="">Tất cả</option>
                    <option value="hoat_dong" {{ $trangThai === 'hoat_dong' ? 'selected' : '' }}>Đang hoạt động</option>
                    <option value="bao_tri" {{ $trangThai === 'bao_tri' ? 'selected' : '' }}>Đang bảo trì</option>
                </select>
            </div>

            <div class="sz-field">
                <span class="sz-field-spacer" aria-hidden="true">&nbsp;</span>
                <button id="btn-loc" class="sz-btn" type="submit">Áp dụng bộ lọc</button>
            </div>

            <div class="sz-field">
                <span class="sz-field-spacer" aria-hidden="true">&nbsp;</span>
                <a id="btn-xoa-loc" class="sz-btn sz-btn-secondary" href="{{ route('courts.index') }}">Đặt lại</a>
            </div>
        </form>
    </section>

    @if($sans->isEmpty())
        <div class="sz-card">
            <p>Không tìm thấy sân phù hợp với bộ lọc hiện tại.</p>
        </div>
    @else
        <div class="sz-grid sz-grid-3">
            @foreach($sans as $san)
                <article class="sz-court-card">
                    <img class="sz-court-img" src="{{ asset($san->hinh_anh) }}" alt="{{ $san->ten }}">
                    <div class="sz-court-body">
                        <div class="sz-tags">
                            <span class="sz-badge sz-badge-muted">{{ $san->ma_san }}</span>
                            <span class="sz-badge sz-badge-muted">{{ $san->loaiSan->ten }}</span>
                            @if($san->trang_thai === 'hoat_dong')
                                <span class="sz-badge sz-badge-success">Hoạt động</span>
                            @else
                                <span class="sz-badge sz-badge-danger">Bảo trì</span>
                            @endif
                        </div>
                        <h3>{{ $san->ten }}</h3>
                        <p class="sz-meta">{{ $san->khu_vuc }} · Sức chứa {{ $san->suc_chua }} người</p>
                        <p class="sz-price">Từ {{ number_format((float) ($giaThapNhatTheoLoai[$san->loai_san_id] ?? 0), 0, ',', '.') }} ₫ / giờ</p>
                        @if($san->danh_gias_count > 0)
                            <p class="sz-meta">★ {{ number_format((float) $san->danh_gias_avg_so_sao, 1) }} ({{ $san->danh_gias_count }} đánh giá)</p>
                        @endif
                        <div class="sz-card-footer">
                            <a class="sz-btn sz-btn-sm" href="{{ route('courts.show', $san) }}">Xem lịch trống &amp; Đặt sân</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="sz-pagination">
            {{ $sans->links() }}
        </div>
    @endif
@endsection
