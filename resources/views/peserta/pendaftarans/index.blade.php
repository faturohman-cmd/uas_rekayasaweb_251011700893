@extends('layouts.app')

@section('title', 'Tiket Saya')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold mb-0">Tiket & Riwayat Pendaftaran Saya</h3>
        <div class="text-muted small">Pantau status verifikasi pembayaran dan cetak e-ticket Anda.</div>
    </div>
    <a href="{{ route('home') }}" class="btn btn-primary btn-sm px-3 py-2"><i class="bi bi-plus-circle me-1"></i> Cari Event Lain</a>
</div>

<div class="card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode Tiket</th>
                    <th>Event</th>
                    <th>Jadwal</th>
                    <th>Biaya</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pendaftarans as $item)
                    <tr>
                        <td><code class="fw-bold">{{ $item->kode_tiket }}</code></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ $item->event->bannerUrl() }}" alt="" class="admin-thumb" style="width:54px;height:30px;">
                                <div>
                                    <div class="fw-semibold">{{ $item->event->judul }}</div>
                                    <div class="small text-muted">{{ $item->event->kategoriEvent->nama_kategori }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="small">{{ $item->event->tanggal_mulai->format('d M Y, H:i') }}</td>
                        <td class="small fw-semibold">
                            {{ $item->event->isGratis() ? 'Gratis' : 'Rp '.number_format($item->event->harga, 0, ',', '.') }}
                        </td>
                        <td><span class="badge bg-{{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('peserta.pendaftarans.show', $item) }}" class="btn btn-sm btn-outline-primary">
                                Detail / Bayar
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">Belum ada tiket terdaftar. Yuk jelajahi katalog event!</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if (method_exists($pendaftarans, 'links'))
    <div class="mt-3">{{ $pendaftarans->links() }}</div>
@endif
@endsection
