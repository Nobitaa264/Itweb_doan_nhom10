@extends('layouts.app')

@section('title', 'Quản lý tài khoản & vắng mặt - SportZone')

@section('content')
    <h1 class="sz-page-title">Quản lý tài khoản, nhân viên &amp; ngoại lệ vắng mặt</h1>
    @include('admin._nav')

    <section class="sz-card">
        <h2 class="sz-section-title">Thêm tài khoản Nhân viên / Quản trị</h2>
        <form method="post" action="{{ route('admin.nguoi-dung.store-staff') }}" class="sz-form-grid sz-form-grid-4">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <div class="sz-field">
                <label for="st_ho_ten">Họ tên</label>
                <input class="sz-input" type="text" id="st_ho_ten" name="ho_ten" required>
            </div>
            <div class="sz-field">
                <label for="st_user">Tên đăng nhập</label>
                <input class="sz-input" type="text" id="st_user" name="ten_dang_nhap" required>
            </div>
            <div class="sz-field">
                <label for="st_email">Email</label>
                <input class="sz-input" type="email" id="st_email" name="email" required>
            </div>
            <div class="sz-field">
                <label for="st_sdt">Số điện thoại</label>
                <input class="sz-input" type="text" id="st_sdt" name="so_dien_thoai" required>
            </div>
            <div class="sz-field">
                <label for="st_pass">Mật khẩu</label>
                <input class="sz-input" type="password" id="st_pass" name="mat_khau" minlength="8" required>
            </div>
            <div class="sz-field">
                <label for="st_role">Vai trò</label>
                <select class="sz-select" id="st_role" name="vai_tro" required>
                    <option value="nhan_vien">Nhân viên sân</option>
                    <option value="quan_tri">Quản trị viên</option>
                </select>
            </div>
            <div class="sz-field">
                <span class="sz-field-spacer" aria-hidden="true">&nbsp;</span>
                <button id="st_submit" class="sz-btn" type="submit">Tạo tài khoản</button>
            </div>
        </form>
    </section>

    <section class="sz-card sz-table-wrap">
        <h2 class="sz-section-title">Danh sách tài khoản</h2>
        <table class="sz-table">
            <thead>
                <tr>
                    <th>Tài khoản</th>
                    <th>Họ tên &amp; Liên hệ</th>
                    <th>Vai trò</th>
                    <th>Số lần vắng</th>
                    <th>Trạng thái &amp; Điều chỉnh</th>
                </tr>
            </thead>
            <tbody>
                @foreach($nguoiDungs as $nd)
                    <tr>
                        <td><strong>{{ $nd->ten_dang_nhap }}</strong></td>
                        <td>{{ $nd->ho_ten }}<br><small class="sz-meta">{{ $nd->email }} · {{ $nd->so_dien_thoai }}</small></td>
                        <td>{{ $nd->vai_tro }}</td>
                        <td>{{ $nd->so_lan_vang_hieu_luc }}</td>
                        <td>
                            <form method="post" action="{{ route('admin.nguoi-dung.status', $nd) }}" class="sz-form-grid sz-form-grid-2">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <select class="sz-select" name="trang_thai" aria-label="Trạng thái {{ $nd->ten_dang_nhap }}">
                                    <option value="hoat_dong" {{ $nd->trang_thai === 'hoat_dong' ? 'selected' : '' }}>Hoạt động</option>
                                    <option value="han_che_dat_san" {{ $nd->trang_thai === 'han_che_dat_san' ? 'selected' : '' }}>Hạn chế đặt sân</option>
                                    <option value="bi_khoa" {{ $nd->trang_thai === 'bi_khoa' ? 'selected' : '' }}>Bị khóa</option>
                                </select>
                                <button class="sz-btn sz-btn-sm" type="submit">Cập nhật</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="sz-pagination">{{ $nguoiDungs->links() }}</div>
    </section>

    <section class="sz-card sz-table-wrap">
        <h2 class="sz-section-title">Lịch sử vắng mặt &amp; Xử lý ngoại lệ (Quản trị viên)</h2>
        @if($lichSuVangs->isEmpty())
            <p class="sz-meta">Chưa có lượt vắng mặt nào được ghi nhận.</p>
        @else
            <table class="sz-table">
                <thead>
                    <tr>
                        <th>Khách hàng</th>
                        <th>Đơn đặt</th>
                        <th>Nhân viên ghi nhận</th>
                        <th>Trạng thái miễn trừ</th>
                        <th>Xử lý ngoại lệ</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lichSuVangs as $vm)
                        <tr>
                            <td>{{ $vm->nguoiDung->ho_ten }} ({{ $vm->nguoiDung->ten_dang_nhap }})</td>
                            <td>{{ $vm->datSan->ma_don }} ({{ $vm->datSan->san->ma_san }})</td>
                            <td>{{ $vm->nhanVienGhiNhan->ten_dang_nhap }}</td>
                            <td>
                                @if($vm->duoc_mien)
                                    Đã miễn ({{ $vm->ly_do_mien }})
                                @else
                                    Đang tính vi phạm
                                @endif
                            </td>
                            <td>
                                @if(!$vm->duoc_mien)
                                    <form method="post" action="{{ route('admin.vang-mat.waive', $vm) }}" class="sz-form-grid sz-form-grid-2">
                                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                        <input class="sz-input" type="text" name="ly_do_mien" placeholder="Lý do miễn trừ..." aria-label="Lý do miễn trừ cho đơn {{ $vm->datSan->ma_don }}" required minlength="5">
                                        <button class="sz-btn sz-btn-sm sz-btn-secondary" type="submit">Miễn trừ</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
