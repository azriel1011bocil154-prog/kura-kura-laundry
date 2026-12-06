<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qris_transaksi', function (Blueprint $table) {
            $table->bigIncrements('id_qris');

            $table->foreignId('id_transaksi')
                ->constrained('transaksi', 'id_transaksi')
                ->cascadeOnUpdate()
                ->restrictOnDelete()
                ->index();

            $table->foreignId('id_user')
                ->constrained('users', 'id')
                ->cascadeOnUpdate()
                ->restrictOnDelete()
                ->index();

            $table->string('order_id', 50)->unique();
            $table->decimal('amount', 14, 2);
            $table->string('status', 20)->default('pending')->index();

            $table->text('qr_string')->nullable();
            $table->text('qr_url')->nullable();
            $table->json('gateway_payload')->nullable();

            $table->dateTime('expires_at')->nullable()->index();
            $table->dateTime('paid_at')->nullable();

            $table->foreignId('id_pembayaran')
                ->nullable()
                ->constrained('pembayaran', 'id_pembayaran')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qris_transaksi');
    }
};
