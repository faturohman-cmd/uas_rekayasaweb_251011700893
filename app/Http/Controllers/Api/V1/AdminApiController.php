<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventRequest;
use App\Http\Requests\KategoriEventRequest;
use App\Http\Requests\VerifyPembayaranRequest;
use App\Http\Resources\EventResource;
use App\Http\Resources\KategoriEventResource;
use App\Http\Resources\PendaftaranResource;
use App\Models\Event;
use App\Models\KategoriEvent;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Services\PendaftaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class AdminApiController extends Controller
{
    public function __construct(private PendaftaranService $service)
    {
    }

    public function storeKategori(KategoriEventRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = Str::slug($data['nama_kategori']);

        $kategori = KategoriEvent::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil ditambahkan.',
            'data' => new KategoriEventResource($kategori),
        ], 201);
    }

    public function updateKategori(KategoriEventRequest $request, KategoriEvent $kategori)
    {
        $data = $request->validated();
        $data['slug'] = Str::slug($data['nama_kategori']);

        $kategori->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil diperbarui.',
            'data' => new KategoriEventResource($kategori),
        ]);
    }

    public function destroyKategori(KategoriEvent $kategori)
    {
        if ($kategori->events()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori tidak dapat dihapus karena masih digunakan event.',
            ], 422);
        }

        $kategori->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil dihapus.',
        ]);
    }

    public function storeEvent(EventRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = $this->uniqueSlug($data['judul']);
        $data['created_by'] = $request->user()->id;
        $data['banner'] = Event::sanitizeBannerPath($data['banner'] ?? null);
        unset($data['banner_file']);

        $event = Event::create($data)->load('kategoriEvent');

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil ditambahkan.',
            'data' => new EventResource($event),
        ], 201);
    }

    public function updateEvent(EventRequest $request, Event $event)
    {
        $data = $request->validated();

        if ($data['judul'] !== $event->judul) {
            $data['slug'] = $this->uniqueSlug($data['judul'], $event->id);
        }

        $aktif = $event->pendaftarans()->where('status', '!=', 'dibatalkan')->count();
        if ((int) $data['kuota'] < $aktif) {
            return response()->json([
                'success' => false,
                'message' => "Kuota tidak boleh lebih kecil dari pendaftar aktif ({$aktif}).",
            ], 422);
        }

        if (array_key_exists('banner', $data)) {
            $data['banner'] = Event::sanitizeBannerPath($data['banner']);
        }
        unset($data['banner_file']);
        $event->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil diperbarui.',
            'data' => new EventResource($event->fresh('kategoriEvent')),
        ]);
    }

    public function destroyEvent(Event $event)
    {
        $event->delete();

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil dihapus.',
        ]);
    }

    public function pendaftarans(Request $request)
    {
        $query = Pendaftaran::with(['event.kategoriEvent', 'peserta.user', 'pembayaran']);

        if ($eventId = $request->query('event_id')) {
            $query->where('event_id', (int) $eventId);
        }

        $status = $request->query('status');
        if ($status && in_array($status, ['menunggu_pembayaran', 'menunggu_verifikasi', 'terkonfirmasi', 'dibatalkan'], true)) {
            $query->where('status', $status);
        }

        $pendaftarans = $query->latest('tanggal_daftar')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => PendaftaranResource::collection($pendaftarans->items()),
            'meta' => [
                'current_page' => $pendaftarans->currentPage(),
                'last_page' => $pendaftarans->lastPage(),
                'total' => $pendaftarans->total(),
            ],
        ]);
    }

    public function pembayarans(Request $request)
    {
        $query = Pembayaran::with(['pendaftaran.event', 'pendaftaran.peserta.user']);

        $status = $request->query('status_verifikasi');
        if ($status && in_array($status, ['pending', 'valid', 'ditolak'], true)) {
            $query->where('status_verifikasi', $status);
        }

        $items = $query->latest()->paginate(15);

        return response()->json([
            'success' => true,
            'data' => collect($items->items())->map(fn (Pembayaran $p) => [
                'id' => $p->id,
                'pendaftaran_id' => $p->pendaftaran_id,
                'kode_tiket' => $p->pendaftaran?->kode_tiket,
                'event' => $p->pendaftaran?->event?->judul,
                'peserta' => $p->pendaftaran?->peserta?->user?->name,
                'jumlah_bayar' => $p->jumlah_bayar,
                'metode_pembayaran' => $p->metode_pembayaran,
                'status_verifikasi' => $p->status_verifikasi,
                'catatan_admin' => $p->catatan_admin,
                'verified_at' => $p->verified_at?->toIso8601String(),
                'bukti_url' => route('api.pembayarans.bukti', $p->id),
            ]),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'total' => $items->total(),
            ],
        ]);
    }

    public function verifyPembayaran(VerifyPembayaranRequest $request, Pembayaran $pembayaran)
    {
        Gate::authorize('verify', $pembayaran);

        $data = $request->validated();

        $updated = $this->service->verifikasiPembayaran(
            $pembayaran,
            $request->user(),
            $data['status_verifikasi'],
            $data['catatan_admin'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Status verifikasi pembayaran berhasil diperbarui.',
            'data' => [
                'id' => $updated->id,
                'status_verifikasi' => $updated->status_verifikasi,
                'status_pendaftaran' => $updated->pendaftaran->status,
                'catatan_admin' => $updated->catatan_admin,
                'verified_at' => $updated->verified_at?->toIso8601String(),
            ],
        ]);
    }

    private function uniqueSlug(string $judul, ?int $ignoreId = null): string
    {
        $base = Str::slug($judul) ?: 'event';
        $slug = $base;
        $counter = 1;

        while (Event::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $counter++;
            $slug = $base.'-'.$counter;
        }

        return $slug;
    }
}
