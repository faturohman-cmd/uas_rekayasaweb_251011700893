<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadPembayaranRequest;
use App\Http\Resources\PendaftaranResource;
use App\Models\Event;
use App\Models\Pendaftaran;
use App\Services\PendaftaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PendaftaranApiController extends Controller
{
    public function __construct(private PendaftaranService $service)
    {
    }

    public function index(Request $request)
    {
        $peserta = $request->user()->peserta;

        if (! $peserta) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $pendaftarans = Pendaftaran::with(['event.kategoriEvent', 'pembayaran'])
            ->where('peserta_id', $peserta->id)
            ->latest('tanggal_daftar')
            ->paginate(10);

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

    public function show(Pendaftaran $pendaftaran)
    {
        Gate::authorize('view', $pendaftaran);

        $pendaftaran->load(['event.kategoriEvent', 'peserta.user', 'pembayaran']);

        return response()->json([
            'success' => true,
            'data' => new PendaftaranResource($pendaftaran),
        ]);
    }

    public function store(Request $request, Event $event)
    {
        $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $pendaftaran = $this->service->daftar(
            $request->user(),
            $event,
            $request->input('catatan')
        );

        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran event berhasil dibuat.',
            'data' => new PendaftaranResource($pendaftaran),
        ], 201);
    }

    public function cancel(Pendaftaran $pendaftaran)
    {
        Gate::authorize('cancel', $pendaftaran);

        $updated = $this->service->batalkan($pendaftaran);

        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran berhasil dibatalkan.',
            'data' => new PendaftaranResource($updated),
        ]);
    }

    public function uploadPembayaran(UploadPembayaranRequest $request, Pendaftaran $pendaftaran)
    {
        Gate::authorize('uploadBukti', $pendaftaran);

        $this->service->uploadBuktiPembayaran(
            $pendaftaran,
            $request->file('bukti'),
            $request->string('metode_pembayaran')->toString()
        );

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran berhasil diunggah ke disk privat.',
            'data' => new PendaftaranResource($pendaftaran->fresh(['event.kategoriEvent', 'pembayaran'])),
        ], 201);
    }
}
