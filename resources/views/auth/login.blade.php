@extends('layouts.app')
@section('title', 'Masuk — TOURDEV')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="row justify-content-center align-items-center g-4">
        <div class="col-lg-6">
            <div class="td-card p-3 p-md-4 overflow-hidden">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="td-brand-badge">TD</span>
                        <div>
                            <div class="fw-bold fs-5 lh-1">TOURDEV</div>
                            <small class="text-muted">Tourism Product Development System</small>
                        </div>
                    </div>
                    <span class="td-sim-pill">v1.0</span>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <img src="{{ asset('images/destinations/penglipuran.jpg') }}" alt="Desa Wisata Penglipuran" class="td-media-cover" style="height: 210px;">
                    </div>
                    <div class="col-5 d-flex flex-column gap-2">
                        <img src="{{ asset('images/destinations/ijen.jpg') }}" alt="Kawah Ijen Agro Kopi" class="w-100 rounded-3 object-fit-cover" style="height: 101px;">
                        <img src="{{ asset('images/destinations/waerebo.jpg') }}" alt="Desa Adat Wae Rebo" class="w-100 rounded-3 object-fit-cover" style="height: 101px;">
                    </div>
                </div>

                <h1 class="h4 fw-bold mb-2">Perancangan Produk Wisata Terstruktur &amp; Terukur</h1>
                <p class="text-muted small mb-3">
                    Platform manajemen siklus pengembangan produk wisata: analisis segmen &amp; destinasi, penyusunan paket, kalkulasi biaya &amp; BEP, service blueprint, verifikasi SOP &amp; risiko, uji pasar terbatas bertoken, hingga keputusan kelayakan peluncuran.
                </p>

                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-light border">
                            <div class="fw-bold text-dark tabular-nums">BEP</div>
                            <div class="text-muted" style="font-size: 0.74rem;">Analisis Finansial</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-light border">
                            <div class="fw-bold text-dark tabular-nums">5 Gates</div>
                            <div class="text-muted" style="font-size: 0.74rem;">Audit Kesiapan</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-light border">
                            <div class="fw-bold text-dark tabular-nums">IPA</div>
                            <div class="text-muted" style="font-size: 0.74rem;">Uji Pasar Token</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="td-card p-4">
                <h2 class="h5 fw-bold mb-1">Masuk ke Workspace Internal</h2>
                <p class="text-muted small mb-4">Masukkan username atau email terdaftar beserta password akun Anda.</p>

                <form method="POST" action="{{ route('login.attempt') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="loginInput" class="form-label fw-semibold small">Username atau Email</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                            <input type="text" id="loginInput" name="login" value="{{ old('login') }}"
                                   class="form-control @error('login') is-invalid @enderror"
                                   placeholder="username atau email" autocomplete="username" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="passwordInput" class="form-label fw-semibold small">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                            <input type="password" id="passwordInput" name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   placeholder="••••••••" autocomplete="current-password" required>
                        </div>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remember" id="rememberCheck">
                        <label class="form-check-label small text-muted" for="rememberCheck">Ingat sesi saya di perangkat ini</label>
                    </div>

                    <button type="submit" class="btn btn-td-primary w-100 py-2 mb-3">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sistem
                    </button>
                </form>

                <div class="border-top pt-3 mt-2">
                    <div class="small text-muted mb-2">Mengikuti uji pasar terbatas sebagai wisatawan atau responden?</div>
                    <a href="{{ route('respondent.entry') }}" class="btn btn-td-outline btn-sm w-100">
                        <i class="bi bi-qr-code-scan me-1"></i> Buka Portal Feedback Token
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
