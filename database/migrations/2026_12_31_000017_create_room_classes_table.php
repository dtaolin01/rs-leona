<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_classes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 50);
            $table->decimal('price_per_night', 12, 2);
            $table->text('facilities');
            $table->integer('total_beds');
            $table->integer('available_beds');
            $table->unsignedInteger('updated_by')->nullable();
            $table->foreign('updated_by')->references('id')->on('admins')->nullOnDelete();
            $table->dateTime('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_classes');
    }
};
