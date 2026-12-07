<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FreshDataSeeder extends Seeder
{
    /**
     * Hapus SEMUA data transaksional (pelanggan, transaksi, pembayaran, dll)
     * TAPI JANGAN hapus data master/seed: users, layanan, bahan.
     * Cocok buat bersihkan database sebelum presentasi/demo.
     */
    public function run(): void
    {
        // Urutan penting: hapus anak dulu (FK), baru parent
        $tablesToTruncate = [
            // Level 3: Anak dari detail_transaksi
            'pemakaian_bahan',
            'riwayat_status_pesanan',
            'riwayat_notifikasi_wa',

            // Level 2: Anak dari transaksi
            'detail_transaksi',
            'pembayaran',
            'qris_transaksi',

            // Level 1: Parent transaksional
            'transaksi',

            // Pelanggan (bisa punya transaksi, tapi transaksi sudah dihapus di atas)
            'pelanggan',

            // Stok pembelian (data transaksional stok)
            'pembelian_bahan',

            // Cache Laravel (opsional, bersihkan juga)
            'cache',
            'jobs',
            'failed_jobs',
        ];

        DB::statement('PRAGMA foreign_keys = OFF;');

        foreach ($tablesToTruncate as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
                $this->command?->info("Truncated: {$table}");
            }
        }

        DB::statement('PRAGMA foreign_keys = ON;');

        // Reset auto-increment (MySQL/SQLite)
        foreach ($tablesToTruncate as $table) {
            if (Schema::hasTable($table)) {
                try {
                    DB::statement("ALTER TABLE {$table} AUTO_INCREMENT = 1");
                } catch (\Throwable) {
                    // SQLite tidak support AUTO_INCREMENT reset via ALTER, abaikan
                }
            }
        }

        $this->command?->info('✅ Database dibersihkan! Data master (users, layanan, bahan) TETAP UTUH.');
    }
}