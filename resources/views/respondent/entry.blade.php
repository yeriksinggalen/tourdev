@extends('layouts.app')
@section('title', 'Portal Responden Uji Pasar — TOURDEV')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="td-card p-4">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <span class="td-sim-pill mb-2">PORTAL RESPONDEN</span>
                        <h1 class="h4 fw-bold mb-1">Evaluasi Prototype Paket Wisata</h1>
                        <p class="small text-muted mb-0">Masukkan token akses unik yang diberikan oleh tim pengembang untuk melihat detail prototype dan mengisi kuesioner evaluasi.</p>
                    </div>
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-sm btn-outline-secondary text-nowrap">
                        {{ auth()->check() ? 'Dashboard' : 'Login Internal' }}
                    </a>
                </div>

                <form method="POST" action="{{ route('respondent.go') }}" class="row g-2 align-items-end mb-3">
                    @csrf
                    <div class="col-md-8">
                        <label for="tokenInput" class="form-label small fw-semibold">Token Akses Responden</label>
                        <input type="text" name="token" id="tokenInput" class="form-control font-monospace" placeholder="Masukkan kode token Anda" required autofocus>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-td-primary w-100">
                            <i class="bi bi-unlock me-1"></i> Buka Prototype
                        </button>
                    </div>
                </form>

                <div class="small text-muted border-top pt-3 d-flex justify-content-between">
                    <span>Gelombang pengujian aktif: <strong class="text-dark tabular-nums">{{ $openTestsCount }}</strong></span>
                    <span>Token bersifat sekali pakai per responden.</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
