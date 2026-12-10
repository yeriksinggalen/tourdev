@if($package)
<div class="row g-4">
    {{-- Hard Gates Checklist --}}
    <div class="col-lg-6">
        <h2 class="h5 fw-bold mb-2">Evaluasi Hard Gates (Non-Compensable)</h2>
        <p class="small text-muted mb-3">
            Skor kepuasan responden tidak dapat menggantikan hard gate yang gagal. Persetujuan <strong>Final Launch</strong> diblokir otomatis oleh server jika ada gate yang belum lulus.
        </p>

        <div class="mb-4">
            <h3 class="h6 fw-bold mb-2">1. Kesiapan Pilot Testing (Scope: Pilot)</h3>
            <div class="list-group">
                @foreach($pilotReadiness['gates'] as $gate)
                    <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-semibold small">{{ $gate['label'] }}</div>
                            <div class="small text-muted">{{ $gate['detail'] }}</div>
                        </div>
                        <span class="badge {{ $gate['passed'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                            {{ $gate['passed'] ? 'PASS' : 'FAIL' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mb-4">
            <h3 class="h6 fw-bold mb-2">2. Kesiapan Peluncuran Final (Scope: Launch)</h3>
            <div class="list-group">
                @foreach($launchReadiness['gates'] as $gate)
                    <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-semibold small">{{ $gate['label'] }}</div>
                            <div class="small text-muted">{{ $gate['detail'] }}</div>
                        </div>
                        <span class="badge {{ $gate['passed'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                            {{ $gate['passed'] ? 'PASS' : 'FAIL' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Developer Submission & Evaluator Decision --}}
    <div class="col-lg-6">
        <h2 class="h5 fw-bold mb-3">Pengajuan &amp; Keputusan Evaluator (UC11)</h2>

        @if($user->canEditProduct($product))
            <div class="border rounded-3 p-3 bg-light mb-3">
                <h3 class="h6 fw-bold mb-2">Aksi Product Developer</h3>
                @if(in_array($version->status, ['draft', 'pilot_rejected']))
                    <form method="POST" action="{{ route('versions.submit', $version) }}" class="d-flex flex-wrap gap-2">
                        @csrf
                        <input type="hidden" name="scope" value="pilot">
                        <input type="text" name="evidence_ref" class="form-control form-control-sm flex-grow-1" placeholder="Catatan / referensi pengajuan pilot" value="PILOT-SUB-v{{ $version->version_no }}">
                        <button type="submit" class="btn btn-td-primary btn-sm">Ajukan Pilot Review</button>
                    </form>
                @elseif(in_array($version->status, ['pilot_approved', 'revision_required']))
                    <form method="POST" action="{{ route('versions.submit', $version) }}" class="d-flex flex-wrap gap-2">
                        @csrf
                        <input type="hidden" name="scope" value="launch">
                        <input type="text" name="evidence_ref" class="form-control form-control-sm flex-grow-1" placeholder="Referensi berkas final" value="FINAL-SUB-v{{ $version->version_no }}">
                        <button type="submit" class="btn btn-success btn-sm">Ajukan Final Launch Review</button>
                    </form>
                @else
                    <div class="small text-muted">Status saat ini: <strong>{{ $version->statusMeta()['label'] }}</strong>. Buat versi revisi jika ingin mengubah rancangan.</div>
                @endif
            </div>
        @endif

        @if($canEvaluate && in_array($version->status, ['pilot_submitted', 'final_submitted']))
            @php $targetScope = $version->status === 'pilot_submitted' ? 'pilot' : 'launch'; @endphp
            <form method="POST" action="{{ route('versions.review', $version) }}" class="border rounded-3 p-3 bg-warning-subtle border-warning-subtle mb-4">
                @csrf
                <input type="hidden" name="package_id" value="{{ $package->id }}">
                <input type="hidden" name="scope" value="{{ $targetScope }}">
                <h3 class="h6 fw-bold mb-2">Keputusan Product Evaluator ({{ strtoupper($targetScope) }})</h3>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Keputusan</label>
                        <select name="decision" class="form-select form-select-sm" required>
                            <option value="approved">Approve ({{ $targetScope === 'pilot' ? 'Izinkan Pilot Testing' : 'APPROVED FOR LAUNCH' }})</option>
                            <option value="rejected">Reject / Minta Revisi</option>
                        </select>
                    </div>
                    @if($targetScope === 'pilot')
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Batas Responden Pilot</label>
                            <input type="number" name="max_respondents" class="form-control form-control-sm tabular-nums" value="20" min="1" max="500">
                        </div>
                    @endif
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Catatan Evaluasi &amp; Bukti Verifikasi</label>
                    <textarea name="notes" rows="2" class="form-control form-control-sm" required placeholder="Tuliskan hasil penilaian kapasitas, finansial, SOP, dan risiko..."></textarea>
                </div>
                <button type="submit" class="btn btn-td-primary btn-sm">Simpan Keputusan Resmi</button>
            </form>
        @endif

        <h3 class="h6 fw-bold mb-2">Riwayat Review Versi v{{ $version->version_no }}</h3>
        <div class="d-flex flex-column gap-2 mb-4">
            @forelse($version->reviews as $rev)
                <div class="border rounded-3 p-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold small">{{ strtoupper($rev->scope) }} REVIEW — {{ strtoupper($rev->decision) }}</span>
                        <span class="small text-muted tabular-nums">{{ $rev->reviewed_at?->format('d M Y H:i') }}</span>
                    </div>
                    <p class="small text-muted mb-1">{{ $rev->notes }}</p>
                    <div class="small text-dark">Evaluator: <strong>{{ $rev->evaluator->name }}</strong></div>
                </div>
            @empty
                <div class="border rounded-3 p-3 text-muted small">Belum ada review tercatat untuk versi ini.</div>
            @endforelse
        </div>

        <h3 class="h6 fw-bold mb-2">Log Audit Versi</h3>
        <div class="table-responsive">
            <table class="table table-sm td-table border rounded-3 mb-0">
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Aktor</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($version->auditLogs->take(8) as $log)
                        <tr>
                            <td class="small text-muted tabular-nums">{{ $log->created_at?->format('d/m H:i') }}</td>
                            <td class="small fw-semibold">{{ $log->user?->username ?? 'system/token' }}</td>
                            <td class="small font-monospace">{{ $log->action }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
