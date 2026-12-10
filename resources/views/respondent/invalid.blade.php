@extends('layouts.app')
@section('title', 'Token Tidak Valid — TOURDEV')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="td-card p-4 text-center">
                <div class="mb-3 text-danger fs-1"><i class="bi bi-shield-x"></i></div>
                <h1 class="h4 fw-bold mb-2">Akses Prototype Tidak Tersedia</h1>
                <p class="small text-muted mb-4">{{ $reason }}</p>
                <a href="{{ route('respondent.entry') }}" class="btn btn-td-outline btn-sm">Masukkan Token Lain</a>
            </div>
        </div>
    </div>
</div>
@endsection
