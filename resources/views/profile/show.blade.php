@extends('layouts.app')
@section('title', 'Profil & Keamanan Akun — TOURDEV')

@section('content')
<div class="mb-4">
    <div class="text-uppercase fw-bold small" style="color: var(--td-orange);">PENGATURAN AKUN</div>
    <h1 class="h3 fw-bold mb-1">Profil &amp; Keamanan Password</h1>
    <p class="text-muted small mb-0">Perbarui identitas akun atau ganti password secara berkala untuk menjaga keamanan workspace.</p>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="td-card p-4">
            <h2 class="h6 fw-bold mb-3">Informasi Akun</h2>
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username</label>
                    <input type="text" class="form-control font-monospace bg-light" value="{{ $user->username }}" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Peran Sistem</label>
                    <input type="text" class="form-control bg-light" value="{{ $user->role?->name }}" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>
                <button type="submit" class="btn btn-td-primary btn-sm">Simpan Perubahan Profil</button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="td-card p-4">
            <h2 class="h6 fw-bold mb-3">Ubah Password</h2>
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password Saat Ini</label>
                    <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password Baru (min. 8 karakter)</label>
                    <input type="password" name="password" class="form-control" minlength="8" required autocomplete="new-password">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" class="form-control" minlength="8" required autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-td-primary btn-sm">Perbarui Password</button>
            </form>
        </div>
    </div>
</div>
@endsection
