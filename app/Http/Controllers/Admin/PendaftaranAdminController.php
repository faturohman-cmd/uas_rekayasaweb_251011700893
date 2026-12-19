<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Pendaftaran;
use Illuminate\Http\Request;

class PendaftaranAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Pendaftaran::with(['event.kategoriEvent', 'peserta.user', 'pembayaran']);

        if ($eventId = $request->query('event_id')) {
            $query->where('event_id', (int) $eventId);
        }

        $status = $request->query('status');
        if ($status && in_array($status, ['menunggu_pembayaran', 'menunggu_verifikasi', 'terkonfirmasi', 'dibatalkan'], true)) {
            $query->where('status', $status);
        }

        if ($q = trim((string) $request->query('q', ''))) {
            $query->where('kode_tiket', 'like', "%{$q}%");
        }

        $pendaftarans = $query->latest('tanggal_daftar')->paginate(15)->withQueryString();
        $events = Event::orderBy('judul')->get();

        return view('admin.pendaftarans.index', compact('pendaftarans', 'events'));
    }
}
