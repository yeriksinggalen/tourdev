@extends('layouts.app')
@section('title', 'Kelola Akun & Penugasan — TOURDEV')

@section('content')
<div class="mb-4">
    <div class="text-uppercase fw-bold small" style="color: var(--td-orange);">ADMINISTRASI • PENGGUNA</div>
    <h1 class="h3 fw-bold mb-1">Kelola Akun Pengguna &amp; Penugasan Produk</h1>
    <p class="text-muted small mb-0">Admin mengelola role, akses akun, reset password, dan penugasan tim produk (tanpa menyetujui kelayakan produk).</p>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="td-card p-3 mb-4">
            <h2 class="h6 fw-bold mb-3">Daftar Akun Pengguna Internal</h2>
            <div class="table-responsive">
                <table class="table table-sm td-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Username</th>
                            <th scope="col">Nama &amp; Email</th>
                            <th scope="col">Role</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $u)
                            <tr>
                                <td class="font-monospace fw-semibold">{{ $u->username }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $u->name }}</div>
                                    <div class="small text-muted">{{ $u->email }}</div>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $u->role?->name }}</span></td>
                                <td>
                                    <span class="badge {{ $u->is_active ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex gap-1 justify-content-end">
                                        <button type="button" class="btn btn-sm btn-outline-secondary reset-pw-btn"
                                                data-bs-toggle="modal" data-bs-target="#resetPwModal"
                                                data-user-id="{{ $u->id }}" data-username="{{ $u->username }}">
                                            Reset PW
                                        </button>
                                        @if($u->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.toggle', $u) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                    {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="td-card p-3">
            <h2 class="h6 fw-bold mb-3">Penugasan Anggota Produk</h2>
            <div class="table-responsive">
                <table class="table table-sm td-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Produk</th>
                            <th scope="col">Anggota &amp; Peran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($products as $prod)
                            <tr>
                                <td class="fw-semibold">
                                    {{ $prod->name }}
                                    <div class="small text-muted">{{ $prod->destination->name }}</div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($prod->members as $m)
                                            <span class="badge bg-light text-dark border d-inline-flex align-items-center gap-1">
                                                {{ $m->user->username }} ({{ $m->assignment_type }})
                                                <form method="POST" action="{{ route('admin.members.remove', $m) }}" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-close" style="font-size: 0.55rem;" aria-label="Hapus"></button>
                                                </form>
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="td-card p-3 mb-4">
            <h2 class="h6 fw-bold mb-3">Tambah Akun Baru</h2>
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Username</label>
                    <input type="text" name="username" class="form-control form-control-sm" placeholder="contoh: dev_rina" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control form-control-sm" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Role</label>
                        <select name="role_id" class="form-select form-select-sm" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Password (Min. 8 karakter)</label>
                        <input type="password" name="password" class="form-control form-control-sm" minlength="8" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-td-primary btn-sm w-100">Simpan Akun Baru</button>
            </form>
        </div>

        <div class="td-card p-3">
            <h2 class="h6 fw-bold mb-3">Tugaskan Developer / Evaluator ke Produk</h2>
            <form method="POST" action="{{ route('admin.members.assign') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Produk</label>
                    <select name="product_id" class="form-select form-select-sm" required>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Pengguna</label>
                    <select name="user_id" class="form-select form-select-sm" required>
                        @foreach($users->where('role.code', '!=', 'admin') as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ '@' . $u->username }} — {{ $u->role?->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Peran Penugasan</label>
                    <select name="assignment_type" class="form-select form-select-sm" required>
                        <option value="developer">Developer</option>
                        <option value="evaluator">Evaluator</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-td-primary btn-sm w-100">Tugaskan ke Produk</button>
            </form>
        </div>
    </div>
</div>

{{-- Reset Password Modal --}}
<div class="modal fade" id="resetPwModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <form id="resetPwForm" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h6 fw-bold">Reset Password <span id="resetPwUsername" class="font-monospace"></span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">Password Baru (min. 8 karakter)</label>
                <input type="password" name="new_password" class="form-control form-control-sm" minlength="8" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-td-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.reset-pw-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.getElementById('resetPwUsername').textContent = '@' + btn.dataset.username;
        document.getElementById('resetPwForm').action = '/admin/users/' + btn.dataset.userId + '/reset-password';
    });
});
</script>
@endpush
