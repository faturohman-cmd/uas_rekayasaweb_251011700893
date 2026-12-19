<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_id')->unique()->constrained('pendaftarans')->cascadeOnDelete();
            $table->unsignedInteger('jumlah_bayar');
            $table->string('metode_pembayaran', 50)->default('transfer_bank');
            $table->string('bukti_path', 255);
            $table->string('bukti_nama_asli', 255);
            $table->string('bukti_mime', 100);
            $table->enum('status_verifikasi', ['pending', 'valid', 'ditolak'])->default('pending');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayarans');
    }
};
