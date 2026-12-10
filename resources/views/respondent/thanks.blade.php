@extends('layouts.app')
@section('title', 'Terima Kasih — TOURDEV')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="td-card p-4 text-center">
                <div class="mb-3 text-success fs-1"><i class="bi bi-check-circle-fill"></i></div>
                <h1 class="h4 fw-bold mb-2">Terima Kasih atas Feedback Anda!</h1>
                <p class="small text-muted mb-3">
                    Respons Anda (berlabel <span class="fw-semibold">{{ strtoupper($response->source_type) }}</span>) telah tersimpan dan token otomatis ditandai terpakai. Hasil penilaian langsung memperbarui analisis KPI &amp; kuadran IPA tim pengembang.
                </p>
                <div class="row g-2 mb-4">
                    <div class="col-4"><div class="p-2 bg-light rounded border small">Satisfaction<br><strong class="tabular-nums">{{ $response->satisfaction }}</strong></div></div>
                    <div class="col-4"><div class="p-2 bg-light rounded border small">Value<br><strong class="tabular-nums">{{ $response->perceived_value }}</strong></div></div>
                    <div class="col-4"><div class="p-2 bg-light rounded border small">Revisit<br><strong class="tabular-nums">{{ $response->revisit_intention }}</strong></div></div>
                </div>
                <a href="{{ auth()->check() ? route('dashboard') : route('respondent.entry') }}" class="btn btn-td-primary btn-sm">
                    {{ auth()->check() ? 'Kembali ke Dashboard' : 'Kembali ke Portal Responden' }}
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
