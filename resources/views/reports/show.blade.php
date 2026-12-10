@extends('layouts.app')
@section('title', 'Laporan Eksekutif — ' . $product->name)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
    <div>
        <div class="text-uppercase fw-bold small" style="color: var(--td-orange);">UC12 • LAPORAN EKSEKUTIF VERSI v{{ $version->version_no }}</div>
        <h1 class="h3 fw-bold mb-0">{{ $product->name }}</h1>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('products.show', [$product, 'version' => $version->id]) }}" class="btn btn-outline-secondary btn-sm">Kembali ke Workspace</a>
        <a href="{{ route('reports.pdf', $version) }}" class="btn btn-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF</a>
        <a href="{{ route('reports.xlsx', $version) }}" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Unduh XLSX</a>
        <button onclick="window.print()" class="btn btn-td-primary btn-sm"><i class="bi bi-printer me-1"></i>Cetak</button>
    </div>
</div>

<div class="td-card p-4 mb-4">
    <div class="row g-3 align-items-center border-bottom pb-3 mb-3">
        <div class="col-md-3">
            <img src="{{ asset($version->design?->prototype_image ?: $product->cover_image ?: 'images/prototypes/ecotrail.jpg') }}" alt="{{ $product->name }}" class="td-media-cover" style="height: 130px;">
        </div>
        <div class="col-md-9">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="badge {{ $version->statusMeta()['class'] }}">{{ $version->statusMeta()['label'] }}</span>
                <span class="td-sim-pill">TOURDEV Executive Report</span>
            </div>
            <h2 class="h4 fw-bold mb-1">{{ $product->name }} (v{{ $version->version_no }})</h2>
            <div class="small text-muted mb-2">{{ $product->destination->name }} ({{ $product->destination->region }}) &bull; Pemilik: {{ $product->owner->name }}</div>
            <p class="small mb-0"><strong>USP:</strong> {{ $version->design?->usp ?? '-' }}</p>
        </div>
    </div>

    @if(!empty($scenarios))
        <h3 class="h6 fw-bold mb-2">Ringkasan Finansial &amp; BEP</h3>
        <div class="table-responsive mb-4">
            <table class="table table-sm td-table border">
                <thead>
                    <tr>
                        <th scope="col">Skenario</th>
                        <th scope="col" class="text-end">Pax</th>
                        <th scope="col" class="text-end">Harga Jual</th>
                        <th scope="col" class="text-end">Total Biaya</th>
                        <th scope="col" class="text-end">Laba Bersih</th>
                        <th scope="col" class="text-end">Margin</th>
                        <th scope="col" class="text-end">BEP</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($scenarios as $sc)
                        <tr>
                            <td class="fw-semibold">{{ $sc['name'] }}</td>
                            <td class="text-end tabular-nums">{{ $sc['pax'] }}</td>
                            <td class="text-end tabular-nums">Rp {{ number_format($sc['selling_price'], 0, ',', '.') }}</td>
                            <td class="text-end tabular-nums">Rp {{ number_format($sc['total_cost'], 0, ',', '.') }}</td>
                            <td class="text-end tabular-nums">Rp {{ number_format($sc['net_profit'], 0, ',', '.') }}</td>
                            <td class="text-end tabular-nums">{{ number_format($sc['margin_pct'], 1) }}%</td>
                            <td class="text-end tabular-nums fw-bold">{{ $sc['bep_pax'] ?? '-' }} pax</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if($readinessLaunch)
        <h3 class="h6 fw-bold mb-2">Status Hard Gates (Launch Readiness)</h3>
        <div class="row g-2 mb-4">
            @foreach($readinessLaunch['gates'] as $gate)
                <div class="col-md-6">
                    <div class="border rounded p-2 d-flex justify-content-between align-items-start gap-2">
                        <div class="small">
                            <strong>{{ $gate['label'] }}</strong>
                            <div class="text-muted">{{ $gate['detail'] }}</div>
                        </div>
                        <span class="badge {{ $gate['passed'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                            {{ $gate['passed'] ? 'PASS' : 'FAIL' }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if($testingAnalytics && $testingAnalytics['response_count'] > 0)
        <h3 class="h6 fw-bold mb-2">Hasil Market Testing &amp; IPA</h3>
        <p class="small text-muted tabular-nums">
            Responden: <strong>{{ $testingAnalytics['response_count'] }}</strong> &bull;
            Satisfaction: <strong>{{ $testingAnalytics['avg_satisfaction'] }}/5</strong> &bull;
            Perceived Value: <strong>{{ $testingAnalytics['avg_perceived_value'] }}/5</strong> &bull;
            Revisit Intention: <strong>{{ $testingAnalytics['avg_revisit_intention'] }}/5</strong>
        </p>
    @endif
</div>
@endsection
