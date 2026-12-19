<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('peserta_id')->constrained('pesertas')->cascadeOnDelete();
            $table->string('kode_tiket', 30)->unique();
            $table->enum('status', [
                'menunggu_pembayaran',
                'menunggu_verifikasi',
                'terkonfirmasi',
                'dibatalkan',
            ])->default('menunggu_pembayaran');
            $table->dateTime('tanggal_daftar');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'peserta_id'], 'unique_event_peserta');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftarans');
    }
};
