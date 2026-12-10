@extends('layouts.app')
@section('title', $product->name . ' — TOURDEV')

@section('content')
@php
    $meta = $version->statusMeta();
    $bestScenario = collect($scenariosEval)->sortByDesc('margin_pct')->first();
    $gateCollection = collect($launchReadiness['gates'] ?? $pilotReadiness['gates'] ?? []);
    $passedGateCount = $gateCollection->where('passed', true)->count();
    $totalGateCount = $gateCollection->count();
@endphp

{{-- Header Card --}}
<div class="td-card p-3 p-lg-4 mb-3">
    <div class="row g-3 align-items-center">
        <div class="col-md-3 col-lg-2">
            <img src="{{ asset($version->design?->prototype_image ?: $product->cover_image ?: ($product->destination->image_path ?: 'images/prototypes/ecotrail.jpg')) }}"
                 alt="{{ $product->name }}" class="td-media-cover" style="height: 120px;">
        </div>
        <div class="col-md-9 col-lg-10">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                        <span class="badge bg-light text-dark border tabular-nums">Versi v{{ $version->version_no }}</span>
                        @if($version->isLocked())
                            <span class="badge bg-dark-subtle text-dark border"><i class="bi bi-lock-fill me-1"></i>Immutable</span>
                        @endif
                        @if($product->archived_at)
                            <span class="badge bg-secondary">Diarsipkan</span>
                        @endif
                    </div>
                    <h1 class="h4 fw-bold mb-1">{{ $product->name }}</h1>
                    <div class="small text-muted">
                        <i class="bi bi-geo-alt-fill text-danger me-1"></i>{{ $product->destination->name }} ({{ $product->destination->region }})
                        <span class="mx-2">&bull;</span>
                        Owner: <strong class="text-dark">{{ $product->owner->name }}</strong>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="GET" action="{{ route('products.show', $product) }}" class="d-flex align-items-center gap-1">
                        <input type="hidden" name="tab" value="{{ $activeTab }}">
                        <select name="version" class="form-select form-select-sm tabular-nums" onchange="this.form.submit()" aria-label="Pilih Versi">
                            @foreach($product->versions as $v)
                                <option value="{{ $v->id }}" @selected($v->id === $version->id)>
                                    v{{ $v->version_no }} ({{ $v->statusMeta()['label'] }})
                                </option>
                            @endforeach
                        </select>
                    </form>

                    @if($user->canEditProduct($product) || $user->isAdmin())
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editProductModal" title="Ubah Info Produk">
                            <i class="bi bi-pencil"></i>
                        </button>
                    @endif

                    @if($user->canEditProduct($product))
                        <form method="POST" action="{{ route('versions.revision', $version) }}" onsubmit="return confirm('Buat versi revisi baru (v{{ $product->versions->max('version_no') + 1 }})? Persetujuan & token versi lama tidak akan diwariskan.');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-td-outline">
                                <i class="bi bi-layers-half me-1"></i>Buat Revisi
                            </button>
                        </form>
                    @endif

                    <div class="btn-group btn-group-sm">
                        <a href="{{ route('reports.show', $version) }}" class="btn btn-outline-secondary">
                            <i class="bi bi-file-text me-1"></i>Laporan
                        </a>
                        <a href="{{ route('reports.pdf', $version) }}" class="btn btn-outline-secondary" title="Ekspor PDF">
                            <i class="bi bi-file-earmark-pdf text-danger"></i> PDF
                        </a>
                        <a href="{{ route('reports.xlsx', $version) }}" class="btn btn-outline-secondary" title="Ekspor Excel">
                            <i class="bi bi-file-earmark-excel text-success"></i> XLSX
                        </a>
                    </div>
                </div>
            </div>

            <p class="small text-muted mb-0">{{ $product->description }}</p>
        </div>
    </div>
</div>

