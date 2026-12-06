<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom estimasi_jam pada tabel layanan
        if (Schema::hasTable('layanan')) {
            Schema::table('layanan', function (Blueprint $table) {
                if (!Schema::hasColumn('layanan', 'estimasi_jam')) {
                    $table->unsignedInteger('estimasi_jam')
                        ->default(48)
                        ->after('kategori_harga');
                }
            });
        }

        // 2. Tambah kolom estimasi_selesai & snapshot nama layanan pada detail_transaksi
        //    serta ubah id_layanan menjadi nullable agar layanan bisa dihapus kapan saja tanpa error FK
        if (Schema::hasTable('detail_transaksi')) {
            Schema::table('detail_transaksi', function (Blueprint $table) {
                if (!Schema::hasColumn('detail_transaksi', 'nama_layanan_snapshot')) {
                    $table->string('nama_layanan_snapshot', 150)->nullable()->after('id_layanan');
                }
                if (!Schema::hasColumn('detail_transaksi', 'kategori_harga_snapshot')) {
                    $table->string('kategori_harga_snapshot', 100)->nullable()->after('nama_layanan_snapshot');
                }
                if (!Schema::hasColumn('detail_transaksi', 'satuan_snapshot')) {
                    $table->string('satuan_snapshot', 20)->nullable()->after('kategori_harga_snapshot');
                }
                if (!Schema::hasColumn('detail_transaksi', 'estimasi_selesai')) {
                    $table->dateTime('estimasi_selesai')->nullable()->after('status_proses')->index();
                }
            });

            // Lepaskan FK restrict lama pada id_layanan jika ada, lalu ubah menjadi nullable + nullOnDelete
            try {
                Schema::table('detail_transaksi', function (Blueprint $table) {
                    $table->dropForeign(['id_layanan']);
                });
            } catch (\Throwable $e) {
                // Abaikan jika nama constraint berbeda atau sudah dilepas
            }

            try {
                Schema::table('detail_transaksi', function (Blueprint $table) {
                    $table->unsignedBigInteger('id_layanan')->nullable()->change();
                    $table->foreign('id_layanan')
                        ->references('id_layanan')
                        ->on('layanan')
                        ->nullOnDelete()
                        ->cascadeOnUpdate();
                });
            } catch (\Throwable $e) {
                // Fallback raw SQL untuk MySQL/MariaDB
                try {
                    DB::statement('ALTER TABLE `detail_transaksi` MODIFY `id_layanan` BIGINT UNSIGNED NULL');
                } catch (\Throwable $e2) {}
            }

            // Isi snapshot nama layanan & estimasi_selesai untuk data detail_transaksi yang sudah ada
            $details = DB::table('detail_transaksi')->get();
            foreach ($details as $dt) {
                $updates = [];
                if ($dt->id_layanan && empty($dt->nama_layanan_snapshot)) {
                    $lyn = DB::table('layanan')->where('id_layanan', $dt->id_layanan)->first();
                    if ($lyn) {
                        $updates['nama_layanan_snapshot'] = $lyn->nama_layanan;
                        $updates['kategori_harga_snapshot'] = $lyn->kategori_harga;
                        $updates['satuan_snapshot'] = $lyn->satuan === 'm2' ? 'Pcs' : $lyn->satuan;
                    }
                }
                if (empty($dt->estimasi_selesai)) {
                    $trx = DB::table('transaksi')->where('id_transaksi', $dt->id_transaksi)->first();
                    if ($trx && $trx->estimasi_selesai) {
                        $updates['estimasi_selesai'] = $trx->estimasi_selesai;
                    }
                }
                if (!empty($updates)) {
                    DB::table('detail_transaksi')->where('id_detail', $dt->id_detail)->update($updates);
                }
            }
        }

        // 3. Hapus tuntas layanan Karpet / Kasur Karpet & satuan m2
        if (Schema::hasTable('layanan')) {
            $karpetIds = DB::table('layanan')
                ->where('nama_layanan', 'like', '%Karpet%')
                ->orWhere('satuan', 'm2')
                ->pluck('id_layanan')
                ->all();

            if (!empty($karpetIds)) {
                if (Schema::hasTable('detail_transaksi')) {
                    DB::table('detail_transaksi')
                        ->whereIn('id_layanan', $karpetIds)
                        ->update(['id_layanan' => null]);
                }
                DB::table('layanan')->whereIn('id_layanan', $karpetIds)->delete();
            }

            // Sinkronkan durasi estimasi_jam
            DB::table('layanan')->where('kategori_harga', 'like', '%Kilat%')->update(['estimasi_jam' => 12]);
            DB::table('layanan')->where('kategori_harga', 'like', '%Express%')->update(['estimasi_jam' => 24]);
            DB::table('layanan')
                ->where('jenis_layanan', 'Kiloan')
                ->where('kategori_harga', 'like', '%Reguler%')
                ->update(['estimasi_jam' => 48]);
            DB::table('layanan')
                ->where('jenis_layanan', 'Satuan')
                ->whereNotIn('estimasi_jam', [12, 24])
                ->update(['estimasi_jam' => 72]);
        }
    }

    public function down(): void
    {
        // Tidak perlu rollback destruktif
    }
};
