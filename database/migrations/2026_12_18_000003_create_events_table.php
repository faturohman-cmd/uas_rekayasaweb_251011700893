<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_event_id')->constrained('kategori_events')->restrictOnDelete();
            $table->string('judul', 180);
            $table->string('slug', 200)->unique();
            $table->text('deskripsi');
            $table->string('pembicara', 150);
            $table->string('lokasi', 200);
            $table->dateTime('tanggal_mulai');
            $table->dateTime('tanggal_selesai');
            $table->unsignedInteger('kuota');
            $table->unsignedInteger('harga')->default(0);
            $table->string('banner', 255)->nullable();
            $table->enum('status', ['dibuka', 'penuh', 'ditutup', 'selesai'])->default('dibuka');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
