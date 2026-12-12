@extends('layouts.app')

@section('title', 'Dashboard Thống kê Quản trị - SportZone')

@section('content')
    <h1 class="sz-page-title">Bảng điều khiển &amp; Thống kê doanh thu SportZone</h1>
    @include('admin._nav')

    <section class="sz-card">
        <form method="get" action="{{ route('admin.dashboard') }}" class="sz-form-grid sz-form-grid-4">
            <div class="sz-field">
                <label for="tu_ngay">Từ ngày</label>
                <input class="sz-input" type="date" id="tu_ngay" name="tu_ngay" value="{{ $thongKe['tu_ngay'] }}">
            </div>
            <div class="sz-field">
                <label for="den_ngay">Đến ngày</label>
                <input class="sz-input" type="date" id="den_ngay" name="den_ngay" value="{{ $thongKe['den_ngay'] }}">
            </div>
            <div class="sz-field">
                <span class="sz-field-spacer" aria-hidden="true">&nbsp;</span>
                <button id="btn-thong-ke" class="sz-btn" type="submit">Xem thống kê</button>
            </div>
        </form>
    </section>

    <div class="sz-grid sz-grid-4">
        <div class="sz-kpi">
            <p class="sz-kpi-label">Doanh thu thực nhận (đã trừ hoàn)</p>
            <p class="sz-kpi-value">{{ number_format((float) $thongKe['doanh_thu_rong'], 0, ',', '.') }} ₫</p>
            <small class="sz-meta">Thực thu: {{ number_format((float) $thongKe['tong_thuc_thu'], 0, ',', '.') }} ₫ · Đã hoàn: {{ number_format((float) $thongKe['tong_da_hoan'], 0, ',', '.') }} ₫</small>
        </div>
        <div class="sz-kpi">
            <p class="sz-kpi-label">Tiền cọc thực nhận</p>
            <p class="sz-kpi-value">{{ number_format((float) $thongKe['tien_coc_thuc_nhan'], 0, ',', '.') }} ₫</p>
            <small class="sz-meta">Giá trị đơn hợp lệ: {{ number_format((float) $thongKe['tong_gia_tri_dat_san'], 0, ',', '.') }} ₫</small>
        </div>
        <div class="sz-kpi">
            <p class="sz-kpi-label">Tổng lượt đặt sân</p>
            <p class="sz-kpi-value">{{ $thongKe['tong_luot_dat'] }}</p>
            <small class="sz-meta">Hoàn thành: {{ $thongKe['luot_hoan_thanh'] }} · Hủy: {{ $thongKe['luot_huy'] }} · Vắng: {{ $thongKe['luot_vang'] }}</small>
        </div>
        <div class="sz-kpi">
            <p class="sz-kpi-label">Tỷ lệ lấp đầy chung</p>
            <p class="sz-kpi-value">{{ $thongKe['ty_le_lap_day'] }}%</p>
            <small class="sz-meta">Tính trên tổng khung giờ khả dụng</small>
        </div>
    </div>

    <div
        id="dashboard-charts-data"
        class="sz-grid sz-grid-2 sz-section-gap"
        data-charts="{{ json_encode(['daily' => $thongKe['doanh_thu_theo_ngay'], 'slots' => $thongKe['su_dung_theo_khung_gio']]) }}"
    >
        <section class="sz-card">
            <h2 class="sz-section-title">Biểu đồ doanh thu &amp; số đơn theo ngày</h2>
            <div class="sz-chart-box">
                <canvas id="chart-daily-revenue" role="img" aria-label="Biểu đồ doanh thu và số đơn theo ngày"></canvas>
            </div>
        </section>

        <section class="sz-card">
            <h2 class="sz-section-title">Biểu đồ tỷ lệ sử dụng theo khung giờ</h2>
            <div class="sz-chart-box">
                <canvas id="chart-slot-utilization" role="img" aria-label="Biểu đồ tỷ lệ sử dụng theo khung giờ"></canvas>
            </div>
        </section>
    </div>

    <div class="sz-grid sz-grid-2">
        <section class="sz-card">
            <h2 class="sz-section-title">Doanh thu theo tuần</h2>
            <div class="sz-table-wrap">
                <table class="sz-table">
                    <thead>
                        <tr>
                            <th>Tuần</th>
                            <th>Số đơn</th>
                            <th>Doanh thu thực nhận</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($thongKe['doanh_thu_theo_tuan'] as $tuan)
                            <tr>
                                <td>{{ $tuan['tuan'] }}</td>
                                <td>{{ $tuan['so_don'] }}</td>
                                <td>{{ number_format((float) $tuan['doanh_thu'], 0, ',', '.') }} ₫</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="sz-card">
            <h2 class="sz-section-title">Nhật ký hoạt động gần đây</h2>
            <div class="sz-table-wrap">
                <table class="sz-table">
                    <thead>
                        <tr>
                            <th>Thời gian</th>
                            <th>Tài khoản</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($nhatKyGanDay as $nk)
                            <tr>
                                <td>{{ $nk->created_at?->format('d/m H:i:s') }}</td>
                                <td>{{ $nk->nguoiDung?->ten_dang_nhap ?? 'Hệ thống/Khách' }}</td>
                                <td>{{ $nk->hanh_dong }} ({{ $nk->doi_tuong }} #{{ $nk->doi_tuong_id }})</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="sz-card">
        <h2 class="sz-section-title">Tỷ lệ sử dụng từng sân</h2>
        <div class="sz-table-wrap">
            <table class="sz-table">
                <thead>
                    <tr>
                        <th>Mã sân</th>
                        <th>Tên sân</th>
                        <th>Loại sân</th>
                        <th>Số khung giờ đã đặt</th>
                        <th>Tổng khả dụng</th>
                        <th>Tỷ lệ lấp đầy</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($thongKe['su_dung_theo_san'] as $dong)
                        <tr>
                            <td><strong>{{ $dong['ma_san'] }}</strong></td>
                            <td>{{ $dong['ten'] }}</td>
                            <td>{{ $dong['loai_san'] }}</td>
                            <td>{{ $dong['so_slot'] }}</td>
                            <td>{{ $dong['kha_dung'] }}</td>
                            <td>{{ $dong['ty_le'] }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/vendor/chart.umd.min.js') }}" defer></script>
    <script src="{{ asset('js/dashboard-charts.js') }}" defer></script>
@endpush
