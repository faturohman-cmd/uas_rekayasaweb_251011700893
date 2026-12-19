<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthApiController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => 'peserta',
                'password' => Hash::make($data['password']),
            ]);

            Peserta::create([
                'user_id' => $user->id,
                'nim_nik' => $data['nim_nik'] ?? null,
                'no_hp' => $data['no_hp'],
                'instansi' => $data['instansi'] ?? null,
                'alamat' => $data['alamat'] ?? null,
            ]);

            return $user->load('peserta');
        });

        $token = $user->createToken('seminarku-api')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registrasi peserta berhasil.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => $this->formatUser($user),
            ],
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $data = $request->validated();
        $user = User::with('peserta')->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau kata sandi salah.',
            ], 401);
        }

        $token = $user->createToken('seminarku-api')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => $this->formatUser($user),
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil. Token saat ini telah dicabut.',
        ]);
    }

    public function profile(Request $request)
    {
        $user = $request->user()->load('peserta');

        return response()->json([
            'success' => true,
            'data' => $this->formatUser($user),
        ]);
    }

    public function updateProfile(ProfileUpdateRequest $request)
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

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => $this->formatUser($user->fresh('peserta')),
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'peserta' => $user->peserta ? [
                'id' => $user->peserta->id,
                'nim_nik' => $user->peserta->nim_nik,
                'no_hp' => $user->peserta->no_hp,
                'instansi' => $user->peserta->instansi,
                'alamat' => $user->peserta->alamat,
            ] : null,
        ];
    }
}
