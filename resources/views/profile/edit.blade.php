@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-1">Profil Akun</h4>
                <p class="small text-muted mb-4">Email: <strong class="text-white">{{ $user->email }}</strong> &bull; Peran: <span class="badge bg-primary-subtle text-uppercase">{{ $user->role }}</span></p>

                <form action="{{ route('profile.update') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                    </div>

                    @if ($user->isPeserta())
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">NIM / NIK</label>
                                <input type="text" name="nim_nik" value="{{ old('nim_nik', $user->peserta?->nim_nik) }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
                                <input type="text" name="no_hp" value="{{ old('no_hp', $user->peserta?->no_hp) }}" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Instansi / Kampus</label>
                                <input type="text" name="instansi" value="{{ old('instansi', $user->peserta?->instansi) }}" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Alamat</label>
                                <textarea name="alamat" rows="2" class="form-control">{{ old('alamat', $user->peserta?->alamat) }}</textarea>
                            </div>
                        </div>
                    @endif

                    <button type="submit" class="btn btn-primary fw-semibold mt-4 px-4">Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
