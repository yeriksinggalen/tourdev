@extends('layouts.app')
@section('title', 'Dashboard — TOURDEV')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="text-uppercase fw-bold small" style="color: var(--td-orange); letter-spacing: 0.05em;">
            TOURDEV / {{ strtoupper($user->role?->name ?? 'WORKSPACE') }}
        </div>
        <h1 class="h3 fw-bold mb-1">Dashboard Pengembangan Produk Wisata</h1>
        <p class="text-muted small mb-0">Ringkasan pipeline versi produk, indikator finansial, respons uji pasar, dan sebaran destinasi.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('products.index') }}" class="btn btn-td-primary">
            <i class="bi bi-compass me-1"></i> Kelola Produk ({{ $products->count() }})
        </a>
        @if($openTests->isNotEmpty())
            <a href="{{ route('respondent.entry') }}" class="btn btn-td-outline">
                <i class="bi bi-ui-checks me-1"></i> Uji Token ({{ $openTests->count() }})
            </a>
        @endif
    </div>
</div>

{{-- Balanced 4 KPI Cards --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="td-kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small fw-semibold text-muted">Produk Terjangkau</span>
                <span class="td-kpi-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-briefcase"></i></span>
            </div>
            <div class="fs-3 fw-bold tabular-nums">{{ $products->count() }}</div>
            <div class="small text-muted mt-1">
                <span class="text-success fw-semibold tabular-nums">{{ $statusCounts['approved'] }}</span> approved •
                <span class="text-info fw-semibold tabular-nums">{{ $statusCounts['pilot_approved'] }}</span> pilot aktif
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="td-kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small fw-semibold text-muted">Rata-Rata Margin Terbaik</span>
                <span class="td-kpi-icon bg-success-subtle text-success"><i class="bi bi-graph-up-arrow"></i></span>
            </div>
            <div class="fs-3 fw-bold tabular-nums">{{ number_format($avgMargin, 1) }}%</div>
            <div class="small text-muted mt-1">Parameter ambang min: <span class="fw-semibold tabular-nums">15.0%</span></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="td-kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small fw-semibold text-muted">Kepuasan Uji Pasar</span>
                <span class="td-kpi-icon bg-primary-subtle text-primary"><i class="bi bi-star-fill"></i></span>
            </div>
            <div class="fs-3 fw-bold tabular-nums">{{ number_format($avgSatisfaction, 2) }} <span class="fs-6 fw-normal text-muted">/ 5.0</span></div>
            <div class="small text-muted mt-1">Dari <span class="fw-semibold tabular-nums">{{ $responseCount }}</span> respons uji pasar</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="td-kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small fw-semibold text-muted">Antrian Review Evaluator</span>
                <span class="td-kpi-icon bg-danger-subtle text-danger"><i class="bi bi-shield-check"></i></span>
            </div>
            <div class="fs-3 fw-bold tabular-nums">{{ $pendingReviewCount }}</div>
            <div class="small text-muted mt-1">Versi menunggu keputusan Pilot / Launch</div>
        </div>
    </div>
</div>

{{-- Charts Row (Balanced 3 Columns) --}}
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="td-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">Status Pipeline Versi</h2>
                <span class="badge bg-light text-dark border">UC11</span>
            </div>
            <div class="td-chart-box">
                <canvas id="pipelineChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="td-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">Margin (%) vs Rasio BEP (%)</h2>
                <span class="badge bg-light text-dark border">UC06</span>
            </div>
            <div class="td-chart-box">
                <canvas id="financeOverviewChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="td-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">Funnel Promosi &amp; Konversi</h2>
                <span class="badge bg-light text-dark border">UC07</span>
            </div>
            <div class="td-chart-box">
                <canvas id="funnelChart"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- Products Visual Grid + Destination Map --}}
