<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('layanan_bahan')) {
            Schema::create('layanan_bahan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_layanan');
                $table->unsignedBigInteger('id_bahan');
                $table->timestamps();

                $table->unique(['id_layanan', 'id_bahan']);
                $table->foreign('id_layanan')->references('id_layanan')->on('layanan')->onDelete('cascade');
                $table->foreign('id_bahan')->references('id_bahan')->on('bahan')->onDelete('cascade');
            });
        }

        // Seed awal: layanan yang melewati tahap cuci otomatis terhubung ke bahan aktif saat cuci,
        // sedangkan layanan tanpa cuci (misal Setrika Saja) tetap kosong secara default.
        if (Schema::hasTable('layanan') && Schema::hasTable('bahan')) {
            $layananCuciIds = DB::table('layanan')->where('perlu_cuci', true)->pluck('id_layanan');
            $bahanCuciIds = DB::table('bahan')->where('digunakan_saat_cuci', true)->pluck('id_bahan');
            $now = now();

            $rows = [];
            foreach ($layananCuciIds as $idLayanan) {
                foreach ($bahanCuciIds as $idBahan) {
                    $rows[] = [
                        'id_layanan' => $idLayanan,
                        'id_bahan'   => $idBahan,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if (!empty($rows)) {
                DB::table('layanan_bahan')->insertOrIgnore($rows);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('layanan_bahan');
    }
};
