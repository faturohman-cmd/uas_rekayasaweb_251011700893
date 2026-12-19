<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PendaftaranResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_tiket' => $this->kode_tiket,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'tanggal_daftar' => $this->tanggal_daftar?->toIso8601String(),
            'catatan' => $this->catatan,
            'event' => new EventResource($this->whenLoaded('event')),
            'peserta' => $this->whenLoaded('peserta', fn () => [
                'id' => $this->peserta->id,
                'nama' => $this->peserta->user?->name,
                'email' => $this->peserta->user?->email,
                'nim_nik' => $this->peserta->nim_nik,
                'no_hp' => $this->peserta->no_hp,
                'instansi' => $this->peserta->instansi,
            ]),
            'pembayaran' => $this->whenLoaded('pembayaran', fn () => $this->pembayaran ? [
                'id' => $this->pembayaran->id,
                'jumlah_bayar' => $this->pembayaran->jumlah_bayar,
                'metode_pembayaran' => $this->pembayaran->metode_pembayaran,
                'status_verifikasi' => $this->pembayaran->status_verifikasi,
                'catatan_admin' => $this->pembayaran->catatan_admin,
                'verified_at' => $this->pembayaran->verified_at?->toIso8601String(),
                'bukti_url' => route('api.pembayarans.bukti', $this->pembayaran->id),
            ] : null),
        ];
    }
}
