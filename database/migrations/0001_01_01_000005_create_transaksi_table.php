<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi untuk membuat tabel transaksi.
     * Menghubungkan transaksi dengan pelanggan (id_pelanggan) dan pembuat transaksi (id_user).
     */
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table) {
            // Primary Key: id_transaksi
            $table->id('id_transaksi');

            // Foreign Key ke tabel pelanggan (restrictOnDelete agar pelanggan yang sudah punya transaksi tidak bisa dihapus)
            $table->foreignId('id_pelanggan')
                ->constrained('pelanggan', 'id_pelanggan')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            // Foreign Key ke tabel users sebagai pembuat transaksi (Admin / Owner yang sedang login)
            $table->foreignId('id_user')
                ->constrained('users', 'id')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            // Nomor nota unik dengan format KKL-YYYYMMDD-001
            $table->string('no_nota', 30)->unique();

            // Waktu transaksi dibuat
            $table->dateTime('tanggal_transaksi')->index();

            // Perkiraan laundry selesai (ditentukan oleh Admin/Owner saat input transaksi)
            $table->dateTime('estimasi_selesai')->index();

            // Total seluruh layanan menggunakan tipe decimal (bukan float)
            $table->decimal('total_harga', 14, 2)->default(0);

            // Catatan tambahan khusus pesanan (boleh kosong / nullable)
            $table->text('catatan')->nullable();

            // created_at dan updated_at
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi (Rollback).
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
