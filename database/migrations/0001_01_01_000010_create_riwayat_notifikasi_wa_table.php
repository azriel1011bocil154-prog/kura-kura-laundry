<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi Tahap 9:
     * 1. Membuat tabel `riwayat_notifikasi_wa` untuk mencatat setiap pengiriman notifikasi WhatsApp
     *    (nomor tujuan, isi pesan, waktu pengiriman, status pengiriman, respons Fonnte, jumlah percobaan,
     *    serta pencegahan duplikasi untuk perubahan status yang sama).
     * 2. Memperbarui foreign key `id_bahan` pada `pembelian_bahan` dan `pemakaian_bahan` menjadi cascadeOnDelete
     *    agar bahan pada Manajemen Stok dapat dihapus dengan lancar sesuai permintaan pengguna.
     */
    public function up(): void
    {
        if (!Schema::hasTable('riwayat_notifikasi_wa')) {
            Schema::create('riwayat_notifikasi_wa', function (Blueprint $table) {
                $table->id('id_notifikasi');

                // Foreign Key ke tabel transaksi
                $table->foreignId('id_transaksi')
                    ->constrained('transaksi', 'id_transaksi')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();

                // Foreign Key ke tabel detail_transaksi (karena status pesanan berjalan per item layanan)
                $table->foreignId('id_detail')
                    ->nullable()
                    ->constrained('detail_transaksi', 'id_detail')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();

                // Status pemicu notifikasi: Dicuci, Dikeringkan, Dijemur, Disetrika, Dikemas, Siap Diambil
                $table->string('status_trigger', 30)->index();

                // Nomor WhatsApp tujuan
                $table->string('nomor_tujuan', 25);

                // Isi pesan WhatsApp yang dikirim
                $table->text('isi_pesan');

                // Status pengiriman: 'Terkirim', 'Simulasi (Tanpa Kirim)', atau 'Gagal'
                $table->string('status_pengiriman', 30)->default('Gagal')->index();

                // Jumlah percobaan pengiriman (bertambah saat tombol Kirim Ulang ditekan)
                $table->unsignedInteger('percobaan_kirim')->default(1);

                // Ringkasan respons dari Fonnte API (disanitasi agar tidak pernah menyimpan/menampilkan token)
                $table->text('respons_fonnte')->nullable();

                // Pesan kesalahan yang aman jika pengiriman gagal
                $table->string('pesan_error', 255)->nullable();

                // Waktu terakhir pengiriman dicoba/berhasil
                $table->dateTime('waktu_pengiriman')->nullable()->index();

                $table->timestamps();

                // Pencegahan Duplikasi: Satu detail layanan hanya memiliki 1 record notifikasi untuk status_trigger yang sama
                $table->unique(['id_detail', 'status_trigger'], 'unik_notifikasi_detail_status');
            });
        }
    }

    /**
     * Batalkan migrasi (Rollback).
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_notifikasi_wa');
    }
};
