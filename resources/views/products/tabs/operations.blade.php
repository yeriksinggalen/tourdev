@if($package)
<div class="row g-4">
    {{-- Service Blueprint --}}
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h5 fw-bold mb-0">Service Blueprint (UC08)</h2>
            <span class="badge bg-light text-dark border tabular-nums">{{ $package->serviceSteps->count() }} touchpoints</span>
        </div>
        <div class="table-responsive mb-3">
            <table class="table table-sm td-table border rounded-3">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Touchpoint</th>
                        <th scope="col">Frontstage (Wisatawan)</th>
                        <th scope="col">Backstage (Operasional)</th>
                        <th scope="col">Support System</th>
                        @if($canEdit)<th scope="col" class="text-end">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($package->serviceSteps as $step)
                        <tr>
                            <td class="tabular-nums fw-bold">{{ $step->sequence }}</td>
                            <td class="fw-semibold">
                                {{ $step->touchpoint }}
                                @if($step->itineraryItem)
                                    <div class="small text-muted">{{ $step->itineraryItem->activity }}</div>
                                @endif
                            </td>
                            <td class="small">{{ $step->frontstage }}</td>
                            <td class="small">{{ $step->backstage }}</td>
                            <td class="small text-muted">{{ $step->support ?? '-' }}</td>
                            @if($canEdit)
                                <td class="text-end">
                                    <form method="POST" action="{{ route('blueprint.destroy', $step) }}" onsubmit="return confirm('Hapus touchpoint ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canEdit ? 6 : 5 }}" class="text-center text-muted py-3">Belum ada service blueprint.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($canEdit)
            <form method="POST" action="{{ route('packages.blueprint.store', $package) }}" class="border rounded-3 p-3 bg-light">
                @csrf
                <h3 class="h6 fw-bold mb-2">Tambah Touchpoint Service Blueprint</h3>
                <div class="row g-2">
                    <div class="col-md-3"><input type="text" name="touchpoint" class="form-control form-control-sm" placeholder="Nama touchpoint" required></div>
                    <div class="col-md-3"><input type="text" name="frontstage" class="form-control form-control-sm" placeholder="Aksi frontstage" required></div>
                    <div class="col-md-3"><input type="text" name="backstage" class="form-control form-control-sm" placeholder="Aksi backstage" required></div>
                    <div class="col-md-2"><input type="text" name="support" class="form-control form-control-sm" placeholder="Support system"></div>
                    <div class="col-md-1"><button type="submit" class="btn btn-td-primary btn-sm w-100">+</button></div>
                </div>
            </form>
        @endif
    </div>

    {{-- SOP Checklist --}}
    <div class="col-lg-6">
        <h2 class="h5 fw-bold mb-2">Checklist SOP &amp; Verifikasi Bukti</h2>
        <div class="table-responsive mb-3">
            <table class="table table-sm td-table border rounded-3">
                <thead>
                    <tr>
                        <th scope="col">Judul SOP</th>
                        <th scope="col">Status &amp; Bukti</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($package->sopItems as $sop)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $sop->title }}</div>
                                <span class="badge {{ $sop->mandatory ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary' }}" style="font-size: 0.7rem;">
                                    {{ $sop->mandatory ? 'Wajib (Hard Gate)' : 'Opsional' }}
                                </span>
                            </td>
                            <td>
                                @php
                                    $sopBadge = match($sop->status) {
                                        'verified' => 'bg-success-subtle text-success',
                                        'completed' => 'bg-info-subtle text-info-emphasis',
                                        default => 'bg-warning-subtle text-warning-emphasis',
                                    };
                                @endphp
                                <span class="badge {{ $sopBadge }}">{{ strtoupper($sop->status) }}</span>
                                <div class="small text-muted font-monospace mt-1">
                                    {{ $sop->evidence_ref ?? 'Belum ada bukti' }}
                                    @if($sop->evidence_file)
                                        <a href="{{ route('evidence.download', ['type' => 'sop', 'id' => $sop->id]) }}" class="ms-1 text-primary text-decoration-none"><i class="bi bi-paperclip"></i> File</a>
                                    @endif
                                </div>
                            </td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end align-items-center">
                                    @if($canEdit && $sop->status === 'pending')
                                        <form method="POST" action="{{ route('sops.complete', $sop) }}" enctype="multipart/form-data" class="d-flex gap-1 align-items-center">
                                            @csrf
                                            <input type="text" name="evidence_ref" class="form-control form-control-sm" style="max-width: 110px;" placeholder="Ref bukti">
                                            <input type="file" name="evidence_file" class="form-control form-control-sm" style="max-width: 110px;" accept=".pdf,.jpg,.jpeg,.png,.docx">
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Selesai</button>
                                        </form>
                                    @elseif($canEvaluate && $sop->status === 'completed')
                                        <form method="POST" action="{{ route('sops.verify', $sop) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">Verifikasi</button>
                                        </form>
                                    @elseif($sop->verifier)
                                        <span class="small text-muted">by {{ $sop->verifier->username }}</span>
                                    @endif
                                    @if($canEdit)
                                        <form method="POST" action="{{ route('sops.destroy', $sop) }}" onsubmit="return confirm('Hapus SOP ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0 ms-1" title="Hapus"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">Belum ada daftar SOP.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($canEdit)
            <form method="POST" action="{{ route('packages.sops.store', $package) }}" enctype="multipart/form-data" class="border rounded-3 p-3 bg-light">
                @csrf
                <h3 class="h6 fw-bold mb-2">Tambah Item SOP</h3>
                <div class="row g-2 align-items-center">
                    <div class="col-md-6">
                        <input type="text" name="title" class="form-control form-control-sm" placeholder="Judul SOP operasional" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="evidence_ref" class="form-control form-control-sm" placeholder="No. Referensi">
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select form-select-sm">
                            <option value="completed">Selesai</option>
                            <option value="pending">Pending</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <input type="file" name="evidence_file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.docx,.xlsx">
                    </div>
                    <div class="col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="mandatory" value="1" id="sopMandatory" checked>
                            <label class="form-check-label small" for="sopMandatory">SOP Wajib</label>
                        </div>
                    </div>
                    <div class="col-md-2 text-end">
                        <button type="submit" class="btn btn-td-primary btn-sm w-100">Simpan</button>
                    </div>
                </div>
            </form>
        @endif
    </div>

    {{-- Risk Register --}}
    <div class="col-lg-6">
        <h2 class="h5 fw-bold mb-2">Risk Register &amp; Residual Risk</h2>
        <div class="table-responsive mb-3">
            <table class="table table-sm td-table border rounded-3">
                <thead>
                    <tr>
                        <th scope="col">Risiko &amp; Mitigasi</th>
                        <th scope="col" class="text-end">Inherent</th>
                        <th scope="col" class="text-end">Residual</th>
                        <th scope="col">Status</th>
                        @if($canEdit)<th scope="col" class="text-end">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($package->risks as $risk)
                        @php
                            $inh = $risk->inherentScore();
                            $res = $risk->residualScore();
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $risk->description }}</div>
                                <div class="small text-muted">
                                    Mitigasi: {{ $risk->mitigation }}
                                    @if($risk->evidence_file)
                                        <a href="{{ route('evidence.download', ['type' => 'risk', 'id' => $risk->id]) }}" class="ms-1 text-primary text-decoration-none"><i class="bi bi-paperclip"></i> File</a>
                                    @endif
                                </div>
                            </td>
                            <td class="text-end tabular-nums"><span class="badge bg-light text-dark border">{{ $inh }} ({{ $risk->riskLevel($inh) }})</span></td>
                            <td class="text-end tabular-nums">
                                <span class="badge {{ $res >= 12 ? 'bg-danger-subtle text-danger' : ($res >= 6 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success') }}">
                                    {{ $res }} ({{ $risk->riskLevel($res) }})
                                </span>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ strtoupper($risk->status) }}</span></td>
                            @if($canEdit)
                                <td class="text-end">
                                    <form method="POST" action="{{ route('risks.destroy', $risk) }}" onsubmit="return confirm('Hapus entri risiko ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canEdit ? 5 : 4 }}" class="text-center text-muted py-3">Belum ada entri risiko.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($canEdit)
            <form method="POST" action="{{ route('packages.risks.store', $package) }}" enctype="multipart/form-data" class="border rounded-3 p-3 bg-light">
                @csrf
                <h3 class="h6 fw-bold mb-2">Catat Risiko Operasional</h3>
                <div class="row g-2">
                    <div class="col-12"><input type="text" name="description" class="form-control form-control-sm" placeholder="Deskripsi risiko" required></div>
                    <div class="col-12"><input type="text" name="mitigation" class="form-control form-control-sm" placeholder="Rencana mitigasi" required></div>
                    <div class="col-3">
                        <label class="form-label small mb-0">L Awal</label>
                        <input type="number" name="likelihood" class="form-control form-control-sm tabular-nums" value="3" min="1" max="5" required>
                    </div>
                    <div class="col-3">
                        <label class="form-label small mb-0">I Awal</label>
                        <input type="number" name="impact" class="form-control form-control-sm tabular-nums" value="4" min="1" max="5" required>
                    </div>
                    <div class="col-3">
                        <label class="form-label small mb-0">L Residual</label>
                        <input type="number" name="residual_likelihood" class="form-control form-control-sm tabular-nums" value="2" min="1" max="5" required>
                    </div>
                    <div class="col-3">
                        <label class="form-label small mb-0">I Residual</label>
                        <input type="number" name="residual_impact" class="form-control form-control-sm tabular-nums" value="3" min="1" max="5" required>
                    </div>
                    <div class="col-md-4">
                        <select name="status" class="form-select form-select-sm">
                            <option value="mitigated">Mitigated</option>
                            <option value="open">Open</option>
                            <option value="accepted">Accepted</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <input type="file" name="evidence_file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.docx">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-td-primary btn-sm w-100">Simpan</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>
@endif
