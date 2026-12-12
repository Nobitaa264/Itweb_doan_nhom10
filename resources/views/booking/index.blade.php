@extends('layouts.app')

@section('title', 'Đơn đặt sân của tôi - SportZone')

@section('content')
    <h1 class="sz-page-title">Đơn đặt sân của tôi</h1>

    @if($soLanVang > 0)
        <div class="sz-alert {{ $soLanVang >= 3 ? 'sz-alert-error' : 'sz-alert-info' }}">
            Số lần vắng mặt hiệu lực của bạn: <strong>{{ $soLanVang }} / {{ config('sportzone.max_no_show_before_restrict', 3) }}</strong>.
            @if($soLanVang >= 3)
                Tài khoản hiện đang bị hạn chế đặt sân mới. Vui lòng liên hệ quản trị viên để được xem xét ngoại lệ.
            @endif
        </div>
    @endif

    <section class="sz-card">
        <form method="get" action="{{ route('bookings.index') }}" class="sz-form-grid sz-form-grid-4">
            <div class="sz-field">
                <label for="filter_trang_thai">Lọc theo trạng thái</label>
                <select class="sz-select" id="filter_trang_thai" name="trang_thai">
                    <option value="">Tất cả trạng thái</option>
                    @foreach($nhanTrangThai as $ma => $ten)
                        <option value="{{ $ma }}" {{ $trangThai === $ma ? 'selected' : '' }}>{{ $ten }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sz-field">
                <span class="sz-field-spacer" aria-hidden="true">&nbsp;</span>
                <button id="btn-loc-don" class="sz-btn sz-btn-sm" type="submit">Lọc đơn</button>
            </div>
        </form>
    </section>

    @if($datSans->isEmpty())
        <div class="sz-card">
            <p>Bạn chưa có đơn đặt sân nào.</p>
            <a class="sz-btn sz-btn-sm" href="{{ route('courts.index') }}">Đặt sân ngay</a>
        </div>
    @else
        <div class="sz-card sz-table-wrap">
            <table class="sz-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Sân</th>
                        <th>Ngày chơi</th>
                        <th>Khung giờ</th>
                        <th>Tổng tiền</th>
                        <th>Tiền cọc</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($datSans as $don)
                        <tr>
                            <td><strong>{{ $don->ma_don }}</strong></td>
                            <td>{{ $don->san->ten }} ({{ $don->san->ma_san }})</td>
                            <td>{{ $don->ngay_dat_san->format('d/m/Y') }}</td>
                            <td>
                                @foreach($don->chiTiets->sortBy('khungGio.thu_tu') as $ct)
                                    <span class="sz-badge sz-badge-muted">{{ $ct->khungGio->ten }}</span>
                                @endforeach
                            </td>
                            <td>{{ number_format((float) $don->tong_tien, 0, ',', '.') }} ₫</td>
                            <td>
                                {{ number_format((float) $don->tien_coc, 0, ',', '.') }} ₫
                                <br>
                                <small class="sz-meta">Đã thu: {{ number_format((float) $don->tien_coc_da_thanh_toan, 0, ',', '.') }} ₫</small>
                            </td>
                            <td>
                                <span class="sz-badge sz-badge-muted">{{ $nhanTrangThai[$don->trang_thai] ?? $don->trang_thai }}</span>
                            </td>
                            <td>
                                <a class="sz-btn sz-btn-sm sz-btn-secondary" href="{{ route('bookings.show', $don) }}">Chi tiết</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="sz-pagination">{{ $datSans->links() }}</div>
    @endif
@endsection
