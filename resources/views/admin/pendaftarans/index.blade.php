@extends('layouts.app')

@section('title', 'Daftar Pendaftar')

@section('content')
<h3 class="fw-bold mb-3">Data Pendaftaran Peserta</h3>

<div class="card mb-3">
    <div class="card-body py-3">
        <form action="{{ route('admin.pendaftarans.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Kode tiket (SMK-...)">
            </div>
            <div class="col-md-4">
                <select name="event_id" class="form-select form-select-sm">
                    <option value="">Semua Event</option>
                    @foreach ($events as $ev)
                        <option value="{{ $ev->id }}" @selected((string) request('event_id') === (string) $ev->id)>{{ $ev->judul }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="menunggu_pembayaran" @selected(request('status') === 'menunggu_pembayaran')>Menunggu Pembayaran</option>
                    <option value="menunggu_verifikasi" @selected(request('status') === 'menunggu_verifikasi')>Menunggu Verifikasi</option>
                    <option value="terkonfirmasi" @selected(request('status') === 'terkonfirmasi')>Terkonfirmasi</option>
                    <option value="dibatalkan" @selected(request('status') === 'dibatalkan')>Dibatalkan</option>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode Tiket</th>
                    <th>Peserta</th>
                    <th>Event</th>
                    <th>Tgl Daftar</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pendaftarans as $item)
                    <tr>
                        <td><code class="fw-bold">{{ $item->kode_tiket }}</code></td>
                        <td>
                            <div class="fw-semibold small">{{ $item->peserta->user->name }}</div>
                            <div class="small text-muted">{{ $item->peserta->user->email }} &bull; {{ $item->peserta->no_hp }}</div>
                        </td>
                        <td class="small">{{ $item->event->judul }}</td>
                        <td class="small">{{ $item->tanggal_daftar->format('d M Y, H:i') }}</td>
                        <td><span class="badge bg-{{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada data pendaftaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $pendaftarans->links() }}</div>
@endsection
