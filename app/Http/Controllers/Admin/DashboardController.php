<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\KategoriEvent;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_kategori' => KategoriEvent::count(),
            'total_event' => Event::count(),
            'event_dibuka' => Event::where('status', 'dibuka')->count(),
            'total_pendaftaran' => Pendaftaran::where('status', '!=', 'dibatalkan')->count(),
            'tiket_terkonfirmasi' => Pendaftaran::where('status', 'terkonfirmasi')->count(),
            'pembayaran_pending' => Pembayaran::where('status_verifikasi', 'pending')->count(),
        ];

        $pembayaranPending = Pembayaran::with(['pendaftaran.event', 'pendaftaran.peserta.user'])
            ->where('status_verifikasi', 'pending')
            ->latest()
            ->take(5)
            ->get();

        $eventTerbaru = Event::with('kategoriEvent')
            ->withCount([
                'pendaftarans as terdaftar_count' => fn ($q) => $q->where('status', '!=', 'dibatalkan'),
            ])
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'pembayaranPending', 'eventTerbaru'));
    }
}
