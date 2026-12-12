@extends('layouts.app')

@section('title', 'Quản lý đơn đặt & hoàn cọc - SportZone')

@section('content')
    <h1 class="sz-page-title">Quản lý tất cả đơn đặt sân &amp; Hoàn cọc</h1>
    @include('admin._nav')

    <section class="sz-card">
        <form method="get" action="{{ route('admin.dat-san.index') }}" class="sz-form-grid sz-form-grid-4">
            <div class="sz-field">
                <label for="ad_tt">Trạng thái đơn</label>
                <select class="sz-select" id="ad_tt" name="trang_thai">
                    <option value="">Tất cả</option>
                    @foreach($nhanTrangThai as $ma => $ten)
                        <option value="{{ $ma }}" {{ $trangThai === $ma ? 'selected' : '' }}>{{ $ten }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sz-field">
                <span class="sz-field-spacer" aria-hidden="true">&nbsp;</span>
                <button id="ad_loc" class="sz-btn" type="submit">Lọc</button>
            </div>
        </form>
    </section>

    <section class="sz-card sz-table-wrap">
        <table class="sz-table">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Sân &amp; Ngày</th>
                    <th>Tổng / Cọc đã thu</th>
                    <th>Trạng thái</th>
                    <th>Hoàn cọc</th>
                </tr>
            </thead>
            <tbody>
                @foreach($datSans as $don)
                    <tr>
                        <td><a href="{{ route('bookings.show', $don) }}"><strong>{{ $don->ma_don }}</strong></a></td>
                        <td>{{ $don->nguoiDung->ho_ten }}</td>
                        <td>{{ $don->san->ma_san }} · {{ $don->ngay_dat_san->format('d/m/Y') }}</td>
                        <td>
                            {{ number_format((float) $don->tong_tien, 0, ',', '.') }} ₫<br>
                            <small class="sz-meta">Đã thu cọc: {{ number_format((float) $don->tien_coc_da_thanh_toan, 0, ',', '.') }} ₫</small>
                        </td>
                        <td>{{ $nhanTrangThai[$don->trang_thai] ?? $don->trang_thai }}</td>
                        <td>
                            {{ $nhanHoanCoc[$don->trang_thai_hoan_coc] ?? $don->trang_thai_hoan_coc }}
                            @if($don->hoanCoc && $don->hoanCoc->trang_thai === 'cho_xu_ly')
                                <form method="post" action="{{ route('admin.hoan-coc.process', $don->hoanCoc) }}" class="sz-inline-form">
                                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                    <input type="hidden" name="phuong_thuc" value="ngoai_cong">
                                    <button class="sz-btn sz-btn-sm sz-btn-secondary" type="submit">Xác nhận đã hoàn ngoài cổng</button>
                                </form>
                                @if($don->hoanCoc->phuong_thuc === 'vnpay_sandbox')
                                    <form method="post" action="{{ route('admin.hoan-coc.process', $don->hoanCoc) }}" class="sz-inline-form">
                                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                        <input type="hidden" name="phuong_thuc" value="vnpay_sandbox">
                                        <button class="sz-btn sz-btn-sm" type="submit">Xác nhận hoàn qua VNPay</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="sz-pagination">{{ $datSans->links() }}</div>
    </section>
@endsection
