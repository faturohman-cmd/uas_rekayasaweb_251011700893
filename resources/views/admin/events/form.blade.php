@extends('layouts.app')

@section('title', $event->exists ? 'Edit Event' : 'Tambah Event')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-3">{{ $event->exists ? 'Edit Event Seminar' : 'Tambah Event Seminar Baru' }}</h4>

                <form action="{{ $event->exists ? route('admin.events.update', $event) : route('admin.events.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @if ($event->exists) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Judul Event *</label>
                            <input type="text" name="judul" value="{{ old('judul', $event->judul) }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Kategori *</label>
                            <select name="kategori_event_id" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                @foreach ($kategoris as $kat)
                                    <option value="{{ $kat->id }}" @selected((string) old('kategori_event_id', $event->kategori_event_id) === (string) $kat->id)>
                                        {{ $kat->nama_kategori }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Pembicara *</label>
                            <input type="text" name="pembicara" value="{{ old('pembicara', $event->pembicara) }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Lokasi / Platform *</label>
                            <input type="text" name="lokasi" value="{{ old('lokasi', $event->lokasi) }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tanggal & Jam Mulai *</label>
                            <input type="datetime-local" name="tanggal_mulai" value="{{ old('tanggal_mulai', $event->tanggal_mulai?->format('Y-m-d\TH:i')) }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tanggal & Jam Selesai *</label>
                            <input type="datetime-local" name="tanggal_selesai" value="{{ old('tanggal_selesai', $event->tanggal_selesai?->format('Y-m-d\TH:i')) }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Kuota Peserta *</label>
                            <input type="number" name="kuota" min="1" value="{{ old('kuota', $event->kuota) }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Harga (Rp, 0 = Gratis) *</label>
                            <input type="number" name="harga" min="0" value="{{ old('harga', $event->harga) }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Status *</label>
                            <select name="status" class="form-select" required>
                                @foreach (['dibuka', 'penuh', 'ditutup', 'selesai'] as $st)
                                    <option value="{{ $st }}" @selected(old('status', $event->status) === $st)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Preset Banner Event (Midnight Emerald)</label>
                            <select name="banner" id="bannerSelect" class="form-select mb-3">
                                @foreach ($bannerOptions as $path => $label)
                                    <option value="{{ $path }}" @selected(old('banner', $event->bannerPath()) === $path)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <label class="form-label small fw-semibold">Atau Upload Banner Kustom (Opsional, JPG/PNG maks. 2 MB)</label>
                            <input type="file" name="banner_file" id="bannerFile" class="form-control" accept=".jpg,.jpeg,.png">
                            <div class="form-text">Jika file kustom diunggah, gambar tersebut diprioritaskan menggantikan preset.</div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Preview Banner (16:9)</label>
                            <div class="banner-preview-box">
                                <img id="bannerPreview" src="{{ $event->bannerUrl() }}" alt="Preview Banner" class="event-banner-img">
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Deskripsi Lengkap *</label>
                            <textarea name="deskripsi" rows="4" class="form-control" required>{{ old('deskripsi', $event->deskripsi) }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan Event</button>
                        <a href="{{ route('admin.events.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const selectEl = document.getElementById('bannerSelect');
    const fileEl = document.getElementById('bannerFile');
    const previewEl = document.getElementById('bannerPreview');
    const baseUrl = "{{ rtrim(asset(''), '/') }}";

    if (selectEl && previewEl) {
        selectEl.addEventListener('change', () => {
            if (!fileEl.files.length) {
                previewEl.src = baseUrl + '/' + selectEl.value;
            }
        });
    }
    if (fileEl && previewEl) {
        fileEl.addEventListener('change', () => {
            const file = fileEl.files[0];
            if (file) {
                previewEl.src = URL.createObjectURL(file);
            }
        });
    }
});
</script>
@endpush
