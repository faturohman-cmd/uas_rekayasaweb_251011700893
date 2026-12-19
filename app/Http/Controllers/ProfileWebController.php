<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Peserta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileWebController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user()->load('peserta');

        return view('profile.edit', compact('user'));
    }

    public function update(ProfileUpdateRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data) {
            $user->update(['name' => $data['name']]);

            if ($user->isPeserta()) {
                Peserta::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'nim_nik' => $data['nim_nik'] ?? null,
                        'no_hp' => $data['no_hp'] ?? ($user->peserta?->no_hp ?? '-'),
                        'instansi' => $data['instansi'] ?? null,
                        'alamat' => $data['alamat'] ?? null,
                    ]
                );
            }
        });

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
