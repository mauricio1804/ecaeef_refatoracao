<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_equipment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['class_id', 'equipment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_equipment_allocations');
    }
};
