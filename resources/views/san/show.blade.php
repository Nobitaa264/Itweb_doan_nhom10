@extends('layouts.app')

@section('title', $san->ten . ' - SportZone')

@section('content')
    <p><a href="{{ route('courts.index') }}">← Quay lại danh sách sân</a></p>

    <div class="sz-grid sz-grid-2">
        <section class="sz-card">
            <img class="sz-court-img" src="{{ asset($san->hinh_anh) }}" alt="{{ $san->ten }}">
            <h1 class="sz-page-title">{{ $san->ten }}</h1>
            <div class="sz-tags">
                <span class="sz-badge sz-badge-muted">Mã: {{ $san->ma_san }}</span>
                <span class="sz-badge sz-badge-muted">{{ $san->loaiSan->ten }}</span>
                <span class="sz-badge {{ $san->trang_thai === 'hoat_dong' ? 'sz-badge-success' : 'sz-badge-danger' }}">
                    {{ $san->trang_thai === 'hoat_dong' ? 'Đang hoạt động' : 'Đang bảo trì' }}
                </span>
            </div>
            <p><strong>Khu vực:</strong> {{ $san->khu_vuc }} · <strong>Sức chứa:</strong> {{ $san->suc_chua }} người</p>
            @if($diemTrungBinh !== null)
                <p><strong>Đánh giá trung bình:</strong> {{ $diemTrungBinh }}/5 ★</p>
            @endif
            <p>{{ $san->mo_ta }}</p>

            @if($san->tienIchs->isNotEmpty())
                <h2 class="sz-section-title">Tiện ích đi kèm</h2>
                <div class="sz-tags">
                    @foreach($san->tienIchs as $ti)
                        <span class="sz-badge sz-badge-muted">{{ $ti->ten }}</span>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="sz-card" aria-labelledby="tieu-de-bang-gia">
            <h2 id="tieu-de-bang-gia" class="sz-section-title">Bảng giá áp dụng ({{ $san->loaiSan->ten }})</h2>
            <div class="sz-table-wrap">
                <table class="sz-table">
                    <thead>
                        <tr>
                            <th>Khung giờ</th>
                            <th>Ngày thường (T2–T6)</th>
                            <th>Cuối tuần (T7–CN)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($khungGios as $kg)
                            @php
                                $giaThuong = $bangGias->get($kg->id)?->firstWhere('nhom_ngay', 'ngay_thuong')?->don_gia;
                                $giaCuoiTuan = $bangGias->get($kg->id)?->firstWhere('nhom_ngay', 'cuoi_tuan')?->don_gia;
                            @endphp
                            <tr>
                                <td>
                                    {{ $kg->ten }}
                                    @if($kg->la_gio_vang)
                                        <span class="sz-badge sz-badge-warn">Giờ vàng</span>
                                    @endif
                                </td>
                                <td>{{ $giaThuong ? number_format((float) $giaThuong, 0, ',', '.') . ' ₫' : '—' }}</td>
                                <td>{{ $giaCuoiTuan ? number_format((float) $giaCuoiTuan, 0, ',', '.') . ' ₫' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section
        id="booking-calendar-app"
        class="sz-card"
        data-san-id="{{ $san->id }}"
        data-loai-san-id="{{ $san->loai_san_id }}"
        aria-labelledby="tieu-de-lich-san"
    >
        <h2 id="tieu-de-lich-san" class="sz-section-title">Lịch đặt sân theo khung giờ</h2>

        <form method="get" action="{{ route('courts.show', $san) }}" class="sz-form-grid sz-form-grid-4">
            <div class="sz-field">
                <label for="ngay_chon_lich">Chọn ngày chơi</label>
                <input
                    class="sz-input"
                    type="date"
                    id="ngay_chon_lich"
                    name="ngay"
                    value="{{ $ngayChon }}"
                    min="{{ $ngayToiThieu }}"
                    max="{{ $ngayToiDa }}"
                >
            </div>
            <div class="sz-field">
                <span class="sz-field-spacer" aria-hidden="true">&nbsp;</span>
                <button id="btn-xem-ngay" type="submit" class="sz-btn sz-btn-secondary">Tải lịch ngày</button>
            </div>
        </form>

        <div class="sz-tags">
            <span class="sz-badge sz-badge-success">Trống (có thể đặt)</span>
            <span class="sz-badge sz-badge-warn">Đã đặt</span>
            <span class="sz-badge sz-badge-danger">Đang khóa bảo trì</span>
            <span class="sz-badge sz-badge-muted">Đã qua giờ</span>
        </div>

        <form id="form-dat-san" method="post" action="{{ route('bookings.store') }}">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="hidden" name="san_id" value="{{ $san->id }}">
            <input type="hidden" id="ngay_dat_san_hidden" name="ngay_dat_san" value="{{ $ngayChon }}">

            <div id="slot-grid" class="sz-slot-grid">
                @foreach($luoiLich as $slot)
                    @php $slotTag = $slot['co_the_dat'] ? 'label' : 'div'; @endphp
                    <{{ $slotTag }} class="sz-slot-item is-{{ $slot['trang_thai'] }}">
                        <span class="sz-slot-head">
                            @if($slot['co_the_dat'])
                                <input
                                    type="checkbox"
                                    name="khung_gio_ids[]"
                                    value="{{ $slot['khung_gio_id'] }}"
                                    data-thu-tu="{{ $slot['thu_tu'] }}"
                                    {{ in_array($slot['khung_gio_id'], old('khung_gio_ids', [])) ? 'checked' : '' }}
                                >
                            @endif
                            <span>{{ $slot['ten'] }}</span>
                        </span>
                        <span class="sz-slot-price">
                            {{ number_format((float) $slot['don_gia'], 0, ',', '.') }} ₫
                            @if($slot['la_gio_vang']) (Giờ vàng) @endif
                        </span>
                        <span class="sz-slot-state">
                            @if($slot['trang_thai'] === 'trong')
                                Trống
                            @elseif($slot['trang_thai'] === 'da_dat')
                                Đã đặt
                            @elseif($slot['trang_thai'] === 'bao_tri')
                                {{ $slot['ly_do_khoa'] ?: 'Đang khóa bảo trì' }}
                            @else
                                Đã qua giờ
                            @endif
                        </span>
                    </{{ $slotTag }}>
                @endforeach
            </div>

            <div class="sz-summary-box">
                <p id="booking-summary-text">
                    Chọn một hoặc nhiều khung giờ <strong>liên tiếp</strong>. Giá và tiền đặt cọc ({{ $tyLeCoc }}%) sẽ được tính chính xác trên máy chủ.
                </p>
                <p id="booking-client-error" class="sz-text-error sz-hidden" role="alert"></p>
            </div>

            @auth
                <div class="sz-form-grid sz-form-grid-2">
                    <div class="sz-field">
                        <label for="phuong_thuc_coc">Phương thức đặt cọc ({{ $tyLeCoc }}%)</label>
                        @php $macDinhPhuongThuc = old('phuong_thuc_coc', $vnpayDaCauHinh ? 'vnpay' : 'tai_quay'); @endphp
                        <select class="sz-select" id="phuong_thuc_coc" name="phuong_thuc_coc">
                            <option value="vnpay" {{ $macDinhPhuongThuc === 'vnpay' ? 'selected' : '' }}>
                                Thanh toán cọc trực tuyến qua VNPay Sandbox {{ $vnpayDaCauHinh ? '(Khuyên dùng)' : '(Chưa cấu hình .env)' }}
                            </option>
                            <option value="tai_quay" {{ $macDinhPhuongThuc === 'tai_quay' ? 'selected' : '' }}>
                                Giữ chỗ &amp; xác nhận đặt cọc tại quầy
                            </option>
                        </select>
                    </div>
                    <div class="sz-field">
                        <label for="ghi_chu">Ghi chú thêm (tùy chọn)</label>
                        <input class="sz-input" type="text" id="ghi_chu" name="ghi_chu" value="{{ old('ghi_chu') }}" maxlength="1000" placeholder="VD: Thuê thêm 2 vợt hoặc bóng...">
                    </div>
                </div>
                <button id="btn-submit-booking" type="submit" class="sz-btn">Xác nhận đặt sân</button>
            @else
                <div class="sz-alert sz-alert-info">
                    Vui lòng <a href="{{ route('login') }}">đăng nhập</a> hoặc <a href="{{ route('register') }}">đăng ký tài khoản</a> để đặt sân.
                </div>
            @endauth
        </form>
    </section>

    <section class="sz-card" aria-labelledby="tieu-de-dg-san">
        <h2 id="tieu-de-dg-san" class="sz-section-title">Đánh giá từ người chơi</h2>
        @if($danhGias->isEmpty())
            <p class="sz-meta">Chưa có đánh giá nào cho sân này.</p>
        @else
            @foreach($danhGias as $dg)
                <div class="sz-card">
                    <p class="sz-price">{{ $dg->so_sao }}/5 ★ — {{ $dg->nguoiDung->ho_ten }}</p>
                    <p>{{ $dg->noi_dung }}</p>
                    <p class="sz-meta">{{ $dg->created_at->format('d/m/Y H:i') }}</p>
                    @if($dg->phan_hoi_quan_tri)
                        <p class="sz-meta"><strong>Phản hồi từ chủ sân:</strong> {{ $dg->phan_hoi_quan_tri }}</p>
                    @endif
                </div>
            @endforeach
            <div class="sz-pagination">{{ $danhGias->links() }}</div>
        @endif
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/booking-calendar.js') }}" defer></script>
@endpush
