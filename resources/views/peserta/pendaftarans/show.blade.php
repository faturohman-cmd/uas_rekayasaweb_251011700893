@extends('layouts.app')

@section('title', 'Tiket '.$pendaftaran->kode_tiket)

@section('content')
<div class="mb-3 no-print">
    <a href="{{ route('peserta.pendaftarans.index') }}" class="text-decoration-none small">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Tiket Saya
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="ticket-box p-4">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                <div>
                    <div class="small text-muted text-uppercase fw-semibold">E-Ticket SeminarKu</div>
                    <h3 class="fw-bold text-primary mb-0">{{ $pendaftaran->kode_tiket }}</h3>
                </div>
                <span class="badge bg-{{ $pendaftaran->statusBadgeClass() }} fs-6">{{ $pendaftaran->statusLabel() }}</span>
            </div>

            <div class="mb-3 rounded-3 overflow-hidden border no-print" style="max-height:190px;">
                <img src="{{ $pendaftaran->event->bannerUrl() }}" alt="{{ $pendaftaran->event->judul }}" class="w-100 h-100" style="object-fit:cover;max-height:190px;">
            </div>

            <h4 class="fw-bold mb-1">{{ $pendaftaran->event->judul }}</h4>
            <p class="small text-muted mb-3">{{ $pendaftaran->event->kategoriEvent->nama_kategori }} &bull; Pembicara: {{ $pendaftaran->event->pembicara }}</p>

            <div class="row g-3 small mb-3">
                <div class="col-sm-6">
                    <div class="info-subbox h-100">
                        <div class="text-muted">Nama Peserta</div>
                        <div class="fw-semibold">{{ $pendaftaran->peserta->user->name }}</div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="info-subbox h-100">
                        <div class="text-muted">NIM / NIK</div>
                        <div class="fw-semibold">{{ $pendaftaran->peserta->nim_nik ?: '-' }}</div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="info-subbox h-100">
                        <div class="text-muted">Jadwal Event</div>
                        <div class="fw-semibold">{{ $pendaftaran->event->tanggal_mulai->format('d M Y, H:i') }} WIB</div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="info-subbox h-100">
                        <div class="text-muted">Lokasi</div>
                        <div class="fw-semibold">{{ $pendaftaran->event->lokasi }}</div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="info-subbox h-100">
                        <div class="text-muted">Biaya</div>
                        <div class="fw-semibold">{{ $pendaftaran->event->isGratis() ? 'GRATIS' : 'Rp '.number_format($pendaftaran->event->harga, 0, ',', '.') }}</div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="info-subbox h-100">
                        <div class="text-muted">Tanggal Daftar</div>
                        <div class="fw-semibold">{{ $pendaftaran->tanggal_daftar->format('d M Y, H:i') }}</div>
                    </div>
                </div>
            </div>

            @if ($pendaftaran->catatan)
                <div class="info-subbox small mb-3"><strong>Catatan:</strong> {{ $pendaftaran->catatan }}</div>
            @endif

            <div class="d-flex flex-wrap gap-2 pt-3 border-top no-print">
                @if ($pendaftaran->status === 'terkonfirmasi')
                    <button type="button" onclick="window.print()" class="btn btn-success btn-sm">
                        <i class="bi bi-printer me-1"></i> Cetak E-Ticket
                    </button>
                @endif
                @can('cancel', $pendaftaran)
                    <form action="{{ route('peserta.pendaftarans.cancel', $pendaftaran) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan pendaftaran ini?');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-x-circle me-1"></i> Batalkan Pendaftaran
                        </button>
                    </form>
                @endcan
            </div>
        </div>
    </div>

    <div class="col-lg-5 no-print">
        <div class="card">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-credit-card me-2 text-primary"></i>Informasi Pembayaran</h5>

                @if ($pendaftaran->event->isGratis())
                    <div class="alert alert-success small mb-0">
                        Event ini <strong>GRATIS</strong>. Tiket Anda otomatis terkonfirmasi tanpa perlu mengunggah bukti pembayaran.
                    </div>
                @else
                    @if ($pendaftaran->pembayaran)
                        @php
                            $vBadge = match($pendaftaran->pembayaran->status_verifikasi) {
                                'valid' => 'success',
                                'ditolak' => 'danger',
                                default => 'warning',
                            };
                        @endphp
                        <div class="info-subbox mb-3 small">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Status Verifikasi</span>
                                <span class="badge bg-{{ $vBadge }} text-uppercase">{{ $pendaftaran->pembayaran->status_verifikasi }}</span>
                            </div>
                            <div>Nominal: <strong>Rp {{ number_format($pendaftaran->pembayaran->jumlah_bayar, 0, ',', '.') }}</strong></div>
                            <div>Metode: <strong>{{ strtoupper(str_replace('_', ' ', $pendaftaran->pembayaran->metode_pembayaran)) }}</strong></div>
                            <div>File: <span>{{ $pendaftaran->pembayaran->bukti_nama_asli }}</span></div>
                            @if ($pendaftaran->pembayaran->catatan_admin)
                                <div class="alert alert-{{ $pendaftaran->pembayaran->status_verifikasi === 'ditolak' ? 'danger' : 'info' }} py-2 px-3 mt-2 mb-2">
                                    <strong>Catatan Admin:</strong> {{ $pendaftaran->pembayaran->catatan_admin }}
                                </div>
                            @endif
                            <div class="mt-2 d-flex gap-2">
                                <a href="{{ route('pembayarans.bukti', $pendaftaran->pembayaran) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i> Lihat Bukti
                                </a>
                                <a href="{{ route('pembayarans.bukti', [$pendaftaran->pembayaran, 'download' => 1]) }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-download me-1"></i> Unduh
                                </a>
                            </div>
                        </div>
                    @endif

                    @can('uploadBukti', $pendaftaran)
                        <form action="{{ route('peserta.pembayarans.store', $pendaftaran) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Metode Pembayaran</label>
                                <select name="metode_pembayaran" class="form-select" required>
                                    <option value="transfer_bank">Transfer Bank (BCA / BRI / Mandiri)</option>
                                    <option value="qris">QRIS</option>
                                    <option value="e_wallet">E-Wallet (DANA / OVO / GoPay)</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Unggah Bukti Bayar (JPG/PNG/PDF, maks. 2 MB)</label>
                                <input type="file" name="bukti" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                                <div class="form-text">File disimpan pada disk privat & hanya dapat diakses oleh Anda dan Admin.</div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-semibold">
                                <i class="bi bi-upload me-1"></i> Kirim Bukti Pembayaran
                            </button>
                        </form>
                    @endcan

                    @if ($pendaftaran->status === 'menunggu_verifikasi')
                        <div class="alert alert-info small mb-0 mt-3">
                            Bukti pembayaran Anda sedang dalam proses verifikasi oleh Admin.
                        </div>
                    @elseif ($pendaftaran->status === 'terkonfirmasi')
                        <div class="alert alert-success small mb-0 mt-3">
                            Pembayaran terverifikasi! Silakan cetak e-ticket Anda di sebelah kiri.
                        </div>
                    @elseif ($pendaftaran->status === 'dibatalkan')
                        <div class="alert alert-secondary small mb-0 mt-3">
                            Pendaftaran ini telah dibatalkan.
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
