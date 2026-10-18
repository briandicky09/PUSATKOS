<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kos_id')->constrained('kos')->onDelete('cascade');
            $table->string('room_number', 50);
            $table->string('room_name', 100)->nullable();
            $table->string('floor', 20)->nullable();
            $table->string('type', 50)->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->enum('status', ['available', 'occupied', 'booked', 'maintenance'])->default('available');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['kos_id', 'room_number']);
            $table->index(['kos_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
