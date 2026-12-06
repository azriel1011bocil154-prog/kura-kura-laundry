<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pastikan detail_transaksi.id_layanan nullable dan FK-nya ke layanan bersifat
     * ON DELETE SET NULL ON UPDATE CASCADE. Migrasi sebelumnya menelan error dengan try/catch
     * sehingga di MySQL produksi FK RESTRICT lama bisa saja masih terpasang.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (!Schema::hasTable('detail_transaksi')
            || !Schema::hasColumn('detail_transaksi', 'id_layanan')
            || !Schema::hasTable('layanan')) {
            return;
        }

        $constraints = DB::select(
            'SELECT DISTINCT CONSTRAINT_NAME AS name
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME = ?',
            ['detail_transaksi', 'id_layanan', 'layanan']
        );

        foreach ($constraints as $constraint) {
            DB::statement('ALTER TABLE `detail_transaksi` DROP FOREIGN KEY `' . str_replace('`', '``', $constraint->name) . '`');
        }

        DB::statement('ALTER TABLE `detail_transaksi` MODIFY `id_layanan` BIGINT UNSIGNED NULL');

        DB::statement(
            'ALTER TABLE `detail_transaksi`
             ADD CONSTRAINT `detail_transaksi_id_layanan_foreign`
             FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id_layanan`)
             ON DELETE SET NULL ON UPDATE CASCADE'
        );
    }

    public function down(): void
    {
        // Sengaja kosong: kondisi sebelumnya (FK RESTRICT) tidak ingin dipulihkan.
    }
};