{{-- Balanced 4 KPI Summary Strip --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="td-kpi-card py-2 px-3">
            <div class="small text-muted">Target Kapasitas</div>
            <div class="fs-5 fw-bold tabular-nums">{{ $package?->planned_pax ?? 0 }} <span class="fs-6 fw-normal text-muted">pax / {{ $package?->duration_min ?? 0 }} mnt</span></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="td-kpi-card py-2 px-3">
            <div class="small text-muted">Margin Terbaik / BEP</div>
            <div class="fs-5 fw-bold tabular-nums">
                {{ $bestScenario ? number_format($bestScenario['margin_pct'], 1).'%' : '—' }}
                <span class="fs-6 fw-normal text-muted">• BEP {{ $bestScenario['bep_pax'] ?? '—' }} pax</span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="td-kpi-card py-2 px-3">
            <div class="small text-muted">Skor Uji Pasar</div>
            <div class="fs-5 fw-bold tabular-nums">
                {{ $testingAnalytics ? number_format($testingAnalytics['avg_satisfaction'], 2).' / 5.0' : 'Belum ada' }}
                <span class="fs-6 fw-normal text-muted">({{ $testingAnalytics['response_count'] ?? 0 }} resp)</span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="td-kpi-card py-2 px-3">
            <div class="small text-muted">Kesiapan Hard Gates</div>
            <div class="fs-5 fw-bold tabular-nums {{ $passedGateCount === $totalGateCount && $totalGateCount > 0 ? 'text-success' : 'text-warning-emphasis' }}">
                {{ $passedGateCount }} / {{ $totalGateCount }} <span class="fs-6 fw-normal text-muted">lulus</span>
            </div>
        </div>
    </div>
</div>

{{-- Workspace Tabs --}}
<div class="td-card overflow-hidden">
    <ul class="nav td-tabs border-bottom px-3 bg-white flex-nowrap overflow-auto" role="tablist">
        @php
            $tabs = [
                'overview' => ['icon' => 'bi-lightbulb', 'label' => '1. Pasar & Desain (UC03-04)'],
                'package' => ['icon' => 'bi-signpost-split', 'label' => '2. Paket & Kapasitas (UC05)'],
                'finance' => ['icon' => 'bi-calculator', 'label' => '3. Finansial & Promosi (UC06-07)'],
                'operations' => ['icon' => 'bi-diagram-3', 'label' => '4. Blueprint, SOP & Risiko (UC08)'],
                'testing' => ['icon' => 'bi-graph-up', 'label' => '5. Testing, IPA & Benchmark (UC09-10)'],
                'review' => ['icon' => 'bi-shield-check', 'label' => '6. Readiness & Review (UC11)'],
            ];
        @endphp
        @foreach($tabs as $tabKey => $tabInfo)
            <li class="nav-item text-nowrap">
                <a class="nav-link {{ $activeTab === $tabKey ? 'active' : '' }}"
                   href="{{ route('products.show', [$product, 'version' => $version->id, 'tab' => $tabKey]) }}">
                    <i class="bi {{ $tabInfo['icon'] }} me-1"></i>{{ $tabInfo['label'] }}
                </a>
            </li>
        @endforeach
    </ul>

    <div class="p-3 p-lg-4">
        @if($activeTab === 'overview')
            @include('products.tabs.overview')
        @elseif($activeTab === 'package')
            @include('products.tabs.package')
        @elseif($activeTab === 'finance')
            @include('products.tabs.finance')
        @elseif($activeTab === 'operations')
            @include('products.tabs.operations')
        @elseif($activeTab === 'testing')
            @include('products.tabs.testing')
        @elseif($activeTab === 'review')
            @include('products.tabs.review')
        @endif
    </div>
</div>

@if($user->canEditProduct($product) || $user->isAdmin())
<div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold">Edit Informasi Produk</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Produk</label>
                        <input type="text" name="name" class="form-control" value="{{ $product->name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Deskripsi</label>
                        <textarea name="description" rows="3" class="form-control" required>{{ $product->description }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Ganti Foto Sampul (Opsional)</label>
                        <input type="file" name="cover_image" class="form-control" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="document.getElementById('archiveProductForm').submit()">
                        {{ $product->archived_at ? 'Pulihkan Arsip' : 'Arsipkan Produk' }}
                    </button>
                    <div>
                        <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-td-primary">Simpan</button>
                    </div>
                </div>
            </form>
            <form id="archiveProductForm" method="POST" action="{{ route('products.archive', $product) }}" class="d-none">@csrf</form>
        </div>
    </div>
</div>
@endif
@endsection
