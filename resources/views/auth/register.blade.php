@extends('layouts.app')

@section('title', 'Daftar Akun Peserta')

@section('content')
<div class="row justify-content-center py-3">
    <div class="col-md-7">
        <div class="card">
            <div class="card-body p-4 p-md-5">
                <h3 class="fw-bold mb-1">Registrasi Peserta SeminarKu</h3>
                <p class="text-muted small mb-4">Lengkapi biodata peserta untuk mendaftar seminar dan mengunduh e-ticket.</p>

                <form action="{{ route('register.store') }}" method="POST">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Lengkap *</label>
                            <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email *</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">NIM / NIK</label>
                            <input type="text" name="nim_nik" value="{{ old('nim_nik') }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. HP / WhatsApp *</label>
                            <input type="text" name="no_hp" value="{{ old('no_hp') }}" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Instansi / Kampus</label>
                            <input type="text" name="instansi" value="{{ old('instansi') }}" class="form-control" placeholder="Contoh: Universitas Pamulang">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Alamat</label>
                            <textarea name="alamat" rows="2" class="form-control">{{ old('alamat') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Password (min. 8 karakter) *</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Konfirmasi Password *</label>
                            <input type="password" name="password_confirmation" class="form-control" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-semibold py-2 mt-4">Daftar Sekarang</button>
                </form>

                <div class="text-center small mt-3 text-muted">
                    Sudah punya akun? <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Masuk di sini</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
