@extends('layouts.app')

@section('title', 'Quản lý đánh giá sân - SportZone')

@section('content')
    <h1 class="sz-page-title">Quản lý đánh giá của khách hàng</h1>
    @include('admin._nav')

    <section class="sz-card sz-table-wrap">
        <table class="sz-table">
            <thead>
                <tr>
                    <th>Sân</th>
                    <th>Khách hàng</th>
                    <th>Số sao &amp; Nội dung</th>
                    <th>Hiển thị</th>
                    <th>Phản hồi / Ẩn hiện</th>
                </tr>
            </thead>
            <tbody>
                @foreach($danhGias as $dg)
                    <tr>
                        <td>{{ $dg->san->ma_san }} — {{ $dg->san->ten }}</td>
                        <td>{{ $dg->nguoiDung->ho_ten }}</td>
                        <td><strong>{{ $dg->so_sao }}/5 ★</strong><br>{{ $dg->noi_dung }}</td>
                        <td>{{ $dg->hien_thi ? 'Đang hiển thị' : 'Đã ẩn' }}</td>
                        <td>
                            <form method="post" action="{{ route('admin.danh-gia.toggle', $dg) }}" class="sz-form-grid sz-form-grid-2">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <input class="sz-input" type="text" name="phan_hoi_quan_tri" value="{{ $dg->phan_hoi_quan_tri }}" placeholder="Phản hồi của chủ sân..." aria-label="Phản hồi đánh giá {{ $dg->id }}">
                                <button class="sz-btn sz-btn-sm" type="submit">{{ $dg->hien_thi ? 'Lưu & Ẩn/Hiện' : 'Hiện lại' }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="sz-pagination">{{ $danhGias->links() }}</div>
    </section>
@endsection
