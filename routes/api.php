<?php

use App\Http\Controllers\Api\V1\AdminApiController;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\CatalogApiController;
use App\Http\Controllers\Api\V1\PendaftaranApiController;
use App\Http\Controllers\PembayaranFileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public endpoints
    Route::post('/auth/register', [AuthApiController::class, 'register']);
    Route::post('/auth/login', [AuthApiController::class, 'login'])
        ->middleware('throttle:login');

    Route::get('/kategoris', [CatalogApiController::class, 'kategoris']);
    Route::get('/events', [CatalogApiController::class, 'events']);
    Route::get('/events/{event}', [CatalogApiController::class, 'showEvent']);

    // Protected Sanctum endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthApiController::class, 'logout']);
        Route::get('/profile', [AuthApiController::class, 'profile']);
        Route::put('/profile', [AuthApiController::class, 'updateProfile']);

        // Akses bukti pembayaran privat (dilindungi PembayaranPolicy)
        Route::get('/pembayarans/{pembayaran}/bukti', [PembayaranFileController::class, 'show'])
            ->name('api.pembayarans.bukti');

        // Peserta endpoints
        Route::middleware('role:peserta')->group(function () {
            Route::get('/pendaftarans', [PendaftaranApiController::class, 'index']);
            Route::get('/pendaftarans/{pendaftaran}', [PendaftaranApiController::class, 'show']);
            Route::post('/events/{event}/daftar', [PendaftaranApiController::class, 'store']);
            Route::post('/pendaftarans/{pendaftaran}/batal', [PendaftaranApiController::class, 'cancel']);
            Route::post('/pendaftarans/{pendaftaran}/pembayaran', [PendaftaranApiController::class, 'uploadPembayaran']);
        });

        // Admin endpoints
        Route::prefix('admin')->middleware('role:admin')->group(function () {
            Route::post('/kategoris', [AdminApiController::class, 'storeKategori']);
            Route::put('/kategoris/{kategori}', [AdminApiController::class, 'updateKategori']);
            Route::delete('/kategoris/{kategori}', [AdminApiController::class, 'destroyKategori']);

            Route::post('/events', [AdminApiController::class, 'storeEvent']);
            Route::put('/events/{event}', [AdminApiController::class, 'updateEvent']);
            Route::delete('/events/{event}', [AdminApiController::class, 'destroyEvent']);

            Route::get('/pendaftarans', [AdminApiController::class, 'pendaftarans']);
            Route::get('/pembayarans', [AdminApiController::class, 'pembayarans']);
            Route::patch('/pembayarans/{pembayaran}/verifikasi', [AdminApiController::class, 'verifyPembayaran']);
        });
    });
});
