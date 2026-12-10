@if($package)
<div class="row g-4">
    <div class="col-lg-5">
        <h2 class="h5 fw-bold mb-3">Konfigurasi Paket &amp; Inklusi (UC05)</h2>
        <form method="POST" action="{{ route('packages.update', $package) }}" class="border rounded-3 p-3 bg-light mb-4">
            @csrf
            <div class="mb-2">
                <label class="form-label small fw-semibold">Nama Paket</label>
                <input type="text" name="name" class="form-control form-control-sm" value="{{ $package->name }}" @disabled(!$canEdit) required>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-6">
                    <label class="form-label small fw-semibold">Target Kapasitas (Pax)</label>
                    <input type="number" name="planned_pax" class="form-control form-control-sm tabular-nums" value="{{ $package->planned_pax }}" min="1" @disabled(!$canEdit) required>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Durasi Total (Menit)</label>
                    <input type="number" name="duration_min" class="form-control form-control-sm tabular-nums" value="{{ $package->duration_min }}" min="30" @disabled(!$canEdit) required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Inklusi Layanan (pisahkan koma)</label>
                <textarea name="inclusions_text" rows="2" class="form-control form-control-sm" @disabled(!$canEdit)>{{ implode(', ', $package->service_inclusions ?? []) }}</textarea>
            </div>
            @if($canEdit)
                <button type="submit" class="btn btn-td-primary btn-sm">Perbarui Paket</button>
            @endif
        </form>

        <div class="border rounded-3 p-3 bg-white">
            <h3 class="h6 fw-bold mb-2">Ringkasan Bottleneck Kapasitas</h3>
            @php
                $totalItinMin = $package->itineraryItems->sum('duration_min');
                $minLimit = $package->itineraryItems->min('capacity_limit') ?? 0;
                $utilPct = $minLimit > 0 ? round(($package->planned_pax / $minLimit) * 100, 1) : 0;
            @endphp
            <div class="d-flex justify-content-between small mb-1">
                <span>Planned Pax vs Min Bottleneck</span>
                <strong class="tabular-nums">{{ $package->planned_pax }} / {{ $minLimit }} pax ({{ $utilPct }}%)</strong>
            </div>
            <div class="progress mb-3" style="height: 10px;">
                <div class="progress-bar {{ $utilPct <= 90 && $minLimit >= $package->planned_pax ? 'bg-success' : 'bg-danger' }}"
                     style="width: {{ min(100, $utilPct) }}%"></div>
            </div>
            <div class="d-flex justify-content-between small text-muted">
                <span>Total Durasi Itinerary:</span>
                <span class="fw-semibold text-dark tabular-nums">{{ $totalItinMin }} / {{ $package->duration_min }} menit</span>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0">Susunan Itinerary &amp; Kapasitas Titik Layanan</h2>
            <span class="badge bg-light text-dark border tabular-nums">{{ $package->itineraryItems->count() }} aktivitas</span>
        </div>

        <div class="table-responsive mb-4">
            <table class="table table-sm td-table border rounded-3">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Aktivitas &amp; Lokasi</th>
                        <th scope="col">Stakeholder</th>
                        <th scope="col" class="text-end">Durasi</th>
                        <th scope="col" class="text-end">Batas Pax</th>
                        <th scope="col" class="text-end">Utilisasi</th>
                        @if($canEdit)<th scope="col" class="text-end">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($package->itineraryItems as $item)
                        @php
                            $u = $item->capacity_limit > 0 ? round(($package->planned_pax / $item->capacity_limit) * 100, 1) : 100;
                        @endphp
                        <tr>
                            <td class="tabular-nums fw-semibold">{{ $item->sequence }}</td>
                            <td>
                                <div class="fw-semibold">{{ $item->activity }}</div>
                                <div class="small text-muted"><i class="bi bi-pin-map me-1"></i>{{ $item->location }}</div>
                            </td>
                            <td class="small">{{ $item->stakeholder?->name ?? 'Internal' }}</td>
                            <td class="text-end tabular-nums">{{ $item->duration_min }} mnt</td>
                            <td class="text-end tabular-nums">{{ $item->capacity_limit }} pax</td>
                            <td class="text-end tabular-nums">
                                <span class="badge {{ $u <= 90 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $u }}%</span>
                            </td>
                            @if($canEdit)
                                <td class="text-end">
                                    <form method="POST" action="{{ route('itinerary.destroy', $item) }}" onsubmit="return confirm('Hapus aktivitas ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canEdit ? 7 : 6 }}" class="text-center text-muted py-3">Belum ada item itinerary.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($canEdit)
            <form method="POST" action="{{ route('packages.itinerary.store', $package) }}" class="border rounded-3 p-3 bg-light">
                @csrf
                <h3 class="h6 fw-bold mb-2">Tambah Aktivitas Itinerary</h3>
                <div class="row g-2">
                    <div class="col-md-6">
                        <input type="text" name="activity" class="form-control form-control-sm" placeholder="Nama aktivitas" required>
                    </div>
                    <div class="col-md-6">
                        <input type="text" name="location" class="form-control form-control-sm" placeholder="Lokasi titik layanan" required>
                    </div>
                    <div class="col-md-5">
                        <select name="stakeholder_id" class="form-select form-select-sm">
                            <option value="">-- Internal / Tanpa Mitra --</option>
                            @foreach($stakeholders as $sh)
                                <option value="{{ $sh->id }}">{{ $sh->name }} ({{ $sh->type }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="number" name="duration_min" class="form-control form-control-sm tabular-nums" placeholder="Durasi (mnt)" value="60" min="5" required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="capacity_limit" class="form-control form-control-sm tabular-nums" placeholder="Max Pax" value="12" min="1" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-td-primary btn-sm w-100">Tambah</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>
@endif
