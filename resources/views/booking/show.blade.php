@extends('layouts.app')

@section('title', 'Chi tiết đơn ' . $datSan->ma_don . ' - SportZone')

@section('content')
    <p><a href="{{ route('bookings.index') }}">← Quay lại danh sách đơn đặt của tôi</a></p>

    <h1 class="sz-page-title">Chi tiết đơn đặt sân {{ $datSan->ma_don }}</h1>

    <div class="sz-grid sz-grid-2">
        <section class="sz-card">
            <h2 class="sz-section-title">Thông tin chung</h2>
            <p><strong>Sân:</strong> {{ $datSan->san->ten }} ({{ $datSan->san->ma_san }} · {{ $datSan->san->loaiSan->ten }})</p>
            <p><strong>Ngày chơi:</strong> {{ $datSan->ngay_dat_san->format('d/m/Y') }}</p>
            <p><strong>Thời điểm đặt:</strong> {{ $datSan->thoi_diem_dat?->format('d/m/Y H:i:s') }}</p>
            <p><strong>Trạng thái đơn:</strong> <span class="sz-badge sz-badge-success">{{ $nhanTrangThai[$datSan->trang_thai] ?? $datSan->trang_thai }}</span></p>
            <p><strong>Tổng tiền:</strong> {{ number_format((float) $datSan->tong_tien, 0, ',', '.') }} ₫</p>
            <p><strong>Tiền cọc ({{ (float) $datSan->ty_le_coc }}%):</strong> {{ number_format((float) $datSan->tien_coc, 0, ',', '.') }} ₫</p>
            <p><strong>Cọc đã thanh toán:</strong> {{ number_format((float) $datSan->tien_coc_da_thanh_toan, 0, ',', '.') }} ₫</p>
            @if($datSan->trang_thai === 'da_huy')
                <p><strong>Thời điểm hủy:</strong> {{ $datSan->thoi_diem_huy?->format('d/m/Y H:i:s') }}</p>
                <p><strong>Trạng thái hoàn cọc:</strong> {{ $nhanHoanCoc[$datSan->trang_thai_hoan_coc] ?? $datSan->trang_thai_hoan_coc }}</p>
                <p><strong>Số tiền được hoàn:</strong> {{ number_format((float) $datSan->so_tien_hoan, 0, ',', '.') }} ₫</p>
                <p><strong>Lý do hủy:</strong> {{ $datSan->ly_do_huy }}</p>
            @endif
            @if($datSan->ghi_chu)
                <p><strong>Ghi chú:</strong> {{ $datSan->ghi_chu }}</p>
            @endif
        </section>

        <section class="sz-card">
            <h2 class="sz-section-title">Chi tiết khung giờ</h2>
            <div class="sz-table-wrap">
                <table class="sz-table">
                    <thead>
                        <tr>
                            <th>Khung giờ</th>
                            <th>Đơn giá</th>
                            <th>Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($datSan->chiTiets->sortBy('khungGio.thu_tu') as $ct)
                            <tr>
                                <td>{{ $ct->khungGio->ten }}</td>
                                <td>{{ number_format((float) $ct->don_gia, 0, ',', '.') }} ₫</td>
                                <td>{{ number_format((float) $ct->thanh_tien, 0, ',', '.') }} ₫</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if((int) $datSan->tien_coc_da_thanh_toan === 0 && $datSan->coTheHuy())
                <div class="sz-qr-section">
                    <h3>Thanh toán tiền cọc qua MoMo Sandbox ({{ number_format((float) $datSan->tien_coc, 0, ',', '.') }} ₫)</h3>
                    @if($momoQrDataUri && $momoPayUrl)
                        <div class="sz-qr-box">
                            <img class="sz-qr-img" src="{{ $momoQrDataUri }}" alt="Mã QR thanh toán MoMo Sandbox cho đơn {{ $datSan->ma_don }}">
                            <div>
                                <p><strong>Mã giao dịch:</strong> {{ $momoGiaoDich->ma_giao_dich }}</p>
                                <p class="sz-meta">Quét mã QR bằng ứng dụng MoMo Test hoặc nhấn nút bên dưới để mở cổng thanh toán MoMo Sandbox.</p>
                                <a class="sz-btn" href="{{ $momoPayUrl }}" target="_blank" rel="noopener noreferrer">
                                    Mở cổng thanh toán MoMo Sandbox
                                </a>
                            </div>
                        </div>
                    @elseif($momoDaCauHinh)
                        <p class="sz-meta">Đơn này chưa khởi tạo mã QR MoMo. Nhấn nút dưới đây để gọi API MoMo Sandbox lấy mã QR thanh toán.</p>
                        <form method="post" action="{{ route('momo.pay', $datSan) }}">
                            @csrf
                            <button type="submit" class="sz-btn">Tạo mã QR thanh toán MoMo Sandbox</button>
                        </form>
                    @else
                        <div class="sz-alert sz-alert-info">
                            <strong>Chưa cấu hình khóa MoMo Sandbox:</strong> Hiện tại các biến <code>MOMO_PARTNER_CODE</code>, <code>MOMO_ACCESS_KEY</code>, <code>MOMO_SECRET_KEY</code> trong tệp <code>.env</code> đang để trống nên hệ thống chưa thể gọi API MoMo để sinh mã QR thanh toán thật (không giả lập QR/thanh toán). Sau khi điền khóa từ <code>developers.momo.vn</code> vào <code>.env</code>, nút tạo mã QR MoMo sẽ hoạt động ngay tại đây.
                        </div>
                    @endif
                </div>
            @endif
        </section>
    </div>

    @if($datSan->coTheHuy())
        <section class="sz-card">
            <h2 class="sz-section-title">Hủy đơn đặt sân</h2>
            <div class="sz-alert {{ $duocHoanCocNeuHuy ? 'sz-alert-info' : 'sz-alert-error' }}">
                @if($duocHoanCocNeuHuy)
                    Hiện tại còn từ 24 giờ trở lên trước giờ chơi: nếu hủy ngay, bạn <strong>đủ điều kiện được hoàn tiền cọc</strong> (nếu đã thanh toán).
                @else
                    Hiện tại còn dưới 24 giờ trước giờ chơi: theo quy định, nếu hủy lúc này sẽ <strong>mất tiền cọc</strong> đã thanh toán.
                @endif
            </div>
            <form method="post" action="{{ route('bookings.cancel', $datSan) }}" data-confirm="Bạn chắc chắn muốn hủy đơn đặt sân này?">
                @csrf
                <div class="sz-field">
                    <label for="ly_do_huy">Lý do hủy sân</label>
                    <textarea class="sz-textarea" id="ly_do_huy" name="ly_do_huy" rows="2" required minlength="5" maxlength="500"></textarea>
                </div>
                <button type="submit" class="sz-btn sz-btn-danger">Xác nhận hủy đơn</button>
            </form>
        </section>
    @endif

    @can('review', $datSan)
        <section class="sz-card">
            <h2 class="sz-section-title">Đánh giá sân sau khi sử dụng</h2>
            <form method="post" action="{{ route('bookings.review', $datSan) }}">
                @csrf
                <div class="sz-field">
                    <label for="so_sao">Số sao (1–5)</label>
                    <select class="sz-select" id="so_sao" name="so_sao" required>
                        <option value="5">5 sao — Rất hài lòng</option>
                        <option value="4">4 sao — Hài lòng</option>
                        <option value="3">3 sao — Bình thường</option>
                        <option value="2">2 sao — Chưa tốt</option>
                        <option value="1">1 sao — Không hài lòng</option>
                    </select>
                </div>
                <div class="sz-field">
                    <label for="noi_dung">Nội dung đánh giá</label>
                    <textarea class="sz-textarea" id="noi_dung" name="noi_dung" rows="3" required minlength="5" maxlength="1000"></textarea>
                </div>
                <button type="submit" class="sz-btn">Gửi đánh giá</button>
            </form>
        </section>
    @endcan

    @if($datSan->danhGia)
        <section class="sz-card">
            <h2 class="sz-section-title">Đánh giá của bạn</h2>
            <p class="sz-price">{{ $datSan->danhGia->so_sao }}/5 ★</p>
            <p>{{ $datSan->danhGia->noi_dung }}</p>
        </section>
    @endif

    @if($datSan->thanhToans->isNotEmpty() || $datSan->lichSuTrangThais->isNotEmpty())
        <div class="sz-grid sz-grid-2">
            <section class="sz-card">
                <h2 class="sz-section-title">Lịch sử thanh toán</h2>
                @if($datSan->thanhToans->isEmpty())
                    <p class="sz-meta">Chưa có giao dịch thanh toán.</p>
                @else
                    <div class="sz-table-wrap">
                        <table class="sz-table">
                            <thead>
                                <tr>
                                    <th>Mã GD</th>
                                    <th>Cổng</th>
                                    <th>Số tiền</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($datSan->thanhToans as $tt)
                                    <tr>
                                        <td>{{ $tt->ma_giao_dich }}</td>
                                        <td>{{ $tt->cong_thanh_toan }} ({{ $tt->loai_thanh_toan }})</td>
                                        <td>{{ number_format((float) $tt->so_tien, 0, ',', '.') }} ₫</td>
                                        <td>{{ $tt->trang_thai }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="sz-card">
                <h2 class="sz-section-title">Nhật ký trạng thái đơn</h2>
                <ul>
                    @foreach($datSan->lichSuTrangThais as $ls)
                        <li>
                            <strong>{{ $ls->created_at?->format('d/m/Y H:i') }}</strong>:
                            {{ $ls->tu_trang_thai ? $ls->tu_trang_thai . ' → ' : '' }}{{ $ls->den_trang_thai }}
                            @if($ls->ghi_chu) — {{ $ls->ghi_chu }} @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    @endif
@endsection
