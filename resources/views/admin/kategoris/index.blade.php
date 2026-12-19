@extends('layouts.app')

@section('title', 'Kelola Kategori Event')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">Master Kategori Event</h3>
    <a href="{{ route('admin.kategoris.create') }}" class="btn btn-primary btn-sm px-3 py-2">
        <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
    </a>
</div>

<div class="card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama Kategori</th>
                    <th>Slug</th>
                    <th>Jumlah Event</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kategoris as $kat)
                    <tr>
                        <td>{{ $loop->iteration + ($kategoris->currentPage() - 1) * $kategoris->perPage() }}</td>
                        <td class="fw-semibold">{{ $kat->nama_kategori }}</td>
                        <td><code>{{ $kat->slug }}</code></td>
                        <td><span class="badge bg-primary-subtle">{{ $kat->events_count }} event</span></td>
                        <td class="text-end">
                            <a href="{{ route('admin.kategoris.edit', $kat) }}" class="btn btn-sm btn-outline-warning">Edit</a>
                            <form action="{{ route('admin.kategoris.destroy', $kat) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kategori ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $kategoris->links() }}</div>
@endsection
