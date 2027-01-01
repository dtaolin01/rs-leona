<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->increments('id');
            $table->string('full_name', 150);
            $table->char('nik', 16)->unique();
            $table->string('phone', 20)->unique();
            $table->text('address');
            $table->string('otp_code', 6)->nullable();
            $table->dateTime('otp_expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
