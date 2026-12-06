<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi Tahap 6:
     * 1. Menambahkan kolom total_bayar, sisa_tagihan, dan status_pembayaran pada tabel transaksi
     *    (menggunakan Schema::hasColumn agar bebas duplikasi).
     * 2. Membuat tabel pembayaran untuk menyimpan setiap riwayat pembayaran (DP, pembayaran bertahap, dan pelunasan).
     */
    public function up(): void
    {
        // 1. Tambah kolom ringkasan pembayaran pada tabel transaksi
        Schema::table('transaksi', function (Blueprint $table) {
            if (!Schema::hasColumn('transaksi', 'total_bayar')) {
                $table->decimal('total_bayar', 14, 2)
                    ->default(0)
                    ->after('total_harga');
            }

            if (!Schema::hasColumn('transaksi', 'sisa_tagihan')) {
                $table->decimal('sisa_tagihan', 14, 2)
                    ->default(0)
                    ->after('total_bayar');
            }

            if (!Schema::hasColumn('transaksi', 'status_pembayaran')) {
                // Nilai status: 'Belum Bayar', 'DP', atau 'Lunas'
                $table->string('status_pembayaran', 25)
                    ->default('Belum Bayar')
                    ->after('sisa_tagihan')
                    ->index();
            }
        });

        // Sinkronisasi transaksi lama dari Tahap 4 & 5 agar sisa_tagihan = total_harga - total_bayar
        if (Schema::hasTable('transaksi')) {
            DB::table('transaksi')
                ->where('total_bayar', 0)
                ->where('sisa_tagihan', 0)
                ->update([
                    'sisa_tagihan'      => DB::raw('total_harga'),
                    'status_pembayaran' => 'Belum Bayar',
                ]);
        }

        // 2. Buat tabel pembayaran untuk mencatat setiap transaksi pembayaran (bisa lebih dari 1 kali per nota)
        if (!Schema::hasTable('pembayaran')) {
            Schema::create('pembayaran', function (Blueprint $table) {
                $table->id('id_pembayaran');

                // Nomor kuitansi / bukti pembayaran unik (Contoh: BYR-20261110-001)
                $table->string('kode_pembayaran', 30)->unique();

                // Foreign Key ke tabel transaksi
                $table->foreignId('id_transaksi')
                    ->constrained('transaksi', 'id_transaksi')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                // Foreign Key ke tabel users (Admin / Owner yang mencatat pembayaran)
                $table->foreignId('id_user')
                    ->constrained('users', 'id')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                // Nominal pembayaran yang dibayarkan pada termin ini (wajib > 0)
                $table->decimal('jumlah_bayar', 14, 2);

                // Metode pembayaran: Tunai atau QRIS
                $table->enum('metode_pembayaran', ['Tunai', 'QRIS'])->index();

                // Waktu pembayaran dilakukan/dicatat
                $table->dateTime('tanggal_bayar')->index();

                // Keterangan tambahan (opsional, misalnya: DP awal, Cicilan ke-2, Pelunasan saat ambil)
                $table->string('keterangan', 255)->nullable();

                $table->timestamps();
            });
        }
    }

    /**
     * Batalkan migrasi (Rollback).
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');

        Schema::table('transaksi', function (Blueprint $table) {
            $cols = ['total_bayar', 'sisa_tagihan', 'status_pembayaran'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('transaksi', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
