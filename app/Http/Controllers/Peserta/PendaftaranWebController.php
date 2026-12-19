<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadPembayaranRequest;
use App\Models\Event;
use App\Models\Pendaftaran;
use App\Services\PendaftaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PendaftaranWebController extends Controller
{
    public function __construct(private PendaftaranService $service)
    {
    }

    public function index(Request $request)
    {
        $peserta = $request->user()->peserta;

        $pendaftarans = $peserta
            ? Pendaftaran::with(['event.kategoriEvent', 'pembayaran'])
                ->where('peserta_id', $peserta->id)
                ->latest('tanggal_daftar')
                ->paginate(10)
            : collect();

        return view('peserta.pendaftarans.index', compact('pendaftarans'));
    }

    public function show(Pendaftaran $pendaftaran)
    {
        Gate::authorize('view', $pendaftaran);

        $pendaftaran->load(['event.kategoriEvent', 'peserta.user', 'pembayaran.verifier']);

        return view('peserta.pendaftarans.show', compact('pendaftaran'));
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

        $msg = $pendaftaran->status === 'terkonfirmasi'
            ? 'Pendaftaran berhasil! Tiket Anda '.$pendaftaran->kode_tiket.' sudah aktif.'
            : 'Pendaftaran berhasil dengan kode '.$pendaftaran->kode_tiket.'. Silakan unggah bukti pembayaran.';

        return redirect()->route('peserta.pendaftarans.show', $pendaftaran)
            ->with('success', $msg);
    }

    public function cancel(Pendaftaran $pendaftaran)
    {
        Gate::authorize('cancel', $pendaftaran);

        $this->service->batalkan($pendaftaran);

        return back()->with('success', 'Pendaftaran tiket '.$pendaftaran->kode_tiket.' berhasil dibatalkan.');
    }

    public function uploadPembayaran(UploadPembayaranRequest $request, Pendaftaran $pendaftaran)
    {
        Gate::authorize('uploadBukti', $pendaftaran);

        $this->service->uploadBuktiPembayaran(
            $pendaftaran,
            $request->file('bukti'),
            $request->string('metode_pembayaran')->toString()
        );

        return back()->with('success', 'Bukti pembayaran berhasil diunggah ke penyimpanan privat dan sedang menunggu verifikasi admin.');
    }
}
