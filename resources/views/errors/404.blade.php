@extends('layouts.app')
@section('title', 'Halaman Tidak Ditemukan (404) — TOURDEV')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="td-card p-4 text-center">
                <div class="text-warning fs-1 mb-2"><i class="bi bi-compass"></i></div>
                <h1 class="h4 fw-bold mb-2">404 — Halaman Tidak Ditemukan</h1>
                <p class="small text-muted mb-4">Sumber daya atau tautan yang Anda cari tidak tersedia atau telah dipindahkan.</p>
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-td-primary btn-sm">
                    Kembali ke Halaman Utama
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
