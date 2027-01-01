<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_members', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('patient_id');
            $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
            $table->string('full_name', 150);
            $table->char('nik', 16)->unique();
            $table->enum('relationship', ['anak', 'pasangan', 'orang_tua', 'lainnya']);
            $table->date('birth_date');
            $table->enum('gender', ['L', 'P']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_members');
    }
};
