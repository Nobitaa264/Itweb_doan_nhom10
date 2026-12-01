@extends('layouts.app')

@section('title', '403 - Không có quyền truy cập')

@section('content')
    <section class="sz-card">
        <h1 class="sz-page-title">403 — Không có quyền truy cập</h1>
        <p>Bạn không được phép thực hiện thao tác hoặc truy cập trang này.</p>
        <a class="sz-btn sz-btn-sm" href="{{ route('home') }}">Về trang chủ</a>
    </section>
@endsection
