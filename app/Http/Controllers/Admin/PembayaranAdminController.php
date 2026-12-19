<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyPembayaranRequest;
use App\Models\Pembayaran;
use App\Services\PendaftaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PembayaranAdminController extends Controller
{
    public function __construct(private PendaftaranService $service)
    {
    }

    public function index(Request $request)
    {
        $query = Pembayaran::with(['pendaftaran.event', 'pendaftaran.peserta.user', 'verifier']);

        $status = $request->query('status_verifikasi');
        if ($status && in_array($status, ['pending', 'valid', 'ditolak'], true)) {
            $query->where('status_verifikasi', $status);
        }

        $pembayarans = $query->latest()->paginate(15)->withQueryString();

        return view('admin.pembayarans.index', compact('pembayarans'));
    }

    public function verify(VerifyPembayaranRequest $request, Pembayaran $pembayaran)
    {
        Gate::authorize('verify', $pembayaran);

        $data = $request->validated();

        $this->service->verifikasiPembayaran(
            $pembayaran,
            $request->user(),
            $data['status_verifikasi'],
            $data['catatan_admin'] ?? null
        );

        $label = $data['status_verifikasi'] === 'valid' ? 'divalidasi (tiket terkonfirmasi)' : 'ditolak (peserta dapat unggah ulang)';

        return back()->with('success', "Pembayaran berhasil {$label}.");
    }
}
