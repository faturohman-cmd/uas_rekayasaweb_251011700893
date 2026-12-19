<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\KategoriEventRequest;
use App\Models\KategoriEvent;
use Illuminate\Support\Str;

class KategoriEventController extends Controller
{
    public function index()
    {
        $kategoris = KategoriEvent::withCount('events')->orderBy('nama_kategori')->paginate(10);

        return view('admin.kategoris.index', compact('kategoris'));
    }

    public function create()
    {
        $kategori = new KategoriEvent();

        return view('admin.kategoris.form', compact('kategori'));
    }

    public function store(KategoriEventRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = Str::slug($data['nama_kategori']);

        KategoriEvent::create($data);

        return redirect()->route('admin.kategoris.index')
            ->with('success', 'Kategori event berhasil ditambahkan.');
    }

    public function edit(KategoriEvent $kategori)
    {
        return view('admin.kategoris.form', compact('kategori'));
    }

    public function update(KategoriEventRequest $request, KategoriEvent $kategori)
    {
        $data = $request->validated();
        $data['slug'] = Str::slug($data['nama_kategori']);

        $kategori->update($data);

        return redirect()->route('admin.kategoris.index')
            ->with('success', 'Kategori event berhasil diperbarui.');
    }

    public function destroy(KategoriEvent $kategori)
    {
        if ($kategori->events()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh event.');
        }

        $kategori->delete();

        return redirect()->route('admin.kategoris.index')
            ->with('success', 'Kategori event berhasil dihapus.');
    }
}
