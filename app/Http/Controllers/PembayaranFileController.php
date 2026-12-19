<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PembayaranFileController extends Controller
{
    public function show(Request $request, Pembayaran $pembayaran)
    {
        Gate::authorize('viewBukti', $pembayaran);

        if (! Storage::disk('private')->exists($pembayaran->bukti_path)) {
            abort(404, 'File bukti pembayaran tidak ditemukan.');
        }

        $safeName = basename($pembayaran->bukti_nama_asli);
        $headers = [
            'Content-Type' => $pembayaran->bukti_mime,
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($request->boolean('download')) {
            return Storage::disk('private')->download($pembayaran->bukti_path, $safeName, $headers);
        }

        return Storage::disk('private')->response($pembayaran->bukti_path, $safeName, $headers);
    }
}
