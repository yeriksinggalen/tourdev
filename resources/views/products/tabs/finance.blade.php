@if($package)
<div class="row g-4">
    {{-- Cost Structure + Interactive BEP Chart --}}
    <div class="col-lg-6">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h5 fw-bold mb-0">Struktur Biaya Paket (UC06)</h2>
            <span class="small text-muted tabular-nums">
                Fixed: <strong>Rp {{ number_format($costsSummary['fixed_cost_total'], 0, ',', '.') }}</strong> •
                Var/pax: <strong>Rp {{ number_format($costsSummary['variable_cost_per_pax'], 0, ',', '.') }}</strong>
            </span>
        </div>

        <div class="table-responsive mb-3">
            <table class="table table-sm td-table border rounded-3">
                <thead>
                    <tr>
                        <th scope="col">Komponen Biaya</th>
                        <th scope="col">Tipe</th>
                        <th scope="col" class="text-end">Unit Cost</th>
                        <th scope="col" class="text-end">Qty</th>
                        <th scope="col" class="text-end">Subtotal</th>
                        @if($canEdit)<th scope="col" class="text-end">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($package->costItems as $cost)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $cost->label }}</div>
                                <div class="small text-muted">{{ $cost->stakeholder?->name ?? 'Operasional Paket' }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $cost->cost_type === 'fixed' ? 'bg-primary-subtle text-primary' : 'bg-warning-subtle text-warning-emphasis' }}">
                                    {{ strtoupper($cost->cost_type) }}
                                </span>
                            </td>
                            <td class="text-end tabular-nums">Rp {{ number_format($cost->unit_cost, 0, ',', '.') }}</td>
                            <td class="text-end tabular-nums">{{ rtrim(rtrim(number_format($cost->quantity, 2), '0'), '.') }} {{ $cost->unit }}</td>
                            <td class="text-end tabular-nums fw-semibold">Rp {{ number_format($cost->totalCost(), 0, ',', '.') }}</td>
                            @if($canEdit)
                                <td class="text-end">
                                    <form method="POST" action="{{ route('costs.destroy', $cost) }}" onsubmit="return confirm('Hapus komponen biaya ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canEdit ? 6 : 5 }}" class="text-center text-muted py-3">Belum ada komponen biaya.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($canEdit)
            <form method="POST" action="{{ route('packages.costs.store', $package) }}" class="border rounded-3 p-3 bg-light mb-4">
                @csrf
                <h3 class="h6 fw-bold mb-2">Tambah Komponen Biaya</h3>
                <div class="row g-2">
                    <div class="col-md-6">
                        <input type="text" name="label" class="form-control form-control-sm" placeholder="Nama biaya" required>
                    </div>
                    <div class="col-md-3">
                        <select name="cost_type" class="form-select form-select-sm">
                            <option value="fixed">Fixed / Trip</option>
                            <option value="variable">Variable / Pax</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="stakeholder_id" class="form-select form-select-sm">
                            <option value="">-- Mitra --</option>
                            @foreach($stakeholders as $sh)
                                <option value="{{ $sh->id }}">{{ $sh->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="number" name="unit_cost" class="form-control form-control-sm tabular-nums" placeholder="Biaya satuan (Rp)" min="0" step="1000" required>
                    </div>
                    <div class="col-md-3">
                        <input type="number" name="quantity" class="form-control form-control-sm tabular-nums" value="1" min="0.1" step="0.1" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="unit" class="form-control form-control-sm" value="pax" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-td-primary btn-sm w-100">Simpan</button>
                    </div>
                </div>
            </form>
        @endif

        {{-- Interactive BEP Chart with Scenario Switcher --}}
        <div class="border rounded-3 p-3 bg-white">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h3 class="h6 fw-bold mb-0">Grafik Break-Even Point (BEP)</h3>
                @if(count($scenariosEval) > 0)
                    <select id="bepScenarioSelect" class="form-select form-select-sm w-auto" aria-label="Pilih Skenario Grafik BEP">
                        @foreach($scenariosEval as $sc)
                            <option value="{{ $sc['scenario_id'] }}">{{ $sc['name'] }} (BEP {{ $sc['bep_pax'] ?? '-' }} pax)</option>
                        @endforeach
                    </select>
                @endif
            </div>
            <div class="td-chart-box">
                <canvas id="bepChartCanvas"></canvas>
            </div>
        </div>
    </div>

    {{-- Right: Pricing Scenarios & Promotional Campaigns (UC07) --}}
    <div class="col-lg-6">
        <h2 class="h5 fw-bold mb-2">Skenario Harga &amp; BEP (UC06)</h2>
        <div class="table-responsive mb-3">
            <table class="table table-sm td-table border rounded-3">
                <thead>
                    <tr>
                        <th scope="col">Skenario</th>
                        <th scope="col" class="text-end">Pax</th>
                        <th scope="col" class="text-end">Harga Jual</th>
                        <th scope="col" class="text-end">Laba Bersih</th>
                        <th scope="col" class="text-end">Margin</th>
                        <th scope="col" class="text-end">BEP</th>
                        @if($canEdit)<th scope="col" class="text-end">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($scenariosEval as $sc)
                        <tr>
                            <td class="fw-semibold">
                                {{ $sc['name'] }}
                                <div class="small text-muted tabular-nums">Komisi {{ $sc['commission_rate'] }}% • Promo Rp {{ number_format($sc['promo_cost'], 0, ',', '.') }}</div>
                            </td>
                            <td class="text-end tabular-nums">{{ $sc['pax'] }}</td>
                            <td class="text-end tabular-nums">Rp {{ number_format($sc['selling_price'], 0, ',', '.') }}</td>
                            <td class="text-end tabular-nums {{ $sc['net_profit'] >= 0 ? 'text-success fw-semibold' : 'text-danger fw-semibold' }}">
                                Rp {{ number_format($sc['net_profit'], 0, ',', '.') }}
                            </td>
                            <td class="text-end tabular-nums">
                                <span class="badge {{ $sc['margin_pct'] >= 15 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                    {{ number_format($sc['margin_pct'], 1) }}%
                                </span>
                            </td>
                            <td class="text-end tabular-nums fw-bold">{{ $sc['bep_pax'] ?? 'N/A' }} pax</td>
                            @if($canEdit)
                                <td class="text-end">
                                    <form method="POST" action="{{ route('pricing.destroy', $sc['scenario_id']) }}" onsubmit="return confirm('Hapus skenario harga ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canEdit ? 7 : 6 }}" class="text-center text-muted py-3">Belum ada skenario harga.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($canEdit)
            <form method="POST" action="{{ route('packages.pricing.store', $package) }}" class="border rounded-3 p-3 bg-light mb-4">
                @csrf
                <h3 class="h6 fw-bold mb-2">Tambah Skenario Harga</h3>
                <div class="row g-2">
                    <div class="col-md-5">
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Nama skenario" required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="pax" class="form-control form-control-sm tabular-nums" value="{{ $package->planned_pax }}" min="1" required title="Pax">
                    </div>
                    <div class="col-md-5">
                        <input type="number" name="selling_price" class="form-control form-control-sm tabular-nums" placeholder="Harga jual / pax (Rp)" min="1000" step="5000" required>
                    </div>
                    <div class="col-md-4">
                        <input type="number" name="commission_rate" class="form-control form-control-sm tabular-nums" placeholder="Komisi (%)" value="10" min="0" max="70" step="0.5" required>
                    </div>
                    <div class="col-md-5">
                        <input type="number" name="promo_cost" class="form-control form-control-sm tabular-nums" placeholder="Biaya promo/trip (Rp)" value="200000" min="0" step="10000" required>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-td-primary btn-sm w-100">Hitung</button>
                    </div>
                </div>
            </form>
        @endif

        <h2 class="h5 fw-bold mb-2">Rencana Promosi &amp; Distribusi (UC07)</h2>
        <div class="table-responsive mb-3">
            <table class="table table-sm td-table border rounded-3">
                <thead>
                    <tr>
                        <th scope="col">Kanal</th>
                        <th scope="col" class="text-end">Budget</th>
                        <th scope="col" class="text-end">Impressions</th>
                        <th scope="col" class="text-end">Clicks</th>
                        <th scope="col" class="text-end">Minat</th>
                        @if($canEdit)<th scope="col" class="text-end">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($package->campaigns as $camp)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $camp->channel }}</div>
                                <span class="td-sim-pill">{{ strtoupper($camp->source_type) }}</span>
                            </td>
                            <td class="text-end tabular-nums">Rp {{ number_format($camp->budget, 0, ',', '.') }}</td>
                            <td class="text-end tabular-nums">{{ number_format($camp->impressions) }}</td>
                            <td class="text-end tabular-nums">{{ number_format($camp->clicks) }}</td>
                            <td class="text-end tabular-nums fw-bold">{{ number_format($camp->booking_interests) }}</td>
                            @if($canEdit)
                                <td class="text-end">
                                    <form method="POST" action="{{ route('campaigns.destroy', $camp) }}" onsubmit="return confirm('Hapus kanal promosi ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canEdit ? 6 : 5 }}" class="text-center text-muted py-3">Belum ada rencana kampanye.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($canEdit)
            <form method="POST" action="{{ route('packages.campaigns.store', $package) }}" class="border rounded-3 p-3 bg-light">
                @csrf
                <h3 class="h6 fw-bold mb-2">Tambah Kanal Promosi</h3>
                <div class="row g-2">
                    <div class="col-md-5">
                        <input type="text" name="channel" class="form-control form-control-sm" placeholder="Kanal promosi" required>
                    </div>
                    <div class="col-md-3">
                        <input type="number" name="budget" class="form-control form-control-sm tabular-nums" placeholder="Budget (Rp)" min="0" required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="commission_rate" class="form-control form-control-sm tabular-nums" placeholder="Kom %" value="0" min="0" max="70" required>
                    </div>
                    <div class="col-md-2">
                        <select name="source_type" class="form-select form-select-sm">
                            <option value="actual">Actual</option>
                            <option value="pilot">Pilot</option>
                            <option value="projection">Proyeksi</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="number" name="impressions" class="form-control form-control-sm tabular-nums" placeholder="Impressions" value="10000" min="0" required>
                    </div>
                    <div class="col-md-3">
                        <input type="number" name="clicks" class="form-control form-control-sm tabular-nums" placeholder="Clicks" value="450" min="0" required>
                    </div>
                    <div class="col-md-3">
                        <input type="number" name="booking_interests" class="form-control form-control-sm tabular-nums" placeholder="Booking Int." value="25" min="0" required>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-td-primary btn-sm w-100">Simpan</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const seriesMap = @json($bepSeriesByScenario);
    const selectEl = document.getElementById('bepScenarioSelect');
    const canvas = document.getElementById('bepChartCanvas');
    if (!canvas) return;

    const firstKey = selectEl ? selectEl.value : Object.keys(seriesMap)[0];
    const initial = seriesMap[firstKey];
    if (!initial || !initial.labels.length) return;

    const chart = new Chart(canvas, {
        type: 'line',
        data: {
            labels: initial.labels,
            datasets: [
                { label: 'Pendapatan (Revenue)', data: initial.revenue, borderColor: '#16A34A', backgroundColor: 'rgba(22,163,74,0.1)', tension: 0.2, borderWidth: 2.5 },
                { label: 'Total Biaya (Fixed + Var + Komisi)', data: initial.total_cost, borderColor: '#EA580C', backgroundColor: 'rgba(234,88,12,0.08)', tension: 0.2, borderWidth: 2.5 },
                { label: 'Biaya Tetap + Promo', data: initial.fixed_cost, borderColor: '#64748B', borderDash: [5, 5], tension: 0, borderWidth: 1.5 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: (val) => 'Rp ' + (val / 1000000).toFixed(1) + 'jt' }
                }
            }
        }
    });

    if (selectEl) {
        selectEl.addEventListener('change', () => {
            const next = seriesMap[selectEl.value];
            if (!next) return;
            chart.data.labels = next.labels;
            chart.data.datasets[0].data = next.revenue;
            chart.data.datasets[1].data = next.total_cost;
            chart.data.datasets[2].data = next.fixed_cost;
            chart.update();
        });
    }
});
</script>
@endpush
@endif
