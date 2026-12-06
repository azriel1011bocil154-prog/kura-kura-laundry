<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Database lama dibuat sebelum kolom role/phone/is_active ditambahkan ke
 * migrasi create_users_table, sehingga tabel users di lapangan bisa tertinggal.
 * Migrasi ini menyelaraskan skema tanpa menghapus data yang sudah ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 20)->default('admin')->after('email');
            }

            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 25)->nullable()->after('role');
            }

            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('phone');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['is_active', 'phone', 'role'] as $kolom) {
                if (Schema::hasColumn('users', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
