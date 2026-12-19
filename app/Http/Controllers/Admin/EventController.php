<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventRequest;
use App\Models\Event;
use App\Models\KategoriEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $query = Event::with('kategoriEvent')
            ->withCount([
                'pendaftarans as terdaftar_count' => fn ($q) => $q->where('status', '!=', 'dibatalkan'),
            ]);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where('judul', 'like', "%{$search}%");
        }

        $events = $query->latest('tanggal_mulai')->paginate(10)->withQueryString();

        return view('admin.events.index', compact('events'));
    }

    public function create()
    {
        $event = new Event([
            'status' => 'dibuka',
            'harga' => 0,
            'kuota' => 50,
            'banner' => 'images/events/default-seminar.jpg',
        ]);
        $kategoris = KategoriEvent::orderBy('nama_kategori')->get();
        $bannerOptions = Event::ALLOWED_BANNERS;

        return view('admin.events.form', compact('event', 'kategoris', 'bannerOptions'));
    }

    public function store(EventRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = $this->generateUniqueSlug($data['judul']);
        $data['created_by'] = $request->user()->id;
        $data['banner'] = $this->resolveBanner($request, $data['banner'] ?? null);
        unset($data['banner_file']);

        Event::create($data);

        return redirect()->route('admin.events.index')
            ->with('success', 'Event seminar berhasil ditambahkan.');
    }

    public function edit(Event $event)
    {
        $kategoris = KategoriEvent::orderBy('nama_kategori')->get();
        $bannerOptions = Event::ALLOWED_BANNERS;

        return view('admin.events.form', compact('event', 'kategoris', 'bannerOptions'));
    }

    public function update(EventRequest $request, Event $event)
    {
        $data = $request->validated();

        if ($data['judul'] !== $event->judul) {
            $data['slug'] = $this->generateUniqueSlug($data['judul'], $event->id);
        }

        $aktif = $event->pendaftarans()->where('status', '!=', 'dibatalkan')->count();
        if ((int) $data['kuota'] < $aktif) {
            return back()
                ->withErrors(['kuota' => "Kuota tidak boleh lebih kecil dari jumlah pendaftar aktif ({$aktif})."])
                ->withInput();
        }

        $resolved = $this->resolveBanner($request, $data['banner'] ?? $event->banner);
        if ($resolved !== null) {
            $data['banner'] = $resolved;
        }
        unset($data['banner_file']);

        $event->update($data);

        return redirect()->route('admin.events.index')
            ->with('success', 'Data event berhasil diperbarui.');
    }

    public function destroy(Event $event)
    {
        $banner = Event::sanitizeBannerPath($event->banner);
        $event->delete();

        if ($banner && ! array_key_exists($banner, Event::ALLOWED_BANNERS)) {
            $fullPath = public_path($banner);
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
        }

        return redirect()->route('admin.events.index')
            ->with('success', 'Event berhasil dihapus.');
    }

    private function resolveBanner(EventRequest $request, ?string $presetBanner): ?string
    {
        if ($request->hasFile('banner_file')) {
            $file = $request->file('banner_file');
            $dir = public_path('images/events');
            if (! File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $ext = strtolower($file->extension() ?: 'jpg');
            if (! in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                $ext = 'jpg';
            }
            $filename = 'event-'.Str::uuid().'.'.$ext;
            $file->move($dir, $filename);

            return 'images/events/'.$filename;
        }

        if ($presetBanner && array_key_exists($presetBanner, Event::ALLOWED_BANNERS)) {
            return $presetBanner;
        }

        return Event::sanitizeBannerPath($presetBanner);
    }

    private function generateUniqueSlug(string $judul, ?int $ignoreId = null): string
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
