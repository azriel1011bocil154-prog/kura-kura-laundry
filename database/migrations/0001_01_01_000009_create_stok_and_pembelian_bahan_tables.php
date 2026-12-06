<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi Tahap 7:
     * 1. Membuat tabel `bahan` untuk menyimpan master bahan operasional (Sabun Royal, Soklin Liquid, Pewangi, dll.)
     *    lengkap dengan volume_kemasan_ml, volume_tutup_ml, jumlah_tutup_per_siklus, stok_ml, batas_minimum_ml,
     *    dan konfigurasi digunakan_saat_cuci (tidak di-hardcode, dapat diatur oleh Owner).
     * 2. Membuat tabel `pembelian_bahan` untuk menyimpan riwayat belanja bahan beserta snapshot volume_kemasan_ml
     *    dan harga_per_kemasan agar perubahan pengaturan bahan tidak mengubah riwayat lama.
     * 3. Membuat tabel `pemakaian_bahan` untuk mencatat pengurangan stok otomatis ketika pesanan mulai masuk
     *    ke proses pencucian (Dicuci).
     * 4. Menambahkan kolom `jumlah_siklus_cuci` dan `stok_cuci_dikurangi` pada tabel `detail_transaksi`
     *    agar stok dijamin tidak berkurang dua kali apabila status diperbarui atau halaman dimuat ulang.
     */
    public function up(): void
    {
        // 1. Tabel Master Bahan Operasional Laundry
        if (!Schema::hasTable('bahan')) {
            Schema::create('bahan', function (Blueprint $table) {
                $table->id('id_bahan');
                $table->string('nama_bahan', 100)->unique();
                $table->string('kategori', 50)->default('Bahan Cuci');

                // Volume setiap kemasan saat dibeli dalam ml (misal: 1000 ml atau 5000 ml)
                $table->decimal('volume_kemasan_ml', 12, 2);

                // Volume 1 tutup botol dalam ml (misal: 25 ml atau 30 ml)
                $table->decimal('volume_tutup_ml', 10, 2)->default(25);

                // Jumlah tutup botol yang digunakan per 1 siklus pencucian (misal: 2 tutup untuk Sabun Royal & Pewangi)
                $table->decimal('jumlah_tutup_per_siklus', 8, 2)->default(2);

                // Jumlah stok saat ini dalam ml
                $table->decimal('stok_ml', 14, 2)->default(0);

                // Batas minimum stok dalam ml untuk peringatan stok menipis
                $table->decimal('batas_minimum_ml', 14, 2)->default(1000);

                // Apakah bahan ini otomatis digunakan saat siklus pencucian dimulai?
                // (Memungkinkan Owner mengaktifkan/menonaktifkan atau mengatur takaran Soklin Liquid secara dinamis)
                $table->boolean('digunakan_saat_cuci')->default(true)->index();

                $table->text('keterangan')->nullable();
                $table->timestamps();
            });
        }

        // 2. Tabel Pembelian Bahan (Stok Masuk)
        if (!Schema::hasTable('pembelian_bahan')) {
            Schema::create('pembelian_bahan', function (Blueprint $table) {
                $table->id('id_pembelian');
                $table->string('kode_pembelian', 30)->unique();

                // Foreign Key ke tabel bahan
                $table->foreignId('id_bahan')
                    ->constrained('bahan', 'id_bahan')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                // Foreign Key ke tabel users (Owner / Admin yang mencatat pembelian)
                $table->foreignId('id_user')
                    ->constrained('users', 'id')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                // Jumlah kemasan yang dibeli (misal: 3 botol / jerigen / pouch)
                $table->unsignedInteger('jumlah_kemasan');

                // Snapshot volume per kemasan saat pembelian dilakukan (dalam ml)
                $table->decimal('volume_per_kemasan_ml', 12, 2);

                // Total volume stok masuk dalam ml (jumlah_kemasan * volume_per_kemasan_ml)
                $table->decimal('total_volume_masuk_ml', 14, 2);

                // Snapshot harga beli per kemasan
                $table->decimal('harga_per_kemasan', 14, 2);

                // Total nominal pembelian (jumlah_kemasan * harga_per_kemasan)
                $table->decimal('total_harga', 14, 2);

                // Tanggal pembelian dilakukan
                $table->dateTime('tanggal_pembelian')->index();

                $table->string('catatan', 255)->nullable();
                $table->timestamps();
            });
        }

        // 3. Tabel Pemakaian Bahan (Stok Keluar Otomatis Saat Proses Pencucian)
        if (!Schema::hasTable('pemakaian_bahan')) {
            Schema::create('pemakaian_bahan', function (Blueprint $table) {
                $table->id('id_pemakaian');

                // Foreign Key ke tabel transaksi
                $table->foreignId('id_transaksi')
                    ->constrained('transaksi', 'id_transaksi')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();

                // Foreign Key ke tabel detail_transaksi
                $table->foreignId('id_detail')
                    ->constrained('detail_transaksi', 'id_detail')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();

                // Foreign Key ke tabel bahan
                $table->foreignId('id_bahan')
                    ->constrained('bahan', 'id_bahan')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                // Foreign Key ke tabel users (Pengguna yang memulai proses pencucian)
                $table->foreignId('id_user')
                    ->constrained('users', 'id')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                // Jumlah siklus pencucian
                $table->unsignedInteger('jumlah_siklus')->default(1);

                // Snapshot jumlah tutup per siklus dan total tutup yang dipakai
                $table->decimal('jumlah_tutup', 10, 2);

                // Snapshot volume 1 tutup botol dalam ml saat pemakaian terjadi
                $table->decimal('volume_tutup_ml', 10, 2);

                // Total volume yang digunakan dalam ml (jumlah_tutup_per_siklus * volume_tutup_ml * jumlah_siklus)
                $table->decimal('volume_terpakai_ml', 14, 2);

                // Waktu pemakaian bahan tercatat
                $table->dateTime('waktu_pemakaian')->index();

                $table->string('keterangan', 255)->nullable();
                $table->timestamps();

                // Proteksi constraint unik di level database:
                // Satu detail_transaksi tidak boleh memotong bahan yang sama lebih dari satu kali
                $table->unique(['id_detail', 'id_bahan'], 'unik_pemakaian_detail_bahan');
            });
        }

        // 4. Tambah kolom pengunci anti-dobel pada tabel detail_transaksi
        Schema::table('detail_transaksi', function (Blueprint $table) {
            if (!Schema::hasColumn('detail_transaksi', 'jumlah_siklus_cuci')) {
                $table->unsignedInteger('jumlah_siklus_cuci')
                    ->default(1)
                    ->after('metode_pengeringan');
            }

            if (!Schema::hasColumn('detail_transaksi', 'stok_cuci_dikurangi')) {
                $table->boolean('stok_cuci_dikurangi')
                    ->default(false)
                    ->after('jumlah_siklus_cuci');
            }
        });
    }

    /**
     * Batalkan migrasi (Rollback).
     */
    public function down(): void
    {
        Schema::table('detail_transaksi', function (Blueprint $table) {
            foreach (['jumlah_siklus_cuci', 'stok_cuci_dikurangi'] as $col) {
                if (Schema::hasColumn('detail_transaksi', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('pemakaian_bahan');
        Schema::dropIfExists('pembelian_bahan');
        Schema::dropIfExists('bahan');
    }
};
