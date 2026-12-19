<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\KategoriEvent;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeminarKuTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin Test',
            'email' => 'admin-test@seminarku.test',
            'role' => 'admin',
            'password' => Hash::make('Password123!'),
        ]);
    }

    private function makePeserta(string $email, string $nim): User
    {
        $user = User::create([
            'name' => 'Peserta '.$nim,
            'email' => $email,
            'role' => 'peserta',
            'password' => Hash::make('Password123!'),
        ]);

        Peserta::create([
            'user_id' => $user->id,
            'nim_nik' => $nim,
            'no_hp' => '081200001111',
            'instansi' => 'Universitas Pamulang',
        ]);

        return $user->load('peserta');
    }

    private function makeEvent(array $override = []): Event
    {
        $kategori = KategoriEvent::firstOrCreate(
            ['slug' => 'teknologi'],
            ['nama_kategori' => 'Teknologi', 'deskripsi' => 'Kategori uji']
        );

        return Event::create(array_merge([
            'kategori_event_id' => $kategori->id,
            'judul' => 'Seminar Uji Coba',
            'slug' => 'seminar-uji-'.uniqid(),
            'deskripsi' => 'Deskripsi event uji coba',
            'pembicara' => 'Pembicara Test',
            'lokasi' => 'Kampus UNPAM',
            'tanggal_mulai' => now()->addDays(5),
            'tanggal_selesai' => now()->addDays(5)->addHours(3),
            'kuota' => 2,
            'harga' => 0,
            'status' => 'dibuka',
        ], $override));
    }

    public function test_katalog_publik_dan_filter_api_berfungsi(): void
    {
        $this->makeEvent(['judul' => 'Workshop Laravel Aman', 'harga' => 0]);
        $this->makeEvent(['judul' => 'Seminar AI Berbayar', 'harga' => 50000]);

        $this->get('/')->assertOk()->assertSee('Workshop Laravel Aman');

        $this->getJson('/api/v1/events?gratis=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'Workshop Laravel Aman');
    }

    public function test_pendaftaran_event_gratis_membuat_kode_tiket_dan_tolak_duplikat(): void
    {
        $peserta = $this->makePeserta('p1@seminarku.test', '251011700001');
        $event = $this->makeEvent(['harga' => 0, 'kuota' => 5]);
        $token = $peserta->createToken('test')->plainTextToken;

        $res = $this->withToken($token)->postJson("/api/v1/events/{$event->id}/daftar");

        $res->assertCreated()
            ->assertJsonPath('data.status', 'terkonfirmasi');

        $kode = $res->json('data.kode_tiket');
        $this->assertMatchesRegularExpression('/^SMK-\d{4}-\d{4}$/', $kode);

        // Daftar kedua kali harus ditolak (422)
        $this->withToken($token)
            ->postJson("/api/v1/events/{$event->id}/daftar")
            ->assertStatus(422);
    }

    public function test_kuota_penuh_otomatis_mengubah_status_event(): void
    {
        $p1 = $this->makePeserta('k1@seminarku.test', '251011700011');
        $p2 = $this->makePeserta('k2@seminarku.test', '251011700012');
        $event = $this->makeEvent(['kuota' => 1, 'harga' => 0]);

        $this->actingAs($p1)->post(route('peserta.pendaftarans.store', $event))
            ->assertRedirect();

        $this->assertSame('penuh', $event->fresh()->status);

        $this->actingAs($p2)
            ->postJson("/api/v1/events/{$event->id}/daftar")
            ->assertStatus(422);
    }

    public function test_event_kedaluwarsa_ditolak_dan_ditutup_otomatis(): void
    {
        $peserta = $this->makePeserta('exp@seminarku.test', '251011700021');
        $event = $this->makeEvent([
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->subHours(20),
            'status' => 'dibuka',
        ]);

        $this->actingAs($peserta)
            ->postJson("/api/v1/events/{$event->id}/daftar")
            ->assertStatus(422);

        $this->assertSame('selesai', $event->fresh()->status);
    }

    public function test_upload_bukti_privat_terproteksi_policy_dan_verifikasi_admin(): void
    {
        Storage::fake('private');

        $admin = $this->makeAdmin();
        $owner = $this->makePeserta('owner@seminarku.test', '251011700031');
        $other = $this->makePeserta('other@seminarku.test', '251011700032');
        $event = $this->makeEvent(['harga' => 50000, 'kuota' => 10]);

        $ownerToken = $owner->createToken('owner')->plainTextToken;
        $otherToken = $other->createToken('other')->plainTextToken;
        $adminToken = $admin->createToken('admin')->plainTextToken;

        $daftarRes = $this->withToken($ownerToken)->postJson("/api/v1/events/{$event->id}/daftar");
        $daftarRes->assertCreated()->assertJsonPath('data.status', 'menunggu_pembayaran');
        $pendaftaranId = $daftarRes->json('data.id');

        $file = UploadedFile::fake()->create('bukti_transfer.pdf', 150, 'application/pdf');
        $uploadRes = $this->withToken($ownerToken)->postJson("/api/v1/pendaftarans/{$pendaftaranId}/pembayaran", [
            'metode_pembayaran' => 'transfer_bank',
            'bukti' => $file,
        ]);
        $uploadRes->assertCreated()->assertJsonPath('data.status', 'menunggu_verifikasi');

        $pembayaran = Pembayaran::firstOrFail();
        Storage::disk('private')->assertExists($pembayaran->bukti_path);

        // Peserta lain dilarang mengakses bukti pembayaran orang lain (403)
        app('auth')->forgetGuards();
        $this->withToken($otherToken)
            ->getJson("/api/v1/pembayarans/{$pembayaran->id}/bukti")
            ->assertForbidden();

        // Peserta dilarang memverifikasi pembayaran (403)
        app('auth')->forgetGuards();
        $this->withToken($ownerToken)
            ->patchJson("/api/v1/admin/pembayarans/{$pembayaran->id}/verifikasi", [
                'status_verifikasi' => 'valid',
            ])
            ->assertForbidden();

        // Admin memverifikasi valid -> status pendaftaran menjadi terkonfirmasi
        app('auth')->forgetGuards();
        $this->withToken($adminToken)
            ->patchJson("/api/v1/admin/pembayarans/{$pembayaran->id}/verifikasi", [
                'status_verifikasi' => 'valid',
                'catatan_admin' => 'Transfer sudah diterima.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_pendaftaran', 'terkonfirmasi');

        $this->assertSame('terkonfirmasi', Pendaftaran::find($pendaftaranId)->status);
    }

    public function test_login_rate_limiting_memblokir_setelah_5_percobaan_gagal(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'brute@seminarku.test',
                'password' => 'salah-terus',
            ])->assertStatus(401);
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'brute@seminarku.test',
            'password' => 'salah-terus',
        ])->assertStatus(429);
    }
}
