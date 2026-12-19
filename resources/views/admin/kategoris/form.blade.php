@extends('layouts.app')

@section('title', $kategori->exists ? 'Edit Kategori' : 'Tambah Kategori')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-3">{{ $kategori->exists ? 'Edit Kategori Event' : 'Tambah Kategori Event' }}</h4>

                <form action="{{ $kategori->exists ? route('admin.kategoris.update', $kategori) : route('admin.kategoris.store') }}" method="POST">
                    @csrf
                    @if ($kategori->exists) @method('PUT') @endif

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Kategori *</label>
                        <input type="text" name="nama_kategori" value="{{ old('nama_kategori', $kategori->nama_kategori) }}" class="form-control" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Deskripsi</label>
                        <textarea name="deskripsi" rows="3" class="form-control">{{ old('deskripsi', $kategori->deskripsi) }}</textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan</button>
                        <a href="{{ route('admin.kategoris.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