<div class="row g-3 mb-4">
    <div class="col-xl-7">
        <div class="td-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Produk Wisata Sesuai Penugasan</h2>
                <a href="{{ route('products.index') }}" class="small fw-semibold text-decoration-none" style="color: var(--td-orange);">Lihat semua &rarr;</a>
            </div>

            <div class="row g-3">
                @forelse($products as $product)
                    @php
                        $ver = $product->latestVersion;
                        $meta = $ver ? $ver->statusMeta() : ['label' => 'No Version', 'class' => 'bg-light text-dark'];
                        $pkg = $ver?->packages->first();
                    @endphp
                    <div class="col-md-6">
                        <div class="border rounded-3 p-2 h-100 d-flex flex-column bg-white">
                            <img src="{{ asset($product->cover_image ?: ($product->destination->image_path ?: 'images/prototypes/ecotrail.jpg')) }}"
                                 alt="{{ $product->name }}" class="td-media-cover mb-2" style="height: 145px;">
                            <div class="px-1 flex-grow-1 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                                    <span class="badge {{ $meta['class'] }}" style="font-size: 0.7rem;">{{ $meta['label'] }}</span>
                                    <span class="small text-muted tabular-nums">v{{ $ver?->version_no ?? 1 }}</span>
                                </div>
                                <h3 class="h6 fw-bold mb-1">{{ $product->name }}</h3>
                                <div class="small text-muted mb-2">
                                    <i class="bi bi-geo-alt me-1"></i>{{ $product->destination->name }}
                                </div>
                                <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top">
                                    <span class="small text-muted tabular-nums">
                                        {{ $pkg ? $pkg->planned_pax.' pax • '.$pkg->duration_min.' mnt' : 'Draft' }}
                                    </span>
                                    <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-td-outline">Buka Workspace</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="p-4 text-center text-muted border rounded-3">Belum ada produk yang ditugaskan kepada akun Anda.</div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="td-card p-3 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">Peta Destinasi &amp; Inventaris</h2>
                <span class="small text-muted">{{ $destinations->count() }} lokasi</span>
            </div>
            <div id="destinationMap" class="td-map-box mb-3"></div>
            <div class="d-flex flex-column gap-2">
                @foreach($destinations as $dest)
                    <div class="d-flex align-items-center gap-2 p-2 rounded-3 bg-light border">
                        <img src="{{ asset($dest->image_path ?: 'images/destinations/penglipuran.jpg') }}" alt="{{ $dest->name }}" class="td-media-thumb">
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold small text-truncate">{{ $dest->name }}</div>
                            <div class="text-muted" style="font-size: 0.76rem;">{{ $dest->region }}</div>
                        </div>
                        <span class="badge bg-white text-dark border tabular-nums">{{ $dest->products_count }} produk</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

{{-- Recent Audit Logs --}}
<div class="td-card p-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h6 fw-bold mb-0">Jejak Audit Aktivitas Terbaru</h2>
        <span class="small text-muted">Transparansi versi &amp; keputusan</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm td-table mb-0">
            <thead>
                <tr>
                    <th scope="col">Waktu</th>
                    <th scope="col">Pengguna</th>
                    <th scope="col">Aksi</th>
                    <th scope="col">Objek</th>
                    <th scope="col" class="text-end">Versi ID</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentLogs as $log)
                    <tr>
                        <td class="text-muted tabular-nums">{{ $log->created_at?->format('d M Y H:i') }}</td>
                        <td class="fw-semibold">{{ $log->user?->username ?? 'respondent/token' }}</td>
                        <td><span class="badge bg-light text-dark border font-monospace">{{ $log->action }}</span></td>
                        <td>{{ $log->object_type }} #{{ $log->object_id ?? '-' }}</td>
                        <td class="text-end tabular-nums">{{ $log->version_id ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada aktivitas tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const statusData = @json($statusCounts);
    new Chart(document.getElementById('pipelineChart'), {
        type: 'doughnut',
        data: {
            labels: ['Approved', 'Pilot Aktif', 'Menunggu Review', 'Draft', 'Perlu Revisi'],
            datasets: [{
                data: [statusData.approved, statusData.pilot_approved, statusData.in_review, statusData.draft, statusData.revision],
                backgroundColor: ['#16A34A', '#2563EB', '#D97706', '#94A3B8', '#DC2626'],
                borderWidth: 2,
                borderColor: '#FFFFFF'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
            cutout: '64%'
        }
    });

    const finData = @json($financeChart);
    new Chart(document.getElementById('financeOverviewChart'), {
        type: 'bar',
        data: {
            labels: finData.labels,
            datasets: [
                { label: 'Margin (%)', data: finData.margins, backgroundColor: '#EA580C', borderRadius: 6 },
                { label: 'Rasio BEP / Target Pax (%)', data: finData.bep_ratios, backgroundColor: '#2563EB', borderRadius: 6 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, max: 100 } },
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
        }
    });

    const funnel = @json($campaignFunnel);
    new Chart(document.getElementById('funnelChart'), {
        type: 'bar',
        data: {
            labels: ['Impressions (÷100)', 'Clicks', 'Booking Interests'],
            datasets: [{
                label: 'Jumlah',
                data: [Math.round(funnel.impressions / 100), funnel.clicks, funnel.booking_interests],
                backgroundColor: ['#64748B', '#D97706', '#0F766E'],
                borderRadius: 6
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true } }
        }
    });

    // Leaflet Map
    const destinations = @json($destinations);
    const map = L.map('destinationMap').setView([-8.35, 116.5], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const bounds = [];
    destinations.forEach((d) => {
        if (d.latitude && d.longitude) {
            const marker = L.marker([d.latitude, d.longitude]).addTo(map);
            marker.bindPopup(`<strong>${d.name}</strong><br><small>${d.region}</small><br><span style="color:#EA580C">${d.products_count} produk</span>`);
            bounds.push([d.latitude, d.longitude]);
        }
    });
    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [30, 30] });
    }
});
</script>
@endpush
