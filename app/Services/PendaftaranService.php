<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PendaftaranService
{
    /**
     * Daftarkan peserta ke event dengan 4 aturan bisnis utama:
     * 1. Validasi tanggal & status event
     * 2. Validasi kuota + auto-update status 'penuh'
     * 3. Pencegahan pendaftaran ganda (aplikasi + unique constraint DB)
     * 4. Pembuatan kode tiket otomatis (SMK-YYYY-0001)
     */
    public function daftar(User $user, Event $event, ?string $catatan = null): Pendaftaran
    {
        $peserta = $user->peserta;

        if (! $peserta) {
            throw ValidationException::withMessages([
                'event' => 'Profil peserta belum lengkap. Silakan lengkapi profil terlebih dahulu.',
            ]);
        }

        // Aturan 1a: Auto-tutup event yang jadwal mulainya sudah lewat di luar transaksi agar tersimpan
        if ($event->tanggal_mulai->isPast() && $event->status !== 'selesai') {
            $event->update(['status' => 'selesai']);
        }

        try {
            return DB::transaction(function () use ($event, $peserta, $catatan) {
                $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

                // Aturan 1b: Cek tanggal & status event
                if ($lockedEvent->tanggal_mulai->isPast()) {
                    throw ValidationException::withMessages([
                        'event' => 'Pendaftaran ditolak karena jadwal event sudah dimulai atau telah selesai.',
                    ]);
                }

                if ($lockedEvent->status !== 'dibuka') {
                    $pesan = match ($lockedEvent->status) {
                        'penuh' => 'Pendaftaran ditolak karena kuota event sudah penuh.',
                        'selesai' => 'Pendaftaran ditolak karena event sudah selesai.',
                        default => 'Pendaftaran ditolak karena event sedang ditutup.',
                    };
                    throw ValidationException::withMessages(['event' => $pesan]);
                }

                // Aturan 3: Cek pendaftaran ganda untuk event & peserta yang sama
                $sudahTerdaftar = Pendaftaran::where('event_id', $lockedEvent->id)
                    ->where('peserta_id', $peserta->id)
                    ->exists();

                if ($sudahTerdaftar) {
                    throw ValidationException::withMessages([
                        'event' => 'Anda sudah terdaftar pada event ini. Pendaftaran ganda tidak diperbolehkan.',
                    ]);
                }

                // Aturan 2: Cek kuota aktif dengan row-level lock
                $terdaftarAktif = Pendaftaran::where('event_id', $lockedEvent->id)
                    ->where('status', '!=', 'dibatalkan')
                    ->lockForUpdate()
                    ->count();

                if ($terdaftarAktif >= $lockedEvent->kuota) {
                    $lockedEvent->update(['status' => 'penuh']);
                    throw ValidationException::withMessages([
                        'event' => 'Pendaftaran ditolak karena kuota event sudah penuh.',
                    ]);
                }

                // Aturan 4: Generate kode tiket unik otomatis
                $kodeTiket = $this->generateKodeTiket();

                $statusAwal = $lockedEvent->harga === 0
                    ? 'terkonfirmasi'
                    : 'menunggu_pembayaran';

                $pendaftaran = Pendaftaran::create([
                    'event_id' => $lockedEvent->id,
                    'peserta_id' => $peserta->id,
                    'kode_tiket' => $kodeTiket,
                    'status' => $statusAwal,
                    'tanggal_daftar' => now(),
                    'catatan' => $catatan,
                ]);

                // Auto-ubah status event menjadi 'penuh' jika slot terakhir baru saja diambil
                if (($terdaftarAktif + 1) >= $lockedEvent->kuota) {
                    $lockedEvent->update(['status' => 'penuh']);
                }

                return $pendaftaran->load(['event.kategoriEvent', 'peserta.user', 'pembayaran']);
            });
        } catch (QueryException $e) {
            // Tangkap pelanggaran unique constraint bila ada concurrent request
            if (in_array($e->getCode(), ['23000', '23505'], true)) {
                throw ValidationException::withMessages([
                    'event' => 'Pendaftaran gagal karena Anda sudah terdaftar pada event ini.',
                ]);
            }

            throw $e;
        }
    }

    public function batalkan(Pendaftaran $pendaftaran): Pendaftaran
    {
        return DB::transaction(function () use ($pendaftaran) {
            $locked = Pendaftaran::whereKey($pendaftaran->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'dibatalkan') {
                throw ValidationException::withMessages([
                    'status' => 'Pendaftaran ini sudah dibatalkan sebelumnya.',
                ]);
            }

            $locked->update(['status' => 'dibatalkan']);

            $event = Event::whereKey($locked->event_id)->lockForUpdate()->firstOrFail();
            $aktif = Pendaftaran::where('event_id', $event->id)
                ->where('status', '!=', 'dibatalkan')
                ->count();

            if ($event->status === 'penuh' && $aktif < $event->kuota && $event->tanggal_mulai->isFuture()) {
                $event->update(['status' => 'dibuka']);
            }

            return $locked->fresh(['event.kategoriEvent', 'peserta.user', 'pembayaran']);
        });
    }

    public function uploadBuktiPembayaran(
        Pendaftaran $pendaftaran,
        UploadedFile $file,
        string $metodePembayaran
    ): Pembayaran {
        return DB::transaction(function () use ($pendaftaran, $file, $metodePembayaran) {
            $locked = Pendaftaran::whereKey($pendaftaran->id)
                ->with(['event', 'pembayaran'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->event->harga === 0) {
                throw ValidationException::withMessages([
                    'bukti' => 'Event ini gratis sehingga tidak memerlukan pembayaran.',
                ]);
            }

            if ($locked->status !== 'menunggu_pembayaran') {
                throw ValidationException::withMessages([
                    'bukti' => 'Unggah bukti hanya diperbolehkan saat status pendaftaran Menunggu Pembayaran.',
                ]);
            }

            $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension());
            $storedPath = $file->storeAs(
                'bukti_pembayaran/'.now()->year,
                Str::uuid()->toString().'.'.$extension,
                'private'
            );

            if (! $storedPath) {
                throw ValidationException::withMessages([
                    'bukti' => 'Gagal menyimpan file bukti pembayaran ke penyimpanan privat.',
                ]);
            }

            $oldPath = $locked->pembayaran?->bukti_path;
            $safeOriginalName = Str::limit(basename($file->getClientOriginalName()), 240, '');

            $pembayaran = Pembayaran::updateOrCreate(
                ['pendaftaran_id' => $locked->id],
                [
                    'jumlah_bayar' => $locked->event->harga,
                    'metode_pembayaran' => $metodePembayaran,
                    'bukti_path' => $storedPath,
                    'bukti_nama_asli' => $safeOriginalName,
                    'bukti_mime' => $file->getMimeType() ?: 'application/octet-stream',
                    'status_verifikasi' => 'pending',
                    'catatan_admin' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                ]
            );

            $locked->update(['status' => 'menunggu_verifikasi']);

            if ($oldPath && $oldPath !== $storedPath && Storage::disk('private')->exists($oldPath)) {
                Storage::disk('private')->delete($oldPath);
            }

            return $pembayaran;
        });
    }

    public function verifikasiPembayaran(
        Pembayaran $pembayaran,
        User $admin,
        string $statusVerifikasi,
        ?string $catatanAdmin = null
    ): Pembayaran {
        return DB::transaction(function () use ($pembayaran, $admin, $statusVerifikasi, $catatanAdmin) {
            $locked = Pembayaran::whereKey($pembayaran->id)
                ->with('pendaftaran')
                ->lockForUpdate()
                ->firstOrFail();

            $locked->update([
                'status_verifikasi' => $statusVerifikasi,
                'catatan_admin' => $catatanAdmin,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            $statusPendaftaran = $statusVerifikasi === 'valid'
                ? 'terkonfirmasi'
                : 'menunggu_pembayaran';

            $locked->pendaftaran->update([
                'status' => $statusPendaftaran,
            ]);

            return $locked->fresh(['pendaftaran.event', 'pendaftaran.peserta.user', 'verifier']);
        });
    }

    private function generateKodeTiket(): string
    {
        $prefix = 'SMK-'.now()->year.'-';

        $last = Pendaftaran::where('kode_tiket', 'like', $prefix.'%')
            ->orderByDesc('kode_tiket')
            ->lockForUpdate()
            ->first();

        $nextNumber = 1;

        if ($last) {
            $numericPart = substr($last->kode_tiket, strlen($prefix));
            $nextNumber = ((int) $numericPart) + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
