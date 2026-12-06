<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi Tahap 5:
     * 1. Menambahkan kolom status_pesanan, waktu_siap_diambil, dan waktu_diambil pada tabel transaksi.
     * 2. Menambahkan kolom status_proses, metode_pengeringan, waktu_siap_diambil, dan waktu_diambil pada tabel detail_transaksi.
     * 3. Membuat tabel riwayat_status_pesanan untuk menyimpan log setiap perubahan status, waktu, dan pengguna.
     * Gunakan pengecekan Schema::hasColumn / Schema::hasTable agar tidak menimbulkan duplikasi kolom/tabel.
     */
    public function up(): void
    {
        // 1. Tambah kolom status & timestamp pengambilan pada tabel transaksi
        Schema::table('transaksi', function (Blueprint $table) {
            if (!Schema::hasColumn('transaksi', 'status_pesanan')) {
                $table->string('status_pesanan', 30)
                    ->default('Diterima')
                    ->after('total_harga')
                    ->index();
            }

            if (!Schema::hasColumn('transaksi', 'waktu_siap_diambil')) {
                $table->dateTime('waktu_siap_diambil')
                    ->nullable()
                    ->after('status_pesanan');
            }

            if (!Schema::hasColumn('transaksi', 'waktu_diambil')) {
                $table->dateTime('waktu_diambil')
                    ->nullable()
                    ->after('waktu_siap_diambil');
            }
        });

        // 2. Tambah kolom status per detail layanan & metode pengeringan pada tabel detail_transaksi
        Schema::table('detail_transaksi', function (Blueprint $table) {
            if (!Schema::hasColumn('detail_transaksi', 'status_proses')) {
                $table->string('status_proses', 30)
                    ->default('Diterima')
                    ->after('subtotal')
                    ->index();
            }

            if (!Schema::hasColumn('detail_transaksi', 'metode_pengeringan')) {
                // Pilihan eksklusif: 'mesin' (Dikeringkan) atau 'jemur' (Dijemur)
                $table->enum('metode_pengeringan', ['mesin', 'jemur'])
                    ->nullable()
                    ->after('status_proses');
            }

            if (!Schema::hasColumn('detail_transaksi', 'waktu_siap_diambil')) {
                $table->dateTime('waktu_siap_diambil')
                    ->nullable()
                    ->after('metode_pengeringan');
            }

            if (!Schema::hasColumn('detail_transaksi', 'waktu_diambil')) {
                $table->dateTime('waktu_diambil')
                    ->nullable()
                    ->after('waktu_siap_diambil');
            }
        });

        // 3. Buat tabel riwayat_status_pesanan untuk audit log perubahan status
        if (!Schema::hasTable('riwayat_status_pesanan')) {
            Schema::create('riwayat_status_pesanan', function (Blueprint $table) {
                $table->id('id_riwayat');

                // Relasi ke tabel transaksi
                $table->foreignId('id_transaksi')
                    ->constrained('transaksi', 'id_transaksi')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();

                // Relasi ke detail_transaksi (nullable jika log bersifat umum untuk seluruh nota)
                $table->foreignId('id_detail')
                    ->nullable()
                    ->constrained('detail_transaksi', 'id_detail')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();

                // Pengguna (Admin / Owner) yang melakukan perubahan status
                $table->foreignId('id_user')
                    ->constrained('users', 'id')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                $table->string('status_sebelumnya', 30)->nullable();
                $table->string('status_baru', 30)->index();
                $table->enum('metode_pengeringan', ['mesin', 'jemur'])->nullable();
                $table->string('keterangan', 255)->nullable();
                $table->dateTime('waktu_perubahan')->index();

                $table->timestamps();
            });
        }
    }

    /**
     * Batalkan migrasi (Rollback).
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_pesanan');

        Schema::table('detail_transaksi', function (Blueprint $table) {
            $cols = ['status_proses', 'metode_pengeringan', 'waktu_siap_diambil', 'waktu_diambil'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('detail_transaksi', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('transaksi', function (Blueprint $table) {
            $cols = ['status_pesanan', 'waktu_siap_diambil', 'waktu_diambil'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('transaksi', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
