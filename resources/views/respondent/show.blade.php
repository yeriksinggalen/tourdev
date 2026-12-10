@extends('layouts.app')
@section('title', 'Prototype & Feedback — ' . $product->name)

@section('content')
<div class="container py-3 py-lg-4">
    <div class="row g-4">
        {{-- Left: Prototype Showcase --}}
        <div class="col-lg-5">
            <div class="td-card p-3 p-lg-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="td-sim-pill">{{ strtoupper($marketTest->source_type) }} PILOT</span>
                    <span class="small text-muted font-monospace">{{ $plainToken }}</span>
                </div>

                <img src="{{ asset($design?->prototype_image ?: $product->cover_image ?: 'images/prototypes/coffee.jpg') }}"
                     alt="{{ $product->name }}" class="td-media-cover mb-3" style="height: 210px;">

                <h1 class="h4 fw-bold mb-1">{{ $product->name }}</h1>
                <div class="small text-muted mb-3">
                    <i class="bi bi-geo-alt-fill text-danger me-1"></i>{{ $product->destination->name }} &bull;
                    <span class="tabular-nums">{{ $package->duration_min }} menit • maks {{ $package->planned_pax }} pax</span>
                </div>

                <div class="mb-3">
                    <div class="small fw-bold text-uppercase text-muted">Konsep &amp; Keunikan (USP)</div>
                    <p class="small mb-1">{{ $design?->concept }}</p>
                    <p class="small text-muted mb-0"><strong>USP:</strong> {{ $design?->usp }}</p>
                </div>

                <div class="border-top pt-3">
                    <div class="small fw-bold text-uppercase text-muted mb-2">Rangkaian Aktivitas</div>
                    <ol class="ps-3 small mb-0">
                        @foreach($package->itineraryItems as $item)
                            <li class="mb-1"><strong>{{ $item->activity }}</strong> ({{ $item->duration_min }} mnt — {{ $item->location }})</li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>

        {{-- Right: Feedback & IPA Form --}}
        <div class="col-lg-7">
            <div class="td-card p-3 p-lg-4">
                <h2 class="h5 fw-bold mb-1">Formulir Evaluasi Wisatawan / Responden</h2>
                <p class="small text-muted mb-3">{{ $marketTest->title }} — Skala penilaian 1 (Sangat Rendah) hingga 5 (Sangat Tinggi).</p>

                <form method="POST" action="{{ route('respondent.submit', $plainToken) }}">
                    @csrf
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Kepuasan Keseluruhan (1-5)</label>
                            <input type="number" step="0.1" min="1" max="5" name="satisfaction" value="4.5" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Perceived Value / Harga (1-5)</label>
                            <input type="number" step="0.1" min="1" max="5" name="perceived_value" value="4.4" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Niat Berkunjung / Rekomendasi (1-5)</label>
                            <input type="number" step="0.1" min="1" max="5" name="revisit_intention" value="4.6" class="form-control tabular-nums" required>
                        </div>
                    </div>

                    <h3 class="h6 fw-bold mb-2">Penilaian Atribut (Importance vs Performance)</h3>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm td-table border rounded-3">
                            <thead>
                                <tr>
                                    <th scope="col">Atribut Pengalaman</th>
                                    <th scope="col" class="text-center">Kepentingan (1-5)</th>
                                    <th scope="col" class="text-center">Kinerja Prototype (1-5)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($marketTest->instrument_schema['attributes'] ?? [] as $attr)
                                    <tr>
                                        <td class="small fw-semibold">{{ $attr['label'] }}</td>
                                        <td class="text-center">
                                            <select name="attributes[{{ $attr['key'] }}][importance]" class="form-select form-select-sm tabular-nums" required>
                                                @for($i = 5; $i >= 1; $i--)
                                                    <option value="{{ $i }}" @selected($i === 5)>{{ $i }}</option>
                                                @endfor
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <select name="attributes[{{ $attr['key'] }}][performance]" class="form-select form-select-sm tabular-nums" required>
                                                @for($i = 5; $i >= 1; $i--)
                                                    <option value="{{ $i }}" @selected($i === 4)>{{ $i }}</option>
                                                @endfor
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Saran &amp; Catatan Perbaikan</label>
                        <textarea name="comments" rows="3" class="form-control" placeholder="Bagian mana yang paling berkesan atau perlu ditingkatkan?"></textarea>
                    </div>

                    <button type="submit" class="btn btn-td-primary w-100 py-2">
                        <i class="bi bi-send-check me-1"></i> Kirim Feedback Uji Pasar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
