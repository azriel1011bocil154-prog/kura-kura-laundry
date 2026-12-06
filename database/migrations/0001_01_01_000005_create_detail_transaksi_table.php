<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_transaksi', function (Blueprint $table) {
            $table->id('id_detail');

            $table->foreignId('id_transaksi')
                ->constrained('transaksi', 'id_transaksi')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('id_layanan')
                ->nullable()
                ->constrained('layanan', 'id_layanan')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->string('nama_layanan_snapshot', 150)->nullable();
            $table->string('kategori_harga_snapshot', 100)->nullable();
            $table->string('satuan_snapshot', 20)->nullable();

            $table->decimal('jumlah', 10, 2);
            $table->decimal('harga_satuan', 12, 2);
            $table->decimal('subtotal', 14, 2);

            $table->string('status_proses', 30)->default('Diterima')->index();
            $table->dateTime('estimasi_selesai')->nullable()->index();
            $table->string('metode_pengeringan', 20)->nullable();
            $table->unsignedInteger('jumlah_siklus_cuci')->default(1);
            $table->boolean('stok_cuci_dikurangi')->default(false);
            $table->dateTime('waktu_siap_diambil')->nullable();
            $table->dateTime('waktu_diambil')->nullable();

            $table->timestamps();

            $table->index(['id_transaksi', 'id_layanan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_transaksi');
    }
};
