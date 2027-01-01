<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_knowledge_bases', function (Blueprint $table) {
            $table->increments('id');
            $table->enum('category', ['jadwal', 'reservasi', 'bpjs', 'layanan', 'umum', 'darurat']);
            $table->string('keywords', 255);
            $table->string('question', 255);
            $table->text('answer');
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_knowledge_bases');
    }
};
