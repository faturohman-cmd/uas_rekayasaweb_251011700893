<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\KategoriEvent;
use App\Models\Pendaftaran;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $query = Event::with('kategoriEvent')
            ->withCount([
                'pendaftarans as terdaftar_count' => fn ($q) => $q->where('status', '!=', 'dibatalkan'),
            ]);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($sub) use ($search) {
                $sub->where('judul', 'like', "%{$search}%")
                    ->orWhere('pembicara', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        if ($kategoriId = $request->query('kategori_id')) {
            $query->where('kategori_event_id', (int) $kategoriId);
        }

        $status = $request->query('status');
        if ($status && in_array($status, ['dibuka', 'penuh', 'ditutup', 'selesai'], true)) {
            $query->where('status', $status);
        }

        $harga = $request->query('harga');
        if ($harga === 'gratis') {
            $query->where('harga', 0);
        } elseif ($harga === 'berbayar') {
            $query->where('harga', '>', 0);
        }

        $events = $query->orderBy('tanggal_mulai', 'asc')->paginate(9)->withQueryString();
        $kategoris = KategoriEvent::orderBy('nama_kategori')->get();

        return view('home.index', compact('events', 'kategoris'));
    }

    public function show(Request $request, Event $event)
    {
        $event->load('kategoriEvent')
            ->loadCount([
                'pendaftarans as terdaftar_count' => fn ($q) => $q->where('status', '!=', 'dibatalkan'),
            ]);

        $pendaftaranSaya = null;
        if ($request->user() && $request->user()->peserta) {
            $pendaftaranSaya = Pendaftaran::where('event_id', $event->id)
                ->where('peserta_id', $request->user()->peserta->id)
                ->first();
        }

        return view('home.show', compact('event', 'pendaftaranSaya'));
    }
}
