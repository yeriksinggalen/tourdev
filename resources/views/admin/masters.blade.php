@extends('layouts.app')
@section('title', 'Master Destinasi, Segmen & Stakeholder — TOURDEV')

@section('content')
<div class="mb-4">
    <div class="text-uppercase fw-bold small" style="color: var(--td-orange);">MASTER DATA</div>
    <h1 class="h3 fw-bold mb-1">Master Destinasi, Segmen Pasar &amp; Stakeholder</h1>
    <p class="text-muted small mb-0">Data referensi bersama yang digunakan Product Developer saat merancang produk wisata.</p>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="td-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Daftar Destinasi</h2>
            <div class="row g-3">
                @foreach($destinations as $dest)
                    <div class="col-md-6">
                        <div class="border rounded-3 p-2 h-100 d-flex flex-column">
                            <img src="{{ asset($dest->image_path ?: 'images/destinations/penglipuran.jpg') }}" alt="{{ $dest->name }}" class="td-media-cover mb-2" style="height: 140px;">
                            <div class="px-1 flex-grow-1 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="fw-bold">{{ $dest->name }}</div>
                                    @if($dest->products_count === 0)
                                        <form method="POST" action="{{ route('admin.destinations.destroy', $dest) }}" onsubmit="return confirm('Hapus destinasi ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </div>
                                <div class="small text-muted mb-1">{{ $dest->region }} &bull; <span class="tabular-nums">{{ $dest->latitude }}, {{ $dest->longitude }}</span></div>
                                <p class="small text-muted mb-2 flex-grow-1">{{ str()->limit($dest->description, 100) }}</p>
                                <div class="d-flex justify-content-between small border-top pt-2">
                                    <span>{{ $dest->products_count }} produk</span>
                                    <span>{{ $dest->stakeholders_count }} mitra</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="td-card p-3">
            <h2 class="h6 fw-bold mb-3">Tambah Destinasi Baru</h2>
            <form method="POST" action="{{ route('admin.destinations.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama Destinasi</label>
                    <input type="text" name="name" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Wilayah / Provinsi</label>
                    <input type="text" name="region" class="form-control form-control-sm" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Latitude</label>
                        <input type="number" step="0.000001" name="latitude" class="form-control form-control-sm tabular-nums" value="-7.795580" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Longitude</label>
                        <input type="number" step="0.000001" name="longitude" class="form-control form-control-sm tabular-nums" value="110.369490" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Deskripsi &amp; Daya Tarik</label>
                    <textarea name="description" rows="3" class="form-control form-control-sm" required></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Foto Destinasi</label>
                    <input type="file" name="image" class="form-control form-control-sm" accept="image/*">
                </div>
                <button type="submit" class="btn btn-td-primary btn-sm w-100">Simpan Destinasi</button>
            </form>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="td-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Segmen Pasar</h2>
            <div class="table-responsive mb-3">
                <table class="table table-sm td-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Segmen</th>
                            <th scope="col" class="text-end">WTP</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($segments as $seg)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $seg->name }}</div>
                                    <div class="small text-muted">{{ $seg->needs }}</div>
                                </td>
                                <td class="text-end tabular-nums">Rp {{ number_format($seg->characteristics['willingness_to_pay_idr'] ?? 0, 0, ',', '.') }}</td>
                                <td class="text-end">
                                    @if($seg->market_analyses_count === 0)
                                        <form method="POST" action="{{ route('admin.segments.destroy', $seg) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @else
                                        <span class="small text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <form method="POST" action="{{ route('admin.segments.store') }}" class="border-top pt-3">
                @csrf
                <div class="row g-2">
                    <div class="col-md-7"><input type="text" name="name" class="form-control form-control-sm" placeholder="Nama segmen baru" required></div>
                    <div class="col-md-5"><input type="number" name="willingness_to_pay_idr" class="form-control form-control-sm tabular-nums" placeholder="WTP (Rp)" value="850000"></div>
                    <div class="col-md-9"><input type="text" name="needs" class="form-control form-control-sm" placeholder="Kebutuhan utama segmen" required></div>
                    <div class="col-md-3"><button type="submit" class="btn btn-td-primary btn-sm w-100">Tambah</button></div>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="td-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Stakeholder &amp; Mitra Lokal</h2>
            <div class="table-responsive mb-3">
                <table class="table table-sm td-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Mitra</th>
                            <th scope="col">Destinasi</th>
                            <th scope="col">Jenis</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stakeholders as $sh)
                            <tr>
                                <td class="fw-semibold">{{ $sh->name }}</td>
                                <td class="small">{{ $sh->destination->name }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $sh->type }}</span></td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.stakeholders.destroy', $sh) }}" onsubmit="return confirm('Hapus stakeholder ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <form method="POST" action="{{ route('admin.stakeholders.store') }}" class="border-top pt-3">
                @csrf
                <div class="row g-2">
                    <div class="col-md-6">
                        <select name="destination_id" class="form-select form-select-sm" required>
                            @foreach($destinations as $dest)
                                <option value="{{ $dest->id }}">{{ $dest->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6"><input type="text" name="name" class="form-control form-control-sm" placeholder="Nama mitra lokal" required></div>
                    <div class="col-md-4"><input type="text" name="type" class="form-control form-control-sm" placeholder="Tipe (Artisan/Guide)" required></div>
                    <div class="col-md-5"><input type="text" name="services_text" class="form-control form-control-sm" placeholder="Layanan (koma)"></div>
                    <div class="col-md-3"><button type="submit" class="btn btn-td-primary btn-sm w-100">Tambah</button></div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
