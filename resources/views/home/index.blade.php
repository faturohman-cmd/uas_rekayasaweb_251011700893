@extends('layouts.app')

@section('title', 'Katalog Event')

@section('content')
<div class="hero-banner p-4 p-md-5 mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <span class="hero-eyebrow mb-3"><i class="bi bi-stars"></i> Platform Pendaftaran Seminar</span>
            <h1 class="display-6 fw-bold mb-2">Temukan Seminar, Workshop, & Tiket Event Terpercaya</h1>
            <p class="lead mb-0 text-secondary" style="font-size: 1.05rem;">Daftar cepat dengan validasi kuota otomatis, kode tiket unik, serta verifikasi bukti pembayaran privat yang aman.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
            <div class="d-flex flex-wrap justify-content-lg-end gap-2 mb-3">
                <div class="hero-stat-pill text-start">
                    <div class="small text-muted">Event Tersedia</div>
                    <div class="fw-bold fs-5 text-primary">{{ $events->total() }}</div>
                </div>
                <div class="hero-stat-pill text-start">
                    <div class="small text-muted">Kategori</div>
                    <div class="fw-bold fs-5 text-white">{{ $kategoris->count() }}</div>
                </div>
            </div>
            @guest
                <a href="{{ route('register') }}" class="btn btn-primary fw-semibold px-4 me-2">Daftar Gratis</a>
                <a href="{{ route('login') }}" class="btn btn-outline-primary fw-semibold px-3">Masuk</a>
            @else
                @if (auth()->user()->isPeserta())
                    <a href="{{ route('peserta.pendaftarans.index') }}" class="btn btn-primary fw-semibold px-4">
                        <i class="bi bi-ticket-perforated me-1"></i> Lihat Tiket Saya
                    </a>
                @else
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-primary fw-semibold px-4">
                        <i class="bi bi-speedometer2 me-1"></i> Dashboard Admin
                    </a>
                @endif
            @endguest
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form action="{{ route('home') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Cari Event / Pembicara / Lokasi</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Contoh: Laravel, AI, Figma...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Kategori</label>
                <select name="kategori_id" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoris as $kat)
                        <option value="{{ $kat->id }}" @selected((string) request('kategori_id') === (string) $kat->id)>
                            {{ $kat->nama_kategori }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    <option value="dibuka" @selected(request('status') === 'dibuka')>Dibuka</option>
                    <option value="penuh" @selected(request('status') === 'penuh')>Penuh</option>
                    <option value="ditutup" @selected(request('status') === 'ditutup')>Ditutup</option>
                    <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Biaya</label>
                <select name="harga" class="form-select">
                    <option value="">Semua</option>
                    <option value="gratis" @selected(request('harga') === 'gratis')>Gratis</option>
                    <option value="berbayar" @selected(request('harga') === 'berbayar')>Berbayar</option>
                </select>
            </div>
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-primary" aria-label="Cari"><i class="bi bi-search"></i></button>
            </div>
        </form>
    </div>
</div>

@if ($events->isEmpty())
    <div class="card text-center py-5">
        <div class="card-body">
            <i class="bi bi-calendar-x display-4 text-muted"></i>
            <h5 class="mt-3">Tidak ada event yang cocok dengan filter</h5>
            <a href="{{ route('home') }}" class="btn btn-outline-primary btn-sm mt-2">Reset Filter</a>
        </div>
    </div>
@else
    <div class="row g-4">
        @foreach ($events as $event)
            @php
                $badge = match($event->status) {
                    'dibuka' => 'success',
                    'penuh' => 'danger',
                    'ditutup' => 'warning',
                    default => 'secondary',
                };
            @endphp
            <div class="col-md-6 col-lg-4">
                <div class="card event-card h-100">
                    <a href="{{ route('events.show', $event->slug) }}" class="event-banner-wrap d-block text-decoration-none">
                        <img src="{{ $event->bannerUrl() }}" alt="{{ $event->judul }}" class="event-banner-img" loading="lazy">
                        <span class="event-banner-scrim"></span>
                        <div class="event-banner-badges">
                            <span class="badge badge-glass">{{ $event->kategoriEvent->nama_kategori }}</span>
                            <span class="badge bg-{{ $badge }} text-uppercase">{{ $event->status }}</span>
                        </div>
                    </a>
                    <div class="card-body d-flex flex-column p-4">
                        <h5 class="card-title fw-bold mb-2">{{ $event->judul }}</h5>
                        <p class="small text-muted mb-3">{{ \Illuminate\Support\Str::limit($event->deskripsi, 100) }}</p>

                        <ul class="list-unstyled small text-secondary mb-3 mt-auto">
                            <li class="mb-1"><i class="bi bi-person-badge me-2 text-primary"></i>{{ $event->pembicara }}</li>
                            <li class="mb-1"><i class="bi bi-calendar3 me-2 text-primary"></i>{{ $event->tanggal_mulai->format('d M Y, H:i') }} WIB</li>
                            <li class="mb-1"><i class="bi bi-geo-alt me-2 text-primary"></i>{{ $event->lokasi }}</li>
                            <li><i class="bi bi-people me-2 text-primary"></i>Sisa kuota: <strong class="text-white">{{ $event->sisaKuota() }}</strong> / {{ $event->kuota }}</li>
                        </ul>

                        <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                            <span class="fw-bold fs-6 {{ $event->isGratis() ? 'text-success' : 'text-white' }}">
                                {{ $event->isGratis() ? 'GRATIS' : 'Rp '.number_format($event->harga, 0, ',', '.') }}
                            </span>
                            <a href="{{ route('events.show', $event->slug) }}" class="btn btn-outline-primary btn-sm px-3">
                                Detail <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $events->links() }}
    </div>
@endif
@endsection
