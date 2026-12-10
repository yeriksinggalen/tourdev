<div class="row g-4">
    {{-- Left: Experience Design & Prototype (UC04) --}}
    <div class="col-lg-7">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0">Experience Design, USP &amp; Prototype (UC04)</h2>
            <div class="d-flex align-items-center gap-2">
                @if($version->design?->prototype_ref)
                    <span class="badge bg-light text-dark border font-monospace">{{ $version->design->prototype_ref }}</span>
                @endif
                @if($version->design?->prototype_file)
                    <a href="{{ route('evidence.download', ['type' => 'prototype', 'id' => $version->design->id]) }}" class="btn btn-xs btn-sm btn-outline-primary py-0 px-2">
                        <i class="bi bi-download me-1"></i>Berkas Prototype
                    </a>
                @endif
            </div>
        </div>

        @if($version->design?->prototype_image)
            <div class="mb-3 position-relative">
                <img src="{{ asset($version->design->prototype_image) }}" alt="Prototype {{ $product->name }}" class="td-media-cover" style="height: 250px;">
                <span class="position-absolute bottom-0 start-0 m-2 badge bg-dark bg-opacity-75">Visual Prototype • v{{ $version->version_no }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('versions.design.update', $version) }}" enctype="multipart/form-data" class="border rounded-3 p-3 bg-light mb-4">
            @csrf
            <div class="mb-3">
                <label class="form-label small fw-semibold">Konsep Pengalaman (Concept)</label>
                <textarea name="concept" rows="2" class="form-control" @disabled(!$canEdit) required>{{ $version->design?->concept }}</textarea>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Unique Selling Proposition (USP)</label>
                    <textarea name="usp" rows="3" class="form-control" @disabled(!$canEdit) required>{{ $version->design?->usp }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Value Proposition</label>
                    <textarea name="value_proposition" rows="3" class="form-control" @disabled(!$canEdit) required>{{ $version->design?->value_proposition }}</textarea>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Inovasi Model Bisnis</label>
                    <input type="text" name="innovation_model" class="form-control" value="{{ $version->design?->innovation['model'] ?? '' }}" @disabled(!$canEdit)>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Inovasi Keberlanjutan</label>
                    <input type="text" name="innovation_sustainability" class="form-control" value="{{ $version->design?->innovation['sustainability'] ?? '' }}" @disabled(!$canEdit)>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Referensi Prototype</label>
                    <input type="text" name="prototype_ref" class="form-control" value="{{ $version->design?->prototype_ref }}" @disabled(!$canEdit)>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Foto Prototype (JPG/PNG)</label>
                    <input type="file" name="prototype_image" class="form-control" accept="image/*" @disabled(!$canEdit)>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Dokumen Prototype (Private)</label>
                    <input type="file" name="prototype_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.docx" @disabled(!$canEdit)>
                </div>
            </div>
            @if($canEdit)
                <button type="submit" class="btn btn-td-primary btn-sm">
                    <i class="bi bi-save me-1"></i> Simpan Experience Design
                </button>
            @endif
        </form>

        {{-- Customer Journey Map + Editor --}}
        <div>
            <h3 class="h6 fw-bold mb-2">Customer Journey Map</h3>
            <div class="row g-2 mb-3">
                @forelse($version->design?->journey ?? [] as $idx => $step)
                    <div class="col-md-6">
                        <div class="border rounded-3 p-2 bg-white h-100 d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="small fw-bold" style="color: var(--td-orange);">{{ $step['stage'] ?? 'Stage' }}</div>
                                <div class="small text-muted">{{ $step['experience'] ?? '' }}</div>
                            </div>
                            @if($canEdit)
                                <form method="POST" action="{{ route('versions.journey.destroy', [$version, $idx]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus Tahap"><i class="bi bi-x-circle"></i></button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-12"><div class="small text-muted">Belum ada tahapan Customer Journey.</div></div>
                @endforelse
            </div>

            @if($canEdit)
                <form method="POST" action="{{ route('versions.journey.store', $version) }}" class="border rounded-3 p-2 bg-light">
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-4"><input type="text" name="stage" class="form-control form-control-sm" placeholder="Tahap (mis. Arrival)" required></div>
                        <div class="col-md-6"><input type="text" name="experience" class="form-control form-control-sm" placeholder="Pengalaman wisatawan" required></div>
                        <div class="col-md-2"><button type="submit" class="btn btn-td-outline btn-sm w-100">Tambah</button></div>
                    </div>
                </form>
            @endif
        </div>
    </div>

    {{-- Right: Market Analysis (UC03) & Destination Map --}}
    <div class="col-lg-5">
        <h2 class="h5 fw-bold mb-3">Analisis Pasar &amp; Segmen (UC03)</h2>

        @foreach($version->marketAnalyses as $ma)
            <div class="border rounded-3 p-3 mb-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <strong class="small">{{ $ma->segment->name }}</strong>
                    <div class="d-flex align-items-center gap-1">
                        <span class="td-sim-pill">{{ strtoupper($ma->source_type) }}</span>
                        @if($canEdit)
                            <form method="POST" action="{{ route('market-analysis.destroy', $ma) }}" onsubmit="return confirm('Hapus analisis pasar ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-link text-danger p-0 ms-1" title="Hapus"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
                    </div>
                </div>
                <p class="small text-muted mb-2">{{ $ma->needs }}</p>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small tabular-nums text-dark">
                    <span>Trip/bln: <strong>{{ $ma->demand_assumptions['monthly_departures'] ?? '-' }}</strong> &bull; Avg Pax: <strong>{{ $ma->demand_assumptions['avg_group_pax'] ?? '-' }}</strong></span>
                    <span class="text-muted">
                        {{ $ma->evidence_ref ?? '' }}
                        @if($ma->evidence_file)
                            <a href="{{ route('evidence.download', ['type' => 'market-analysis', 'id' => $ma->id]) }}" class="ms-1 text-primary text-decoration-none"><i class="bi bi-paperclip"></i> Unduh</a>
                        @endif
                    </span>
                </div>
            </div>
        @endforeach

        @if($canEdit)
            <form method="POST" action="{{ route('versions.market-analysis.store', $version) }}" enctype="multipart/form-data" class="border rounded-3 p-3 bg-light mb-4">
                @csrf
                <h3 class="h6 fw-bold mb-2">Tambah Analisis Segmen Pasar</h3>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Segmen Pasar</label>
                    <select name="segment_id" class="form-select form-select-sm" required>
                        @foreach($segments as $seg)
                            <option value="{{ $seg->id }}">{{ $seg->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kebutuhan Spesifik Wisatawan</label>
                    <textarea name="needs" rows="2" class="form-control form-control-sm" required></textarea>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Trip / Bln</label>
                        <input type="number" name="monthly_departures" class="form-control form-control-sm tabular-nums" value="10" min="1" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Avg Pax</label>
                        <input type="number" name="avg_group_pax" class="form-control form-control-sm tabular-nums" value="8" min="1" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Sumber Data</label>
                        <select name="source_type" class="form-select form-select-sm">
                            <option value="actual">Actual / Survei</option>
                            <option value="pilot">Pilot</option>
                            <option value="secondary">Data Sekunder</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Referensi Bukti</label>
                        <input type="text" name="evidence_ref" class="form-control form-control-sm" placeholder="No. Dokumen / Survei">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Berkas Bukti (Private)</label>
                        <input type="file" name="evidence_file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.docx,.xlsx">
                    </div>
                </div>
                <button type="submit" class="btn btn-td-primary btn-sm w-100">Simpan Analisis Pasar</button>
            </form>
        @endif

        <h3 class="h6 fw-bold mb-2">Lokasi Destinasi &amp; Daya Dukung</h3>
        <div id="productDestMap" class="td-map-box" style="height: 220px;"></div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const lat = {{ $product->destination->latitude }};
    const lng = {{ $product->destination->longitude }};
    const map = L.map('productDestMap').setView([lat, lng], 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);
    L.marker([lat, lng]).addTo(map).bindPopup(@json($product->destination->name)).openPopup();
});
</script>
@endpush
