@extends('layouts.app')
@section('title', 'Produk Wisata — TOURDEV')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <div class="text-uppercase fw-bold small" style="color: var(--td-orange);">KATALOG &amp; WORKSPACE PRODUK</div>
        <h1 class="h3 fw-bold mb-1">Daftar Produk Wisata</h1>
        <p class="text-muted small mb-0">Setiap developer dan evaluator hanya mengakses produk sesuai penugasan aktif.</p>
    </div>
    @if($user->isDeveloper() || $user->isAdmin())
        <button class="btn btn-td-primary" data-bs-toggle="modal" data-bs-target="#newProductModal">
            <i class="bi bi-plus-lg me-1"></i> Buat Produk &amp; Versi Draft
        </button>
    @endif
</div>

{{-- Search & Filter Bar --}}
<form method="GET" action="{{ route('products.index') }}" class="td-card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Cari Produk</label>
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Nama atau deskripsi produk...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Destinasi</label>
            <select name="destination_id" class="form-select form-select-sm">
                <option value="">Semua Destinasi</option>
                @foreach($destinations as $dest)
                    <option value="{{ $dest->id }}" @selected((string)$destFilter === (string)$dest->id)>{{ $dest->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Status Versi</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="draft" @selected($statusFilter === 'draft')>Draft</option>
                <option value="pilot_submitted" @selected($statusFilter === 'pilot_submitted')>Pilot Pending</option>
                <option value="pilot_approved" @selected($statusFilter === 'pilot_approved')>Pilot Approved</option>
                <option value="final_submitted" @selected($statusFilter === 'final_submitted')>Final Pending</option>
                <option value="approved" @selected($statusFilter === 'approved')>Approved</option>
                <option value="revision_required" @selected($statusFilter === 'revision_required')>Revision Required</option>
            </select>
        </div>
        <div class="col-md-1">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="archived" value="1" id="showArchived" @checked($showArchived)>
                <label class="form-check-label small" for="showArchived">Arsip</label>
            </div>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-td-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </div>
</form>

<div class="row g-3">
    @forelse($products as $product)
        @php
            $ver = $product->latestVersion;
            $meta = $ver ? $ver->statusMeta() : ['label' => 'Draft', 'class' => 'bg-light text-dark'];
        @endphp
        <div class="col-md-6 col-xl-4">
            <div class="td-card p-3 h-100 d-flex flex-column">
                <img src="{{ asset($product->cover_image ?: ($product->destination->image_path ?: 'images/prototypes/ecotrail.jpg')) }}"
                     alt="{{ $product->name }}" class="td-media-cover mb-3" style="height: 190px;">

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                    <span class="small fw-semibold text-muted tabular-nums">Versi v{{ $ver?->version_no ?? 1 }}</span>
                </div>

                <h2 class="h5 fw-bold mb-1">{{ $product->name }}</h2>
                <div class="small text-muted mb-2">
                    <i class="bi bi-geo-alt-fill text-danger me-1"></i>{{ $product->destination->name }} ({{ $product->destination->region }})
                </div>
                <p class="small text-muted flex-grow-1 mb-3">{{ str()->limit($product->description, 130) }}</p>

                <div class="border-top pt-2 mb-3 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Owner Developer:</span>
                        <span class="fw-semibold">{{ $product->owner->name }}</span>
                    </div>
                    <div class="d-flex justify-content-between mt-1">
                        <span class="text-muted">Anggota Tim:</span>
                        <span class="tabular-nums">{{ $product->members->count() }} orang</span>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <a href="{{ route('products.show', $product) }}" class="btn btn-td-primary btn-sm flex-grow-1">
                        <i class="bi bi-kanban me-1"></i> Buka Workspace
                    </a>
                    @if($ver)
                        <a href="{{ route('reports.show', $ver) }}" class="btn btn-outline-secondary btn-sm" title="Lihat Laporan">
                            <i class="bi bi-file-earmark-bar-graph"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="td-card p-5 text-center text-muted">
                Tidak ada produk wisata yang cocok dengan filter atau penugasan akun Anda.
            </div>
        </div>
    @endforelse
</div>

@if($user->isDeveloper() || $user->isAdmin())
<div class="modal fade" id="newProductModal" tabindex="-1" aria-labelledby="newProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold" id="newProductModalLabel">Buat Produk Wisata Baru (v1 Draft)</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Destinasi</label>
                        <select name="destination_id" class="form-select" required>
                            @foreach($destinations as $dest)
                                <option value="{{ $dest->id }}">{{ $dest->name }} — {{ $dest->region }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Evaluator Ditugaskan (Opsional)</label>
                        <select name="evaluator_id" class="form-select">
                            <option value="">-- Pilih Evaluator --</option>
                            @foreach($evaluators as $ev)
                                <option value="{{ $ev->id }}">{{ $ev->name }} ({{ '@' . $ev->username }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Nama Produk Wisata</label>
                        <input type="text" name="name" class="form-control" placeholder="contoh: Culinary Spice Walk Ubud" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                        <textarea name="description" rows="3" class="form-control" required placeholder="Jelaskan konsep inti, daya tarik lokal, dan nilai pengalaman..."></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Target Kapasitas (Pax)</label>
                        <input type="number" name="planned_pax" class="form-control tabular-nums" value="10" min="1" max="500" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Durasi Paket (Menit)</label>
                        <input type="number" name="duration_min" class="form-control tabular-nums" value="240" min="30" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Foto Sampul (Opsional)</label>
                        <input type="file" name="cover_image" class="form-control" accept="image/*">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-td-primary">Buat Produk &amp; v1 Draft</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
