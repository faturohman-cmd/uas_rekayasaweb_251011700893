<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'judul' => $this->judul,
            'slug' => $this->slug,
            'deskripsi' => $this->deskripsi,
            'pembicara' => $this->pembicara,
            'lokasi' => $this->lokasi,
            'tanggal_mulai' => $this->tanggal_mulai?->toIso8601String(),
            'tanggal_selesai' => $this->tanggal_selesai?->toIso8601String(),
            'kuota' => $this->kuota,
            'terdaftar' => $this->activeRegistrationsCount(),
            'sisa_kuota' => $this->sisaKuota(),
            'harga' => $this->harga,
            'gratis' => $this->harga === 0,
            'banner' => $this->bannerPath(),
            'banner_url' => $this->bannerUrl(),
            'status' => $this->status,
            'kategori' => new KategoriEventResource($this->whenLoaded('kategoriEvent')),
        ];
    }
}
