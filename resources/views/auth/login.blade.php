@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-5">
        <div class="card">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <span class="brand-mark mx-auto mb-3" style="width:48px;height:48px;font-size:1.35rem;border-radius:14px;">
                        <i class="bi bi-ticket-perforated-fill"></i>
                    </span>
                    <h3 class="fw-bold mb-1">Masuk ke SeminarKu</h3>
                    <p class="text-muted small mb-0">Gunakan akun Admin atau Peserta Anda untuk melanjutkan.</p>
                </div>

                <form action="{{ route('login.attempt') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                    </div>
                    <div class="form-check mb-4">
                        <input type="checkbox" name="remember" id="remember" class="form-check-input">
                        <label for="remember" class="form-check-label small text-secondary">Ingat saya</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">Masuk</button>
                </form>

                <div class="text-center small mt-3 text-muted">
                    Belum punya akun? <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Daftar Peserta</a>
                </div>

                <hr class="my-4">
                <div class="small info-subbox">
                    <div class="fw-semibold text-primary mb-1"><i class="bi bi-key me-1"></i> Akun Demo (Seeder)</div>
                    <div class="mb-1">Admin: <code>admin@seminarku.test</code></div>
                    <div class="mb-1">Peserta: <code>faturohman@seminarku.test</code></div>
                    <div>Password: <code>Password123!</code></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
