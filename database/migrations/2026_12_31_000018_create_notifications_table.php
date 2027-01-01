<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('patient_id');
            $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
            $table->unsignedInteger('reservation_id')->nullable();
            $table->foreign('reservation_id')->references('id')->on('reservations')->cascadeOnDelete();
            $table->unsignedInteger('order_id')->nullable();
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->enum('channel', ['whatsapp', 'web']);
            $table->enum('type', ['otp', 'konfirmasi', 'pengingat_h1', 'pembatalan', 'status_bayar']);
            $table->text('message');
            $table->enum('status', ['terkirim', 'gagal'])->default('terkirim');
            $table->dateTime('sent_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
