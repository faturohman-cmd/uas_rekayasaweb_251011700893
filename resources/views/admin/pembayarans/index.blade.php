@extends('layouts.app')

@section('title', 'Verifikasi Pembayaran')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="fw-bold mb-0">Verifikasi Bukti Pembayaran</h3>
    <div class="btn-group btn-group-sm">
        <a href="{{ route('admin.pembayarans.index') }}" class="btn btn-outline-primary {{ !request('status_verifikasi') ? 'active' : '' }}">Semua</a>
        <a href="{{ route('admin.pembayarans.index', ['status_verifikasi' => 'pending']) }}" class="btn btn-outline-warning {{ request('status_verifikasi') === 'pending' ? 'active' : '' }}">Pending</a>
        <a href="{{ route('admin.pembayarans.index', ['status_verifikasi' => 'valid']) }}" class="btn btn-outline-success {{ request('status_verifikasi') === 'valid' ? 'active' : '' }}">Valid</a>
        <a href="{{ route('admin.pembayarans.index', ['status_verifikasi' => 'ditolak']) }}" class="btn btn-outline-danger {{ request('status_verifikasi') === 'ditolak' ? 'active' : '' }}">Ditolak</a>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tiket / Event</th>
                    <th>Peserta</th>
                    <th>Nominal & Metode</th>
                    <th>Bukti Privat</th>
                    <th>Status</th>
                    <th>Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pembayarans as $bayar)
                    @php
                        $vBadge = match($bayar->status_verifikasi) {
                            'valid' => 'success',
                            'ditolak' => 'danger',
                            default => 'warning',
                        };
                    @endphp
                    <tr>
                        <td>
                            <code class="fw-bold">{{ $bayar->pendaftaran->kode_tiket }}</code>
                            <div class="small text-muted">{{ $bayar->pendaftaran->event->judul }}</div>
                        </td>
                        <td class="small">{{ $bayar->pendaftaran->peserta->user->name }}</td>
                        <td class="small">
                            <div class="fw-semibold">Rp {{ number_format($bayar->jumlah_bayar, 0, ',', '.') }}</div>
                            <span class="text-muted">{{ strtoupper(str_replace('_', ' ', $bayar->metode_pembayaran)) }}</span>
                        </td>
                        <td>
                            <a href="{{ route('pembayarans.bukti', $bayar) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-file-earmark-lock me-1"></i> Buka
                            </a>
                        </td>
                        <td>
                            <span class="badge bg-{{ $vBadge }} text-uppercase">{{ $bayar->status_verifikasi }}</span>
                            @if ($bayar->catatan_admin)
                                <div class="small text-muted mt-1">{{ $bayar->catatan_admin }}</div>
                            @endif
                        </td>
                        <td style="min-width: 240px;">
                            <form action="{{ route('admin.pembayarans.verify', $bayar) }}" method="POST" class="d-flex flex-column gap-1">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="catatan_admin" class="form-control form-control-sm" placeholder="Catatan admin (opsional)" value="{{ $bayar->catatan_admin }}">
                                <div class="d-flex gap-1">
                                    <button type="submit" name="status_verifikasi" value="valid" class="btn btn-success btn-sm flex-fill">Valid</button>
                                    <button type="submit" name="status_verifikasi" value="ditolak" class="btn btn-danger btn-sm flex-fill">Tolak</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada bukti pembayaran masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $pembayarans->links() }}</div>
@endsection
