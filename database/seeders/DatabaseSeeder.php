<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\KategoriEvent;
use App\Models\Pendaftaran;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@seminarku.test'],
            [
                'name' => 'Admin SeminarKu',
                'role' => 'admin',
                'password' => Hash::make('Password123!'),
                'email_verified_at' => now(),
            ]
        );

        $pesertaUser1 = User::updateOrCreate(
            ['email' => 'faturohman@seminarku.test'],
            [
                'name' => 'Faturohman',
                'role' => 'peserta',
                'password' => Hash::make('Password123!'),
                'email_verified_at' => now(),
            ]
        );

        $peserta1 = Peserta::updateOrCreate(
            ['user_id' => $pesertaUser1->id],
            [
                'nim_nik' => '251011700893',
                'no_hp' => '081234567890',
                'instansi' => 'Universitas Pamulang',
                'alamat' => 'Sepatan Timur, Kab. Tangerang',
            ]
        );

        $pesertaUser2 = User::updateOrCreate(
            ['email' => 'budi@seminarku.test'],
            [
                'name' => 'Budi Santoso',
                'role' => 'peserta',
                'password' => Hash::make('Password123!'),
                'email_verified_at' => now(),
            ]
        );

        $peserta2 = Peserta::updateOrCreate(
            ['user_id' => $pesertaUser2->id],
            [
                'nim_nik' => '251011700999',
                'no_hp' => '081298765432',
                'instansi' => 'Universitas Pamulang',
                'alamat' => 'Pamulang, Tangerang Selatan',
            ]
        );

        $kategoriData = [
            ['nama_kategori' => 'Teknologi & AI', 'deskripsi' => 'Seminar kecerdasan buatan, cloud computing, dan tren teknologi terkini.'],
            ['nama_kategori' => 'Web Development', 'deskripsi' => 'Workshop praktis PHP, Laravel, REST API, dan keamanan aplikasi web.'],
            ['nama_kategori' => 'Kewirausahaan Digital', 'deskripsi' => 'Talkshow bisnis digital, branding UMKM, dan strategi pemasaran online.'],
            ['nama_kategori' => 'Desain UI/UX', 'deskripsi' => 'Kelas perancangan antarmuka, prototyping Figma, dan riset pengguna.'],
        ];

        $kategoris = [];
        foreach ($kategoriData as $item) {
            $slug = Str::slug($item['nama_kategori']);
            $kategoris[$slug] = KategoriEvent::updateOrCreate(
                ['slug' => $slug],
                [
                    'nama_kategori' => $item['nama_kategori'],
                    'deskripsi' => $item['deskripsi'],
                ]
            );
        }

        $year = now()->year;

        $event1 = Event::updateOrCreate(
            ['slug' => 'workshop-laravel-rest-api-'.$year],
            [
                'kategori_event_id' => $kategoris['web-development']->id,
                'judul' => 'Workshop Laravel & REST API Aman',
                'deskripsi' => 'Praktik langsung membangun REST API terproteksi Laravel Sanctum, Policy, validasi input, dan pencegahan SQL injection serta brute force.',
                'pembicara' => 'Raka Pratama, S.Kom.',
                'lokasi' => 'Auditorium Kampus Viktor UNPAM',
                'tanggal_mulai' => now()->addDays(10)->setTime(9, 0),
                'tanggal_selesai' => now()->addDays(10)->setTime(15, 0),
                'kuota' => 50,
                'harga' => 0,
                'banner' => 'images/events/workshop-laravel.jpg',
                'status' => 'dibuka',
                'created_by' => $admin->id,
            ]
        );

        Event::updateOrCreate(
            ['slug' => 'seminar-nasional-ai-sistem-informasi-'.$year],
            [
                'kategori_event_id' => $kategoris['teknologi-ai']->id,
                'judul' => 'Seminar Nasional AI untuk Sistem Informasi',
                'deskripsi' => 'Membahas penerapan kecerdasan buatan pada analisis proses bisnis, otomasi layanan publik, dan etika penggunaan AI di perguruan tinggi.',
                'pembicara' => 'Dr. Nadia Kusuma, M.Kom.',
                'lokasi' => 'Ballroom Serpong Convention Hall',
                'tanggal_mulai' => now()->addDays(18)->setTime(8, 30),
                'tanggal_selesai' => now()->addDays(18)->setTime(13, 0),
                'kuota' => 100,
                'harga' => 50000,
                'banner' => 'images/events/seminar-ai.jpg',
                'status' => 'dibuka',
                'created_by' => $admin->id,
            ]
        );

        $event3 = Event::updateOrCreate(
            ['slug' => 'bootcamp-figma-ui-ux-intensif-'.$year],
            [
                'kategori_event_id' => $kategoris['desain-uiux']->id,
                'judul' => 'Bootcamp Figma UI/UX Intensif',
                'deskripsi' => 'Kelas kuota terbatas (2 kursi) untuk simulasi aturan bisnis kuota penuh. Membahas wireframe, design system, dan interactive prototype.',
                'pembicara' => 'Dinda Maharani',
                'lokasi' => 'Lab Multimedia Gedung A Lt. 3',
                'tanggal_mulai' => now()->addDays(7)->setTime(13, 0),
                'tanggal_selesai' => now()->addDays(7)->setTime(17, 0),
                'kuota' => 2,
                'harga' => 75000,
                'banner' => 'images/events/bootcamp-figma.jpg',
                'status' => 'dibuka',
                'created_by' => $admin->id,
            ]
        );

        Event::updateOrCreate(
            ['slug' => 'webinar-keamanan-siber-dasar-'.$year],
            [
                'kategori_event_id' => $kategoris['teknologi-ai']->id,
                'judul' => 'Webinar Keamanan Siber Dasar',
                'deskripsi' => 'Event contoh yang jadwalnya sudah lewat untuk menguji aturan bisnis penutupan pendaftaran otomatis.',
                'pembicara' => 'Fajar Nugroho, CEH',
                'lokasi' => 'Online via Zoom',
                'tanggal_mulai' => now()->subDays(5)->setTime(10, 0),
                'tanggal_selesai' => now()->subDays(5)->setTime(12, 0),
                'kuota' => 80,
                'harga' => 0,
                'banner' => 'images/events/webinar-cyber.jpg',
                'status' => 'selesai',
                'created_by' => $admin->id,
            ]
        );

        Event::updateOrCreate(
            ['slug' => 'talkshow-umkm-go-digital-tangerang-'.$year],
            [
                'kategori_event_id' => $kategoris['kewirausahaan-digital']->id,
                'judul' => 'Talkshow UMKM Go Digital Tangerang',
                'deskripsi' => 'Berbagi pengalaman membangun identitas merek, katalog digital, dan sistem pemesanan sederhana bagi pelaku UMKM lokal.',
                'pembicara' => 'Hendra Wijaya',
                'lokasi' => 'Aula Gedung Pemuda Tangerang',
                'tanggal_mulai' => now()->addDays(25)->setTime(9, 30),
                'tanggal_selesai' => now()->addDays(25)->setTime(14, 0),
                'kuota' => 40,
                'harga' => 35000,
                'banner' => 'images/events/talkshow-umkm.jpg',
                'status' => 'dibuka',
                'created_by' => $admin->id,
            ]
        );

        Event::updateOrCreate(
            ['slug' => 'kelas-praktik-deploy-laravel-mysql-'.$year],
            [
                'kategori_event_id' => $kategoris['web-development']->id,
                'judul' => 'Kelas Praktik Deploy Laravel & MySQL',
                'deskripsi' => 'Panduan lengkap optimasi cache produksi, konfigurasi environment aman, SSL HTTPS, dan pemeliharaan database MySQL di server.',
                'pembicara' => 'Bagas Saputra, M.T.',
                'lokasi' => 'Lab Rekayasa Perangkat Lunak',
                'tanggal_mulai' => now()->addDays(30)->setTime(13, 0),
                'tanggal_selesai' => now()->addDays(30)->setTime(16, 30),
                'kuota' => 35,
                'harga' => 25000,
                'banner' => 'images/events/kelas-deploy.jpg',
                'status' => 'dibuka',
                'created_by' => $admin->id,
            ]
        );

        Pendaftaran::updateOrCreate(
            ['event_id' => $event1->id, 'peserta_id' => $peserta1->id],
            [
                'kode_tiket' => "SMK-{$year}-0001",
                'status' => 'terkonfirmasi',
                'tanggal_daftar' => now()->subDay(),
                'catatan' => 'Pendaftaran event gratis awal (seeder).',
            ]
        );

        Pendaftaran::updateOrCreate(
            ['event_id' => $event3->id, 'peserta_id' => $peserta2->id],
            [
                'kode_tiket' => "SMK-{$year}-0002",
                'status' => 'menunggu_pembayaran',
                'tanggal_daftar' => now()->subHours(6),
                'catatan' => 'Sisa 1 kursi tersisa untuk uji kuota penuh.',
            ]
        );
    }
}
