@extends('layouts.app')

@section('title', 'Kelola Event')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h3 class="fw-bold mb-0">Kelola Event Seminar</h3>
    <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm px-3 py-2">
        <i class="bi bi-plus-lg me-1"></i> Tambah Event
    </a>
</div>

<form action="{{ route('admin.events.index') }}" method="GET" class="mb-3 row g-2">
    <div class="col-md-4">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari judul event...">
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
    </div>
</form>

<div class="card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Banner & Judul</th>
                    <th>Jadwal</th>
                    <th>Kuota</th>
                    <th>Harga</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($events as $event)
                    @php
                        $badge = match($event->status) {
                            'dibuka' => 'success',
                            'penuh' => 'danger',
                            'ditutup' => 'warning',
                            default => 'secondary',
                        };
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img src="{{ $event->bannerUrl() }}" alt="{{ $event->judul }}" class="admin-thumb">
                                <div>
                                    <div class="fw-semibold">{{ $event->judul }}</div>
                                    <div class="small text-muted">{{ $event->kategoriEvent->nama_kategori }} &bull; {{ $event->pembicara }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="small">{{ $event->tanggal_mulai->format('d M Y, H:i') }}</td>
                        <td class="small"><strong>{{ $event->terdaftar_count }}</strong> / {{ $event->kuota }}</td>
                        <td class="small">{{ $event->isGratis() ? 'Gratis' : 'Rp '.number_format($event->harga, 0, ',', '.') }}</td>
                        <td><span class="badge bg-{{ $badge }} text-uppercase">{{ $event->status }}</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('events.show', $event->slug) }}" target="_blank" class="btn btn-sm btn-outline-info">Lihat</a>
                            <a href="{{ route('admin.events.edit', $event) }}" class="btn btn-sm btn-outline-warning">Edit</a>
                            <form action="{{ route('admin.events.destroy', $event) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus event beserta seluruh pendaftarannya?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada event seminar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $events->links() }}</div>
@endsection
