@extends('layouts.app')

@section('title', '404 - Không tìm thấy trang')

@section('content')
    <section class="sz-card">
        <h1 class="sz-page-title">404 — Không tìm thấy nội dung</h1>
        <p>Đường dẫn hoặc dữ liệu bạn tìm kiếm không tồn tại.</p>
        <a class="sz-btn sz-btn-sm" href="{{ route('home') }}">Về trang chủ</a>
    </section>
@endsection
