@extends('layouts.app')

@section('title', 'Điều phối & Kiểm tra khách đến - SportZone')

@section('content')
    <h1 class="sz-page-title">Điều phối sân trong ngày (Nhân viên sân)</h1>

    <section class="sz-card">
        <form method="get" action="{{ route('staff.bookings.index') }}" class="sz-form-grid sz-form-grid-4">
            <div class="sz-field">
                <label for="staff_ngay">Ngày</label>
                <input class="sz-input" type="date" id="staff_ngay" name="ngay" value="{{ $ngay }}">
            </div>
            <div class="sz-field">
                <label for="staff_tt">Trạng thái</label>
                <select class="sz-select" id="staff_tt" name="trang_thai">
                    <option value="">Tất cả</option>
                    @foreach($nhanTrangThai as $ma => $ten)
                        <option value="{{ $ma }}" {{ $trangThai === $ma ? 'selected' : '' }}>{{ $ten }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sz-field">
                <label for="staff_q">Tìm mã đơn / tên / SĐT khách</label>
                <input class="sz-input" type="search" id="staff_q" name="q" value="{{ $tuKhoa }}">
            </div>
            <div class="sz-field">
                <span class="sz-field-spacer" aria-hidden="true">&nbsp;</span>
                <button id="staff_loc" class="sz-btn" type="submit">Lọc danh sách</button>
            </div>
        </form>
    </section>

    <section class="sz-card">
        <h2 class="sz-section-title">Các lượt đặt sân ngày {{ \Carbon\Carbon::parse($ngay)->format('d/m/Y') }}</h2>
        @if($datSans->isEmpty())
            <p class="sz-meta">Không có lượt đặt sân nào trong ngày này.</p>
        @else
            <div class="sz-table-wrap">
                <table class="sz-table">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách hàng</th>
                            <th>Sân &amp; Khung giờ</th>
                            <th>Thanh toán</th>
                            <th>Trạng thái</th>
                            <th>Xử lý nghiệp vụ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($datSans as $don)
                            <tr>
                                <td>
                                    <a href="{{ route('bookings.show', $don) }}"><strong>{{ $don->ma_don }}</strong></a>
                                </td>
                                <td>
                                    {{ $don->nguoiDung->ho_ten }}<br>
                                    <small class="sz-meta">{{ $don->nguoiDung->so_dien_thoai }}</small>
                                </td>
                                <td>
                                    {{ $don->san->ma_san }} — {{ $don->san->ten }}<br>
                                    @foreach($don->chiTiets->sortBy('khungGio.thu_tu') as $ct)
                                        <span class="sz-badge sz-badge-muted">{{ $ct->khungGio->ten }}</span>
                                    @endforeach
                                </td>
                                <td>
                                    Tổng: {{ number_format((float) $don->tong_tien, 0, ',', '.') }} ₫<br>
                                    Cọc đã thu: {{ number_format((float) $don->tien_coc_da_thanh_toan, 0, ',', '.') }} ₫
                                </td>
                                <td>
                                    <span class="sz-badge sz-badge-muted">{{ $nhanTrangThai[$don->trang_thai] ?? $don->trang_thai }}</span>
                                </td>
                                <td>
                                    @if($don->trang_thai === 'cho_xac_nhan')
                                        <form method="post" action="{{ route('staff.bookings.status', $don) }}" class="sz-inline-form">
                                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                            <input type="hidden" name="trang_thai_moi" value="da_xac_nhan">
                                            <button class="sz-btn sz-btn-sm" type="submit">Xác nhận đơn</button>
                                        </form>
                                        <form method="post" action="{{ route('staff.bookings.status', $don) }}" class="sz-inline-form" data-confirm="Hủy đơn chờ xác nhận này?">
                                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                            <input type="hidden" name="trang_thai_moi" value="da_huy">
                                            <button class="sz-btn sz-btn-sm sz-btn-danger" type="submit">Hủy</button>
                                        </form>
                                    @elseif($don->trang_thai === 'da_xac_nhan')
                                        <form method="post" action="{{ route('staff.bookings.status', $don) }}" class="sz-inline-form">
                                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                            <input type="hidden" name="trang_thai_moi" value="da_nhan_san">
                                            <button class="sz-btn sz-btn-sm" type="submit">Khách đã đến</button>
                                        </form>
                                        <form method="post" action="{{ route('staff.bookings.status', $don) }}" class="sz-inline-form" data-confirm="Ghi nhận khách vắng mặt? Nếu đạt 3 lần tài khoản sẽ bị hạn chế đặt sân.">
                                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                            <input type="hidden" name="trang_thai_moi" value="vang_mat">
                                            <button class="sz-btn sz-btn-sm sz-btn-danger" type="submit">Vắng mặt</button>
                                        </form>
                                    @elseif($don->trang_thai === 'da_nhan_san')
                                        <form method="post" action="{{ route('staff.bookings.status', $don) }}" class="sz-inline-form">
                                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                            <input type="hidden" name="trang_thai_moi" value="hoan_thanh">
                                            <button class="sz-btn sz-btn-sm" type="submit">Hoàn thành &amp; Thu phần còn lại</button>
                                        </form>
                                    @else
                                        <span class="sz-meta">Đã kết thúc</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="sz-pagination">{{ $datSans->links() }}</div>
        @endif
    </section>

    <section class="sz-card">
        <h2 class="sz-section-title">Tình trạng kỹ thuật các sân hiện tại ({{ $sansTrongNgay->count() }} sân)</h2>
        <div class="sz-tags">
            @foreach($sansTrongNgay as $s)
                <a class="sz-badge {{ $s->trang_thai === 'hoat_dong' ? 'sz-badge-success' : 'sz-badge-danger' }}" href="{{ route('courts.show', ['san' => $s, 'ngay' => $ngay]) }}">
                    {{ $s->ma_san }} ({{ $s->trang_thai === 'hoat_dong' ? 'Sẵn sàng' : 'Bảo trì' }})
                </a>
            @endforeach
        </div>
    </section>
@endsection
