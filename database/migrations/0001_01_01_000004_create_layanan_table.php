<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('layanan', function (Blueprint $table) {
            $table->id('id_layanan');
            $table->string('nama_layanan', 100)->index();
            $table->enum('jenis_layanan', ['Kiloan', 'Satuan'])->index();
            // Satuan hanya Kg (boleh desimal), Pcs, dan Set (wajib bilangan bulat)
            $table->enum('satuan', ['Kg', 'Pcs', 'Set']);
            $table->string('kategori_harga', 50)->index();
            // Durasi estimasi pengerjaan dalam jam (12 = Kilat 12 Jam, 24 = Express 24 Jam, 48 = Reguler 2 Hari, 72 = Reguler 3 Hari)
            $table->unsignedInteger('estimasi_jam')->default(48);
            $table->decimal('harga', 12, 2);
            $table->boolean('perlu_cuci')->default(true);
            $table->boolean('perlu_setrika')->default(true);
            $table->boolean('status_aktif')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('layanan');
    }
};
