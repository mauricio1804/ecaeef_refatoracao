<?php

use App\Models\Estoque\Enums\EquipmentLoanStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loanee_id')->constrained()->restrictOnDelete();
            $table->foreignId('registered_by_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('loaned_at');
            $table->timestamp('due_at')->index();
            $table->timestamp('returned_at')->nullable();
            $table->unsignedSmallInteger('status')->default(EquipmentLoanStatus::Open->value);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_loans');
    }
};
