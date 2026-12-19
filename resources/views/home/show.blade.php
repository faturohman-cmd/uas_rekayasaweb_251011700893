@extends('layouts.app')

@section('title', $event->judul)

@section('content')
<div class="mb-3">
    <a href="{{ route('home') }}" class="text-decoration-none small"><i class="bi bi-arrow-left me-1"></i> Kembali ke Katalog</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card overflow-hidden">
            <div class="detail-banner-wrap">
                <img src="{{ $event->bannerUrl() }}" alt="{{ $event->judul }}" class="event-banner-img">
                <span class="event-banner-scrim"></span>
                <div class="event-banner-badges">
                    <span class="badge badge-glass">{{ $event->kategoriEvent->nama_kategori }}</span>
                    @php
                        $badge = match($event->status) {
                            'dibuka' => 'success',
                            'penuh' => 'danger',
                            'ditutup' => 'warning',
                            default => 'secondary',
                        };
                    @endphp
                    <div class="d-flex gap-2">
                        <span class="badge bg-{{ $badge }} text-uppercase">{{ $event->status }}</span>
                        <span class="badge badge-glass">
                            {{ $event->isGratis() ? 'Gratis' : 'Berbayar' }}
                        </span>
                    </div>
                </div>
            </div>
            <div class="card-body p-4">
                <h2 class="fw-bold mb-3">{{ $event->judul }}</h2>
                <p class="text-secondary lh-lg mb-4">{{ $event->deskripsi }}</p>

                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <div class="info-subbox h-100">
                            <div class="text-muted mb-1"><i class="bi bi-person-badge text-primary me-1"></i> Pembicara</div>
                            <div class="fw-semibold fs-6">{{ $event->pembicara }}</div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="info-subbox h-100">
                            <div class="text-muted mb-1"><i class="bi bi-geo-alt text-primary me-1"></i> Lokasi</div>
                            <div class="fw-semibold fs-6">{{ $event->lokasi }}</div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="info-subbox h-100">
                            <div class="text-muted mb-1"><i class="bi bi-calendar-check text-primary me-1"></i> Waktu Mulai</div>
                            <div class="fw-semibold">{{ $event->tanggal_mulai->format('d M Y, H:i') }} WIB</div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="info-subbox h-100">
                            <div class="text-muted mb-1"><i class="bi bi-calendar2-x text-primary me-1"></i> Waktu Selesai</div>
                            <div class="fw-semibold">{{ $event->tanggal_selesai->format('d M Y, H:i') }} WIB</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card sticky-top" style="top: 90px;">
            <div class="card-body p-4">
                <div class="text-muted small">Biaya Pendaftaran</div>
                <div class="fs-2 fw-bold mb-3 {{ $event->isGratis() ? 'text-success' : 'text-primary' }}">
                    {{ $event->isGratis() ? 'GRATIS' : 'Rp '.number_format($event->harga, 0, ',', '.') }}
                </div>

                @php
                    $terdaftar = $event->activeRegistrationsCount();
                    $persen = $event->kuota > 0 ? min(100, round(($terdaftar / $event->kuota) * 100)) : 100;
                @endphp
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-secondary">Kuota Terisi</span>
                    <strong>{{ $terdaftar }} / {{ $event->kuota }}</strong>
                </div>
                <div class="progress mb-2" style="height: 9px;">
                    <div class="progress-bar {{ $persen >= 100 ? 'bg-danger' : 'bg-primary' }}" style="width: {{ $persen }}%;"></div>
                </div>
                <div class="small text-muted mb-4">Sisa kursi tersedia: <strong class="text-white">{{ $event->sisaKuota() }}</strong></div>

                @guest
                    <div class="alert alert-info small">Silakan masuk atau buat akun peserta terlebih dahulu untuk mendaftar.</div>
                    <a href="{{ route('login') }}" class="btn btn-primary w-100 fw-semibold mb-2">Masuk untuk Mendaftar</a>
                    <a href="{{ route('register') }}" class="btn btn-outline-primary w-100">Buat Akun Peserta</a>
                @else
                    @if (auth()->user()->isAdmin())
                        <div class="alert alert-secondary small mb-3">Anda sedang login sebagai <strong>Admin</strong>.</div>
                        <a href="{{ route('admin.events.edit', $event) }}" class="btn btn-outline-primary w-100">
                            <i class="bi bi-pencil-square me-1"></i> Edit Event Ini
                        </a>
                    @elseif ($pendaftaranSaya)
                        <div class="alert alert-success small">
                            Anda sudah terdaftar! Kode tiket: <strong>{{ $pendaftaranSaya->kode_tiket }}</strong>
                            <div class="mt-1">Status: <span class="badge bg-{{ $pendaftaranSaya->statusBadgeClass() }}">{{ $pendaftaranSaya->statusLabel() }}</span></div>
                        </div>
                        <a href="{{ route('peserta.pendaftarans.show', $pendaftaranSaya) }}" class="btn btn-success w-100 fw-semibold">
                            <i class="bi bi-ticket-perforated me-1"></i> Lihat Tiket & Pembayaran
                        </a>
                    @elseif ($event->sudahLewat() || $event->status !== 'dibuka' || $event->sisaKuota() <= 0)
                        <div class="alert alert-warning small mb-0">
                            @if ($event->sudahLewat() || $event->status === 'selesai')
                                Pendaftaran ditutup karena jadwal event sudah lewat/selesai.
                            @elseif ($event->status === 'penuh' || $event->sisaKuota() <= 0)
                                Maaf, kuota event ini sudah penuh.
                            @else
                                Pendaftaran untuk event ini sedang ditutup.
                            @endif
                        </div>
                    @else
                        <form action="{{ route('peserta.pendaftarans.store', $event) }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Catatan (Opsional)</label>
                                <textarea name="catatan" rows="2" class="form-control" placeholder="Pertanyaan atau kebutuhan khusus...">{{ old('catatan') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                                <i class="bi bi-check2-circle me-1"></i> Daftar Event Sekarang
                            </button>
                        </form>
                    @endif
                @endguest
            </div>
        </div>
    </div>
</div>
@endsection
