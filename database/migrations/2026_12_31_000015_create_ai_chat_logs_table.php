<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_chat_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('session_id', 64)->index();
            $table->unsignedInteger('patient_id')->nullable();
            $table->foreign('patient_id')->references('id')->on('patients')->nullOnDelete();
            $table->unsignedInteger('knowledge_base_id')->nullable();
            $table->foreign('knowledge_base_id')->references('id')->on('ai_knowledge_bases')->nullOnDelete();
            $table->text('question');
            $table->text('answer');
            $table->boolean('is_answered')->default(true);
            $table->dateTime('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_chat_logs');
    }
};
