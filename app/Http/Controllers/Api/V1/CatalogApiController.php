<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Http\Resources\KategoriEventResource;
use App\Models\Event;
use App\Models\KategoriEvent;
use Illuminate\Http\Request;

class CatalogApiController extends Controller
{
    public function kategoris()
    {
        $kategoris = KategoriEvent::withCount('events')->orderBy('nama_kategori')->get();

        return response()->json([
            'success' => true,
            'data' => KategoriEventResource::collection($kategoris),
        ]);
    }

    public function events(Request $request)
    {
        $query = Event::with('kategoriEvent')
            ->withCount([
                'pendaftarans as terdaftar_count' => fn ($q) => $q->where('status', '!=', 'dibatalkan'),
            ]);

        if ($search = trim((string) $request->query('search', ''))) {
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

        if ($request->has('gratis')) {
            $isGratis = filter_var($request->query('gratis'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isGratis === true) {
                $query->where('harga', 0);
            } elseif ($isGratis === false) {
                $query->where('harga', '>', 0);
            }
        }

        $sortMap = [
            'terdekat' => ['tanggal_mulai', 'asc'],
            'terbaru' => ['created_at', 'desc'],
            'termurah' => ['harga', 'asc'],
            'termahal' => ['harga', 'desc'],
        ];
        [$column, $direction] = $sortMap[$request->query('sort', 'terdekat')] ?? $sortMap['terdekat'];

        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $events = $query->orderBy($column, $direction)->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => EventResource::collection($events->items()),
            'meta' => [
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
                'per_page' => $events->perPage(),
                'total' => $events->total(),
            ],
        ]);
    }

    public function showEvent(Event $event)
    {
        $event->load('kategoriEvent')
            ->loadCount([
                'pendaftarans as terdaftar_count' => fn ($q) => $q->where('status', '!=', 'dibatalkan'),
            ]);

        return response()->json([
            'success' => true,
            'data' => new EventResource($event),
        ]);
    }
}
