<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\KategoriEventController;
use App\Http\Controllers\Admin\PembayaranAdminController;
use App\Http\Controllers\Admin\PendaftaranAdminController;
use App\Http\Controllers\AuthWebController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PembayaranFileController;
use App\Http\Controllers\Peserta\PendaftaranWebController;
use App\Http\Controllers\ProfileWebController;
use Illuminate\Support\Facades\Route;

// Katalog Publik
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/events/{event:slug}', [HomeController::class, 'show'])->name('events.show');

// Autentikasi Guest
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthWebController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthWebController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');

    Route::get('/register', [AuthWebController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthWebController::class, 'register'])->name('register.store');
});

// Route Terautentikasi Umum
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthWebController::class, 'logout'])->name('logout');
    Route::get('/profil', [ProfileWebController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileWebController::class, 'update'])->name('profile.update');

    // Akses file bukti pembayaran privat (dilindungi PembayaranPolicy)
    Route::get('/pembayaran/{pembayaran}/bukti', [PembayaranFileController::class, 'show'])
        ->name('pembayarans.bukti');
});

// Route Khusus Peserta
Route::middleware(['auth', 'role:peserta'])->group(function () {
    Route::post('/events/{event}/daftar', [PendaftaranWebController::class, 'store'])
        ->name('peserta.pendaftarans.store');

    Route::get('/tiket-saya', [PendaftaranWebController::class, 'index'])
        ->name('peserta.pendaftarans.index');
    Route::get('/tiket-saya/{pendaftaran}', [PendaftaranWebController::class, 'show'])
        ->name('peserta.pendaftarans.show');
    Route::post('/tiket-saya/{pendaftaran}/batal', [PendaftaranWebController::class, 'cancel'])
        ->name('peserta.pendaftarans.cancel');
    Route::post('/tiket-saya/{pendaftaran}/pembayaran', [PendaftaranWebController::class, 'uploadPembayaran'])
        ->name('peserta.pembayarans.store');
});

// Route Khusus Admin
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('kategoris', KategoriEventController::class)
        ->except(['show'])
        ->parameters(['kategoris' => 'kategori']);

    Route::resource('events', EventController::class)
        ->except(['show'])
        ->parameters(['events' => 'event']);

    Route::get('/pendaftarans', [PendaftaranAdminController::class, 'index'])
        ->name('pendaftarans.index');

    Route::get('/pembayarans', [PembayaranAdminController::class, 'index'])
        ->name('pembayarans.index');
    Route::patch('/pembayarans/{pembayaran}/verifikasi', [PembayaranAdminController::class, 'verify'])
        ->name('pembayarans.verify');
});
