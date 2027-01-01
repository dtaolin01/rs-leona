<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('specialists', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 100);
            $table->string('title_code', 10);
            $table->text('description');
            $table->string('icon', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('specialists');
    }
};
