@extends('layouts.app')
@section('title', 'Parameter Sistem & Audit Log — TOURDEV')

@section('content')
<div class="mb-4">
    <div class="text-uppercase fw-bold small" style="color: var(--td-orange);">PARAMETER &amp; AUDIT</div>
    <h1 class="h3 fw-bold mb-1">Parameter Kelayakan &amp; Log Audit Sistem</h1>
    <p class="text-muted small mb-0">Perubahan parameter menaikkan nomor versi parameter sehingga snapshot review terdahulu tetap terlacak.</p>
</div>

<div class="row g-3 mb-4">
    @foreach($parameters as $param)
        <div class="col-md-6">
            <div class="td-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">{{ $param->label }}</h2>
                        <span class="small font-monospace text-muted">{{ $param->code }}</span>
                    </div>
                    <span class="badge bg-light text-dark border tabular-nums">v{{ $param->version }}</span>
                </div>

                <form method="POST" action="{{ route('admin.parameters.update', $param) }}">
                    @csrf
                    <div class="row g-2 mb-3">
                        @foreach($param->value as $k => $v)
                            <div class="col-6">
                                <label class="form-label small text-muted mb-0">{{ $k }}</label>
                                @if(is_bool($v))
                                    <select name="values[{{ $k }}]" class="form-select form-select-sm">
                                        <option value="true" @selected($v === true)>true</option>
                                        <option value="false" @selected($v === false)>false</option>
                                    </select>
                                @else
                                    <input type="text" name="values[{{ $k }}]" value="{{ $v }}" class="form-control form-control-sm tabular-nums">
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted">Update: {{ $param->updatedBy?->username ?? '-' }}</small>
                        <button type="submit" class="btn btn-td-primary btn-sm">Simpan Parameter</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
</div>

<div class="td-card p-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0">Audit Log Sistem (100 Aktivitas Terbaru)</h2>
        <form method="GET" action="{{ route('admin.parameters') }}" class="d-flex gap-2">
            <input type="search" name="q" value="{{ $actionFilter }}" class="form-control form-control-sm" placeholder="Filter aksi, objek, atau user...">
            <button type="submit" class="btn btn-sm btn-td-outline">Cari</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-sm td-table mb-0">
            <thead>
                <tr>
                    <th scope="col">Waktu</th>
                    <th scope="col">Aktor</th>
                    <th scope="col">Aksi</th>
                    <th scope="col">Objek</th>
                    <th scope="col">Produk / Versi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($auditLogs as $log)
                    <tr>
                        <td class="small text-muted tabular-nums">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                        <td class="small fw-semibold">{{ $log->user?->username ?? 'respondent/system' }}</td>
                        <td><span class="badge bg-light text-dark border font-monospace">{{ $log->action }}</span></td>
                        <td class="small">{{ $log->object_type }} #{{ $log->object_id ?? '-' }}</td>
                        <td class="small">{{ $log->version?->product?->name ? $log->version->product->name.' (v'.$log->version->version_no.')' : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Tidak ada log yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
