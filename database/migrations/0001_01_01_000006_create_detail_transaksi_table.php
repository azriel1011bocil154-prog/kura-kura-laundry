<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi untuk membuat tabel detail_transaksi.
     * Menyimpan rincian layanan dalam satu nota beserta snapshot harga_satuan saat transaksi dibuat.
     */
    public function up(): void
    {
        if (!Schema::hasTable('detail_transaksi')) {
            Schema::create('detail_transaksi', function (Blueprint $table) {
                // Primary Key: id_detail
                $table->id('id_detail');

                // Foreign Key ke tabel transaksi (cascadeOnDelete agar jika transaksi dibatalkan dalam DB transaction, detail ikut bersih)
                $table->foreignId('id_transaksi')
                    ->constrained('transaksi', 'id_transaksi')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();

                // Foreign Key ke tabel layanan (restrictOnDelete agar layanan yang sudah dipakai transaksi tidak boleh dihapus)
                $table->foreignId('id_layanan')
                    ->constrained('layanan', 'id_layanan')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                // Berat atau jumlah barang: menggunakan decimal(10, 2) agar mendukung angka pecahan seperti 0.2 kg atau 2.5 kg
                $table->decimal('jumlah', 10, 2);

                // Snapshot harga satuan layanan ketika transaksi dibuat (tidak berubah meski harga master layanan diubah di kemudian hari)
                $table->decimal('harga_satuan', 12, 2);

                // Subtotal = jumlah * harga_satuan
                $table->decimal('subtotal', 14, 2);

                // created_at dan updated_at
                $table->timestamps();
            });
        }
    }

    /**
     * Batalkan migrasi (Rollback).
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_transaksi');
    }
};
