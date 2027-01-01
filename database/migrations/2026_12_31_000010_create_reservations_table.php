<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('patient_id');
            $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
            $table->unsignedInteger('family_member_id')->nullable();
            $table->foreign('family_member_id')->references('id')->on('family_members')->nullOnDelete();
            $table->unsignedInteger('doctor_schedule_id');
            $table->foreign('doctor_schedule_id')->references('id')->on('doctor_schedules')->restrictOnDelete();
            $table->date('reservation_date');
            $table->time('reservation_time');
            $table->string('queue_number', 10);
            $table->text('complaint')->nullable();
            $table->enum('guarantor', ['umum', 'bpjs', 'asuransi']);
            $table->unsignedInteger('insurance_partner_id')->nullable();
            $table->foreign('insurance_partner_id')->references('id')->on('insurance_partners')->restrictOnDelete();
            $table->string('policy_number', 30)->nullable();
            $table->enum('status', ['menunggu', 'dikonfirmasi', 'selesai', 'dibatalkan'])->default('menunggu');
            $table->enum('created_by', ['pasien', 'admin'])->default('pasien');
            $table->dateTime('created_at')->useCurrent();
            $table->index(['doctor_schedule_id', 'reservation_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
