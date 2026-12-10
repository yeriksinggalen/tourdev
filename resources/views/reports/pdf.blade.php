<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $product->name }} v{{ $version->version_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #243247; line-height: 1.45; }
        .header { background: #FFF7ED; border-left: 4px solid #EA580C; padding: 12px 14px; margin-bottom: 16px; }
        .brand { color: #EA580C; font-weight: bold; font-size: 10px; letter-spacing: 0.06em; }
        h1 { margin: 4px 0; font-size: 18px; }
        h2 { font-size: 13px; color: #C2410C; border-bottom: 1px solid #CBD5E1; padding-bottom: 4px; margin-top: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 12px; }
        th, td { border: 1px solid #CBD5E1; padding: 6px 8px; text-align: left; }
        th { background: #F1F5F9; font-size: 10px; text-transform: uppercase; }
        .num { text-align: right; }
        .badge-pass { color: #16A34A; font-weight: bold; }
        .badge-fail { color: #DC2626; font-weight: bold; }
        .footer { margin-top: 20px; font-size: 9px; color: #64748B; border-top: 1px solid #E2E8F0; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">TOURDEV • LAPORAN PENGEMBANGAN PRODUK WISATA</div>
        <h1>{{ $product->name }} (Versi v{{ $version->version_no }})</h1>
        <div>Destinasi: {{ $product->destination->name }} ({{ $product->destination->region }}) | Status: <strong>{{ $version->statusMeta()['label'] }}</strong></div>
        <div>Pemilik: {{ $product->owner->name }} | Dicetak: {{ now()->format('d M Y H:i') }}</div>
    </div>

    <h2>1. Konsep, USP &amp; Paket</h2>
    <p><strong>Konsep:</strong> {{ $version->design?->concept ?? '-' }}</p>
    <p><strong>USP:</strong> {{ $version->design?->usp ?? '-' }}</p>
    @if($package)
        <p><strong>Paket:</strong> {{ $package->name }} | Target Kapasitas: {{ $package->planned_pax }} pax | Durasi: {{ $package->duration_min }} menit</p>
    @endif

    @if(!empty($scenarios))
        <h2>2. Simulasi Finansial &amp; Break-Even Point (BEP)</h2>
        <table>
            <thead>
                <tr>
                    <th>Skenario</th>
                    <th class="num">Pax</th>
                    <th class="num">Harga Jual</th>
                    <th class="num">Total Biaya</th>
                    <th class="num">Laba Bersih</th>
                    <th class="num">Margin</th>
                    <th class="num">BEP</th>
                </tr>
            </thead>
            <tbody>
                @foreach($scenarios as $sc)
                    <tr>
                        <td>{{ $sc['name'] }}</td>
                        <td class="num">{{ $sc['pax'] }}</td>
                        <td class="num">Rp {{ number_format($sc['selling_price'], 0, ',', '.') }}</td>
                        <td class="num">Rp {{ number_format($sc['total_cost'], 0, ',', '.') }}</td>
                        <td class="num">Rp {{ number_format($sc['net_profit'], 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($sc['margin_pct'], 1) }}%</td>
                        <td class="num">{{ $sc['bep_pax'] ?? '-' }} pax</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($readinessLaunch)
        <h2>3. Evaluasi Hard Gates (Non-Compensable)</h2>
        <table>
            <thead>
                <tr>
                    <th>Gate</th>
                    <th>Hasil Evaluasi</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($readinessLaunch['gates'] as $gate)
                    <tr>
                        <td>{{ $gate['label'] }}</td>
                        <td>{{ $gate['detail'] }}</td>
                        <td class="{{ $gate['passed'] ? 'badge-pass' : 'badge-fail' }}">{{ $gate['passed'] ? 'PASS' : 'FAIL' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($testingAnalytics && $testingAnalytics['response_count'] > 0)
        <h2>4. Ringkasan Market Testing</h2>
        <p>Jumlah Responden: {{ $testingAnalytics['response_count'] }} | Avg Satisfaction: {{ $testingAnalytics['avg_satisfaction'] }}/5 | Perceived Value: {{ $testingAnalytics['avg_perceived_value'] }}/5 | Revisit Intention: {{ $testingAnalytics['avg_revisit_intention'] }}/5</p>
    @endif

    <div class="footer">
        TOURDEV System v1.0 • Dokumen evaluasi produk &amp; keputusan resmi tercatat dalam audit log sistem.
    </div>
</body>
</html>
