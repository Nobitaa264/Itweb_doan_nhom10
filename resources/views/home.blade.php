@extends('layouts.app')

@section('title', 'SportZone - Đặt sân thể thao theo khung giờ')

@section('content')
    <section class="sz-hero">
        <h1>Đặt sân thể thao trực tuyến nhanh chóng, minh bạch theo khung giờ</h1>
        <p>
            SportZone cung cấp {{ $tongSan }} sân thể thao chất lượng cao (Bóng đá mini, Cầu lông, Pickleball)
            với {{ $tongKhungGio }} khung giờ linh hoạt từ 06:00 đến 22:00. Lịch trống cập nhật tức thời, chống đặt trùng tuyệt đối và hỗ trợ đặt cọc 50% qua VNPay.
        </p>
        <div class="sz-hero-actions">
            <a class="sz-btn" href="{{ route('courts.index') }}">Xem lịch &amp; Đặt sân ngay</a>
            @guest
                <a class="sz-btn sz-btn-secondary" href="{{ route('register') }}">Đăng ký thành viên</a>
            @endguest
        </div>
    </section>

    <section class="sz-card" aria-labelledby="tieu-de-tim-nhanh">
        <h2 id="tieu-de-tim-nhanh" class="sz-section-title">Tìm sân nhanh</h2>
        <form method="get" action="{{ route('courts.index') }}" class="sz-form-grid sz-form-grid-4">
            <div class="sz-field">
                <label for="home_q">Từ khóa (có dấu hoặc không dấu)</label>
                <input class="sz-input" type="search" id="home_q" name="q" placeholder="VD: bong da, cau long, BD01...">
            </div>
            <div class="sz-field">
                <label for="home_loai">Loại sân</label>
                <select class="sz-select" id="home_loai" name="loai_san">
                    <option value="">Tất cả loại sân</option>
                    @foreach($loaiSans as $ls)
                        <option value="{{ $ls->id }}">{{ $ls->ten }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sz-field">
                <label for="home_tt">Tình trạng</label>
                <select class="sz-select" id="home_tt" name="trang_thai">
                    <option value="">Tất cả</option>
                    <option value="hoat_dong">Đang hoạt động</option>
                    <option value="bao_tri">Đang bảo trì</option>
                </select>
            </div>
            <div class="sz-field">
                <span class="sz-field-spacer" aria-hidden="true">&nbsp;</span>
                <button id="home_submit" class="sz-btn" type="submit">Tìm kiếm sân</button>
            </div>
        </form>
    </section>

    <section aria-labelledby="tieu-de-loai-san">
        <h2 id="tieu-de-loai-san" class="sz-section-title">Hệ thống 3 bộ môn thể thao</h2>
        <div class="sz-grid sz-grid-3">
            @foreach($loaiSans as $ls)
                <article class="sz-court-card">
                    <img class="sz-court-img" src="{{ asset($ls->hinh_anh ?: 'images/courts/bong-da-mini.svg') }}" alt="{{ $ls->ten }}">
                    <div class="sz-court-body">
                        <h3>{{ $ls->ten }}</h3>
                        <p class="sz-meta">Hiện có {{ $ls->sans_count }} sân hoạt động</p>
                        <p class="sz-price">Giá từ {{ number_format((float) ($giaThapNhatTheoLoai[$ls->id] ?? 0), 0, ',', '.') }} ₫ / giờ</p>
                        <p class="sz-meta">{{ $ls->mo_ta }}</p>
                        <div class="sz-card-footer">
                            <a class="sz-btn sz-btn-sm" href="{{ route('courts.index', ['loai_san' => $ls->id]) }}">
                                Xem sân {{ $ls->ten }}
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="tieu-de-san-noi-bat" class="sz-section-gap">
        <h2 id="tieu-de-san-noi-bat" class="sz-section-title">Một số sân nổi bật</h2>
        <div class="sz-grid sz-grid-3">
            @foreach($sanNoiBat as $san)
                <article class="sz-court-card">
                    <img class="sz-court-img" src="{{ asset($san->hinh_anh) }}" alt="{{ $san->ten }}">
                    <div class="sz-court-body">
                        <div class="sz-tags">
                            <span class="sz-badge sz-badge-success">{{ $san->ma_san }}</span>
                            <span class="sz-badge sz-badge-muted">{{ $san->loaiSan->ten }}</span>
                        </div>
                        <h3>{{ $san->ten }}</h3>
                        <p class="sz-meta">{{ $san->khu_vuc }} · Sức chứa {{ $san->suc_chua }} người</p>
                        @if($san->danh_gias_avg_so_sao)
                            <p class="sz-meta">Đánh giá: {{ number_format((float) $san->danh_gias_avg_so_sao, 1) }}/5 ★</p>
                        @endif
                        <div class="sz-card-footer">
                            <a class="sz-btn sz-btn-sm" href="{{ route('courts.show', $san) }}">Xem lịch &amp; Đặt sân</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    @if($danhGiaMoi->isNotEmpty())
        <section aria-labelledby="tieu-de-danh-gia">
            <h2 id="tieu-de-danh-gia" class="sz-section-title">Nhận xét từ khách hàng đã trải nghiệm</h2>
            <div class="sz-grid sz-grid-3">
                @foreach($danhGiaMoi as $dg)
                    <div class="sz-card">
                        <p class="sz-price">{{ $dg->so_sao }}/5 ★ — {{ $dg->san->ten }}</p>
                        <p>{{ $dg->noi_dung }}</p>
                        <p class="sz-meta">Bởi {{ $dg->nguoiDung->ho_ten }} · {{ $dg->created_at->format('d/m/Y') }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endsection
