@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold mb-0">Dashboard Admin SeminarKu</h3>
        <div class="text-muted small">Ringkasan event, peserta terdaftar, dan verifikasi pembayaran.</div>
    </div>
    <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm px-3 py-2">
        <i class="bi bi-plus-lg me-1"></i> Tambah Event Baru
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-2">
        <div class="stat-tile text-center">
            <div class="small text-muted">Kategori</div>
            <div class="fs-2 fw-bold text-primary">{{ $stats['total_kategori'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-tile text-center">
            <div class="small text-muted">Total Event</div>
            <div class="fs-2 fw-bold text-white">{{ $stats['total_event'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-tile text-center">
            <div class="small text-muted">Event Dibuka</div>
            <div class="fs-2 fw-bold text-success">{{ $stats['event_dibuka'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-tile text-center">
            <div class="small text-muted">Pendaftar Aktif</div>
            <div class="fs-2 fw-bold text-info">{{ $stats['total_pendaftaran'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-tile text-center">
            <div class="small text-muted">Tiket Aktif</div>
            <div class="fs-2 fw-bold text-success">{{ $stats['tiket_terkonfirmasi'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-tile text-center">
            <div class="small text-muted">Bayar Pending</div>
            <div class="fs-2 fw-bold text-warning">{{ $stats['pembayaran_pending'] }}</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card overflow-hidden">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-warning me-2"></i>Pembayaran Menunggu Verifikasi</h6>
                <a href="{{ route('admin.pembayarans.index') }}" class="small text-decoration-none">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Tiket</th><th>Peserta</th><th>Nominal</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($pembayaranPending as $bayar)
                            <tr>
                                <td><code>{{ $bayar->pendaftaran->kode_tiket }}</code></td>
                                <td class="small">{{ $bayar->pendaftaran->peserta->user->name }}</td>
                                <td class="small">Rp {{ number_format($bayar->jumlah_bayar, 0, ',', '.') }}</td>
                                <td><a href="{{ route('admin.pembayarans.index', ['status_verifikasi' => 'pending']) }}" class="btn btn-sm btn-outline-primary">Cek</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted small">Tidak ada pembayaran pending.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card overflow-hidden">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-calendar2-week text-primary me-2"></i>Event Terbaru</h6>
                <a href="{{ route('admin.events.index') }}" class="small text-decoration-none">Kelola Event</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Judul</th><th>Kuota</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($eventTerbaru as $ev)
                            <tr>
                                <td class="small fw-semibold">
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $ev->bannerUrl() }}" alt="" class="admin-thumb" style="width:46px;height:26px;">
                                        <span>{{ $ev->judul }}</span>
                                    </div>
                                </td>
                                <td class="small">{{ $ev->terdaftar_count }} / {{ $ev->kuota }}</td>
                                <td><span class="badge bg-{{ $ev->status === 'dibuka' ? 'success' : ($ev->status === 'penuh' ? 'danger' : 'secondary') }} text-uppercase">{{ $ev->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center py-4 text-muted small">Belum ada event.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card overflow-hidden mt-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-broadcast text-primary me-2"></i>Data Event Live (REST API v1)</h6>
        <button type="button" id="btn-reload-api" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-arrow-clockwise me-1"></i> Muat Ulang
        </button>
    </div>
    <div class="card-body">
        <div id="api-loading" class="text-center py-3 text-muted small">
            <span class="spinner-border spinner-border-sm text-primary me-2" role="status"></span>
            Memuat data dari /api/v1/events...
        </div>
        <div id="api-error" class="alert alert-danger small mb-0 d-none" role="alert"></div>
        <div id="api-table-wrap" class="table-responsive d-none">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr><th>Event</th><th>Kategori</th><th>Sisa Kuota</th><th>Biaya</th><th>Status</th></tr>
                </thead>
                <tbody id="api-events-body"></tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const endpoint = "{{ url('/api/v1/events') }}?per_page=5&sort=terdekat";
    const loadingEl = document.getElementById('api-loading');
    const errorEl = document.getElementById('api-error');
    const tableWrap = document.getElementById('api-table-wrap');
    const tbody = document.getElementById('api-events-body');
    const reloadBtn = document.getElementById('btn-reload-api');

    async function loadEventsFromApi() {
        loadingEl.classList.remove('d-none');
        errorEl.classList.add('d-none');
        tableWrap.classList.add('d-none');
        reloadBtn.disabled = true;

        try {
            const res = await fetch(endpoint, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error(`HTTP ${res.status} saat memuat API.`);

            const json = await res.json();
            tbody.innerHTML = '';

            if (!json.success || !Array.isArray(json.data) || json.data.length === 0) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 5;
                td.className = 'text-center text-muted small py-3';
                td.textContent = 'Belum ada data event dari API.';
                tr.appendChild(td);
                tbody.appendChild(tr);
            } else {
                json.data.forEach((ev) => {
                    const tr = document.createElement('tr');

                    const tdJudul = document.createElement('td');
                    tdJudul.className = 'small fw-semibold';
                    tdJudul.textContent = ev.judul;

                    const tdKat = document.createElement('td');
                    tdKat.className = 'small text-muted';
                    tdKat.textContent = ev.kategori?.nama_kategori ?? '-';

                    const tdKuota = document.createElement('td');
                    tdKuota.className = 'small';
                    tdKuota.textContent = `${ev.sisa_kuota} / ${ev.kuota}`;

                    const tdHarga = document.createElement('td');
                    tdHarga.className = 'small';
                    tdHarga.textContent = ev.gratis ? 'GRATIS' : `Rp ${Number(ev.harga).toLocaleString('id-ID')}`;

                    const tdStatus = document.createElement('td');
                    const badge = document.createElement('span');
                    const color = ev.status === 'dibuka' ? 'success' : (ev.status === 'penuh' ? 'danger' : 'secondary');
                    badge.className = `badge bg-${color} text-uppercase`;
                    badge.textContent = ev.status;
                    tdStatus.appendChild(badge);

                    tr.append(tdJudul, tdKat, tdKuota, tdHarga, tdStatus);
                    tbody.appendChild(tr);
                });
            }

            tableWrap.classList.remove('d-none');
        } catch (err) {
            errorEl.textContent = `Gagal mengambil data API: ${err.message}`;
            errorEl.classList.remove('d-none');
        } finally {
            loadingEl.classList.add('d-none');
            reloadBtn.disabled = false;
        }
    }

    reloadBtn.addEventListener('click', loadEventsFromApi);
    loadEventsFromApi();
});
</script>
@endpush

@endsection
