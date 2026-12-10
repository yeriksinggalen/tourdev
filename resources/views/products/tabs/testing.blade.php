@if($package)
<div class="row g-4">
    {{-- Market Testing & Token Manager (UC09) --}}
    <div class="col-lg-6">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h5 fw-bold mb-0">Instrumen Market Testing &amp; Token (UC09)</h2>
            @if($approvedPilotReview)
                <span class="badge bg-success-subtle text-success border border-success-subtle">Pilot Disetujui</span>
            @else
                <span class="badge bg-warning-subtle text-warning-emphasis border">Menunggu Pilot Review</span>
            @endif
        </div>

        @forelse($package->marketTests as $mt)
            <div class="border rounded-3 p-3 mb-3 bg-white">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="fw-bold">{{ $mt->title }}</div>
                        <div class="small text-muted">
                            Status: <strong>{{ strtoupper($mt->status) }}</strong> &bull;
                            Sumber: <span class="td-sim-pill">{{ strtoupper($mt->source_type) }}</span> &bull;
                            Respons: <strong class="tabular-nums">{{ $mt->responses->count() }}</strong>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('market-tests.tokens.csv', $mt) }}" class="btn btn-sm btn-outline-secondary" title="Ekspor Token CSV">
                            <i class="bi bi-filetype-csv"></i>
                        </a>
                        @if($user->canEditProduct($product) || $user->isAdmin())
                            <form method="POST" action="{{ route('market-tests.toggle', $mt) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $mt->status === 'open' ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                    {{ $mt->status === 'open' ? 'Tutup' : 'Buka' }}
                                </button>
                            </form>
                            @if($mt->isOpenForResponse())
                                <form method="POST" action="{{ route('market-tests.tokens.store', $mt) }}">
                                    @csrf
                                    <input type="hidden" name="token_count" value="5">
                                    <button type="submit" class="btn btn-sm btn-td-outline">+5 Token</button>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm td-table mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Token Akses Responden</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Tautan / Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($mt->tokens as $tok)
                                @php $plain = $tok->getPlainToken(); @endphp
                                <tr>
                                    <td class="font-monospace small">{{ $plain ?? 'HASHED' }}</td>
                                    <td>
                                        @if($tok->used_at)
                                            <span class="badge bg-secondary-subtle text-secondary">Terpakai</span>
                                        @elseif($tok->revoked_at)
                                            <span class="badge bg-danger-subtle text-danger">Dicabut</span>
                                        @elseif($tok->isValid())
                                            <span class="badge bg-success-subtle text-success">Aktif</span>
                                        @else
                                            <span class="badge bg-light text-dark border">Tutup/Expired</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($tok->isValid() && $plain)
                                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 copy-link-btn"
                                                    data-url="{{ route('respondent.show', $plain) }}">Salin Link</button>
                                            <a href="{{ route('respondent.show', $plain) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">Buka</a>
                                            @if($user->canEditProduct($product) || $user->isAdmin())
                                                <form method="POST" action="{{ route('tokens.revoke', $tok) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Cabut</button>
                                                </form>
                                            @endif
                                        @else
                                            <span class="small text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="border rounded-3 p-3 bg-light text-muted small mb-3">
                Belum ada instrumen market testing. Market test hanya dapat dibuka setelah Pilot Review disetujui oleh Evaluator.
            </div>
        @endforelse

        @if($approvedPilotReview && ($user->canEditProduct($product) || $user->isAdmin()))
            <form method="POST" action="{{ route('packages.market-tests.store', $package) }}" class="border rounded-3 p-3 bg-light mb-4">
                @csrf
                <h3 class="h6 fw-bold mb-2">Buka Gelombang Market Testing Baru</h3>
                <div class="row g-2">
                    <div class="col-md-5">
                        <input type="text" name="title" class="form-control form-control-sm" placeholder="Judul survei uji pasar" required>
                    </div>
                    <div class="col-md-3">
                        <select name="source_type" class="form-select form-select-sm">
                            <option value="pilot">Uji Pilot</option>
                            <option value="actual">Lapangan Aktual</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="token_count" class="form-control form-control-sm tabular-nums" value="5" min="1" max="50" required title="Jumlah token">
                    </div>
                    <div class="col-md-2">
                        <input type="hidden" name="valid_days" value="14">
                        <button type="submit" class="btn btn-td-primary btn-sm w-100">Buka</button>
                    </div>
                </div>
            </form>
        @endif

        {{-- IPA Scatter Chart & Table --}}
        @if($testingAnalytics && $testingAnalytics['response_count'] > 0)
            <div class="border rounded-3 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h3 class="h6 fw-bold mb-0">Importance-Performance Analysis (IPA)</h3>
                    <span class="small text-muted tabular-nums">
                        Sat: <strong>{{ $testingAnalytics['avg_satisfaction'] }}</strong> •
                        Val: <strong>{{ $testingAnalytics['avg_perceived_value'] }}</strong> •
                        Rev: <strong>{{ $testingAnalytics['avg_revisit_intention'] }}</strong>
                    </span>
                </div>
                <div class="td-chart-box mb-3">
                    <canvas id="ipaChartCanvas"></canvas>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm td-table mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Atribut</th>
                                <th scope="col" class="text-end">Imp</th>
                                <th scope="col" class="text-end">Perf</th>
                                <th scope="col">Kuadran IPA</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($testingAnalytics['ipa_points'] as $pt)
                                <tr>
                                    <td class="small fw-semibold">{{ $pt['label'] }}</td>
                                    <td class="text-end tabular-nums">{{ number_format($pt['importance'], 2) }}</td>
                                    <td class="text-end tabular-nums">{{ number_format($pt['performance'], 2) }}</td>
                                    <td><span class="badge bg-{{ $pt['badge'] }}-subtle text-{{ $pt['badge'] === 'danger' ? 'danger' : ($pt['badge'] === 'success' ? 'success' : 'dark') }}">{{ $pt['quadrant'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    {{-- Right: Benchmarking Radar & Improvement Roadmap (UC10) --}}
    <div class="col-lg-6">
        <h2 class="h5 fw-bold mb-2">Benchmarking &amp; Analisis Gap (UC10)</h2>
        <div class="border rounded-3 p-3 bg-white mb-3">
            <div class="td-chart-box mb-3">
                <canvas id="benchmarkRadarCanvas"></canvas>
            </div>
            @foreach($version->benchmarks as $bench)
                <div class="border-top pt-2 mt-2 d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <strong class="small">{{ $bench->case_name }}</strong>
                            <span class="small text-muted">({{ $bench->source_ref }})</span>
                        </div>
                        <p class="small text-muted mb-0">{{ $bench->gap_summary }}</p>
                    </div>
                    @if($canEdit)
                        <form method="POST" action="{{ route('benchmarks.destroy', $bench) }}" onsubmit="return confirm('Hapus benchmark ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>

        @if($canEdit)
            <form method="POST" action="{{ route('versions.benchmarks.store', $version) }}" class="border rounded-3 p-3 bg-light mb-4">
                @csrf
                <h3 class="h6 fw-bold mb-2">Tambah Studi Kasus Benchmark</h3>
                <div class="row g-2">
                    <div class="col-md-5"><input type="text" name="case_name" class="form-control form-control-sm" placeholder="Nama kasus / kompetitor" required></div>
                    <div class="col-md-4"><input type="text" name="source_ref" class="form-control form-control-sm" placeholder="Referensi sumber"></div>
                    <div class="col-md-3">
                        <select name="source_type" class="form-select form-select-sm">
                            <option value="actual">Aktual</option>
                            <option value="secondary">Sekunder</option>
                        </select>
                    </div>
                    <div class="col-4 col-md"><input type="number" step="0.1" min="1" max="5" name="uniqueness" class="form-control form-control-sm tabular-nums" placeholder="Uniq" value="4.0" required></div>
                    <div class="col-4 col-md"><input type="number" step="0.1" min="1" max="5" name="sustainability" class="form-control form-control-sm tabular-nums" placeholder="Sust" value="4.0" required></div>
                    <div class="col-4 col-md"><input type="number" step="0.1" min="1" max="5" name="operational_readiness" class="form-control form-control-sm tabular-nums" placeholder="Ops" value="4.0" required></div>
                    <div class="col-6 col-md"><input type="number" step="0.1" min="1" max="5" name="financial_margin" class="form-control form-control-sm tabular-nums" placeholder="Fin" value="4.0" required></div>
                    <div class="col-6 col-md"><input type="number" step="0.1" min="1" max="5" name="guest_experience" class="form-control form-control-sm tabular-nums" placeholder="Exp" value="4.0" required></div>
                    <div class="col-md-9"><input type="text" name="gap_summary" class="form-control form-control-sm" placeholder="Ringkasan gap vs produk kami" required></div>
                    <div class="col-md-3"><button type="submit" class="btn btn-td-primary btn-sm w-100">Simpan</button></div>
                </div>
            </form>
        @endif

        <h2 class="h5 fw-bold mb-2">Improvement Roadmap (UC10)</h2>
        <div class="table-responsive mb-3">
            <table class="table table-sm td-table border rounded-3">
                <thead>
                    <tr>
                        <th scope="col">Aksi Perbaikan</th>
                        <th scope="col">Prioritas</th>
                        <th scope="col">Status</th>
                        @if($canEdit)<th scope="col" class="text-end">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($version->improvementActions as $act)
                        <tr>
                            <td>
                                <div class="small fw-semibold">{{ $act->action }}</div>
                                <div class="small text-muted">
                                    {{ $act->source_ref ?? $act->source_type }}
                                    @if($act->evidence_file)
                                        <a href="{{ route('evidence.download', ['type' => 'improvement', 'id' => $act->id]) }}" class="ms-1 text-primary text-decoration-none"><i class="bi bi-paperclip"></i> File</a>
                                    @endif
                                </div>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ strtoupper($act->priority) }}</span></td>
                            <td>
                                @if($canEdit)
                                    <form method="POST" action="{{ route('improvements.update', $act) }}">
                                        @csrf
                                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                            <option value="open" @selected($act->status === 'open')>Open</option>
                                            <option value="in_progress" @selected($act->status === 'in_progress')>In Progress</option>
                                            <option value="done" @selected($act->status === 'done')>Done</option>
                                        </select>
                                    </form>
                                @else
                                    <span class="badge bg-success-subtle text-success">{{ strtoupper($act->status) }}</span>
                                @endif
                            </td>
                            @if($canEdit)
                                <td class="text-end">
                                    <form method="POST" action="{{ route('improvements.destroy', $act) }}" onsubmit="return confirm('Hapus aksi perbaikan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canEdit ? 4 : 3 }}" class="text-center text-muted py-3">Belum ada aksi perbaikan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($canEdit)
            <form method="POST" action="{{ route('versions.improvements.store', $version) }}" class="border rounded-3 p-3 bg-light">
                @csrf
                <div class="row g-2">
                    <div class="col-md-7"><input type="text" name="action" class="form-control form-control-sm" placeholder="Tindakan perbaikan berdasarkan IPA/Benchmark" required></div>
                    <div class="col-md-3">
                        <select name="priority" class="form-select form-select-sm">
                            <option value="high">High</option>
                            <option value="medium">Medium</option>
                            <option value="critical">Critical</option>
                            <option value="low">Low</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="hidden" name="source_type" value="feedback">
                        <button type="submit" class="btn btn-td-primary btn-sm w-100">Tambah</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.copy-link-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(btn.dataset.url);
                const old = btn.textContent;
                btn.textContent = 'Tersalin!';
                setTimeout(() => { btn.textContent = old; }, 1500);
            } catch (e) {}
        });
    });

    const testing = @json($testingAnalytics);
    if (testing && testing.ipa_points && testing.ipa_points.length) {
        const points = testing.ipa_points.map(p => ({ x: p.performance, y: p.importance, label: p.label }));
        new Chart(document.getElementById('ipaChartCanvas'), {
            type: 'scatter',
            data: {
                datasets: [
                    { label: 'Atribut Pengalaman', data: points, backgroundColor: '#EA580C', pointRadius: 7, pointHoverRadius: 9 },
                    { label: 'Batas Perf', data: [{ x: testing.performance_threshold, y: 1 }, { x: testing.performance_threshold, y: 5 }], type: 'line', borderColor: '#94A3B8', borderDash: [5, 5], pointRadius: 0 },
                    { label: 'Batas Imp', data: [{ x: 1, y: testing.importance_threshold }, { x: 5, y: testing.importance_threshold }], type: 'line', borderColor: '#94A3B8', borderDash: [5, 5], pointRadius: 0 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { min: 1, max: 5.2, title: { display: true, text: 'Performance (1-5)' } },
                    y: { min: 1, max: 5.2, title: { display: true, text: 'Importance (1-5)' } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (ctx) => ctx.raw.label ? `${ctx.raw.label}: Perf ${ctx.raw.x}, Imp ${ctx.raw.y}` : '' } }
                }
            }
        });
    }

    const bench = @json($benchmarkChart);
    if (bench && bench.datasets && bench.datasets.length) {
        new Chart(document.getElementById('benchmarkRadarCanvas'), {
            type: 'radar',
            data: bench,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { r: { min: 0, max: 5, ticks: { stepSize: 1 } } },
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
            }
        });
    }
});
</script>
@endpush
@endif
