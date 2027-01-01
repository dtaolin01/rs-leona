<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('specialist_id')->nullable();
            $table->foreign('specialist_id')->references('id')->on('specialists')->nullOnDelete();
            $table->string('name', 150);
            $table->enum('category', ['poliklinik', 'penunjang', 'mcu', 'igd', 'rawat_inap']);
            $table->text('description');
            $table->decimal('price', 12, 2)->nullable();
            $table->string('image', 255)->nullable();
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
