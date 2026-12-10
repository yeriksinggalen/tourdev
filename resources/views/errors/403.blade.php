@extends('layouts.app')
@section('title', 'Akses Ditolak (403) — TOURDEV')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="td-card p-4 text-center">
                <div class="text-danger fs-1 mb-2"><i class="bi bi-shield-exclamation"></i></div>
                <h1 class="h4 fw-bold mb-2">403 — Akses Terbatas</h1>
                <p class="small text-muted mb-4">{{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka sumber daya ini.' }}</p>
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-td-primary btn-sm">
                    Kembali ke Halaman Utama
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
