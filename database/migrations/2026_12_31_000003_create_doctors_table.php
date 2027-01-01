<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('specialist_id');
            $table->foreign('specialist_id')->references('id')->on('specialists')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('sip_number', 50);
            $table->enum('gender', ['L', 'P'])->nullable();
            $table->string('photo', 255)->nullable();
            $table->text('bio')->nullable();
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
