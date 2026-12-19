<?php

namespace App\Policies;

use App\Models\Pendaftaran;
use App\Models\User;

class PendaftaranPolicy
{
    public function view(User $user, Pendaftaran $pendaftaran): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $pendaftaran->peserta && $pendaftaran->peserta->user_id === $user->id;
    }

    public function cancel(User $user, Pendaftaran $pendaftaran): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $pendaftaran->peserta
            && $pendaftaran->peserta->user_id === $user->id
            && in_array($pendaftaran->status, ['menunggu_pembayaran', 'terkonfirmasi'], true);
    }

    public function uploadBukti(User $user, Pendaftaran $pendaftaran): bool
    {
        return $pendaftaran->peserta
            && $pendaftaran->peserta->user_id === $user->id
            && $pendaftaran->event->harga > 0
            && $pendaftaran->status === 'menunggu_pembayaran';
    }
}
