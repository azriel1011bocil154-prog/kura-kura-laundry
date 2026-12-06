<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi untuk membuat tabel pelanggan.
     * Struktur ini dirancang agar siap berelasi (Foreign Key) dengan tabel transaksi pada tahap berikutnya.
     */
    public function up(): void
    {
        Schema::create('pelanggan', function (Blueprint $table) {
            // Primary Key: id_pelanggan (Unsigned Big Integer Auto Increment)
            $table->id('id_pelanggan');

            // Nama pelanggan (Wajib diisi, diindeks untuk mempercepat pencarian)
            $table->string('nama', 100)->index();

            // Nomor WhatsApp pelanggan (Wajib diisi dan harus unik)
            $table->string('no_telepon', 20)->unique();

            // Alamat pelanggan (Boleh kosong / nullable)
            $table->text('alamat')->nullable();

            // created_at dan updated_at
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi (Rollback).
     */
    public function down(): void
    {
        Schema::dropIfExists('pelanggan');
    }
};
