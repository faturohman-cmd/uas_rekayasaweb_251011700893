<?php

namespace App\Policies;

use App\Models\Pembayaran;
use App\Models\User;

class PembayaranPolicy
{
    public function viewBukti(User $user, Pembayaran $pembayaran): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $pendaftaran = $pembayaran->pendaftaran()->with('peserta')->first();

        return $pendaftaran
            && $pendaftaran->peserta
            && $pendaftaran->peserta->user_id === $user->id;
    }

    public function verify(User $user, Pembayaran $pembayaran): bool
    {
        return $user->isAdmin();
    }
}
