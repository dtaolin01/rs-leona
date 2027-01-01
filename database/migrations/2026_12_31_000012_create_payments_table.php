<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            // Satu pembayaran milik tepat satu order ATAU satu reservasi (R8, R9)
            $table->increments('id');
            $table->unsignedInteger('order_id')->nullable()->unique();
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->unsignedInteger('reservation_id')->nullable()->unique();
            $table->foreign('reservation_id')->references('id')->on('reservations')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->enum('method', ['tunai', 'transfer', 'debit_kredit', 'bpjs', 'asuransi'])->nullable();
            $table->enum('status', ['belum_bayar', 'lunas', 'dibatalkan'])->default('belum_bayar');
            $table->dateTime('paid_at')->nullable();
            $table->unsignedInteger('admin_id')->nullable();
            $table->foreign('admin_id')->references('id')->on('admins')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
