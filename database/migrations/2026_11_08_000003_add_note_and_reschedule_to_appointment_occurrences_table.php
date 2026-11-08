<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A justified absence may carry an optional note and point to the one-off make-up
     * appointment created when it was rescheduled.
     */
    public function up(): void
    {
        Schema::table('appointment_occurrences', function (Blueprint $table) {
            $table->text('note')->nullable()->after('status');
            $table->foreignId('rescheduled_appointment_id')
                ->nullable()
                ->after('note')
                ->constrained('appointments')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appointment_occurrences', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rescheduled_appointment_id');
            $table->dropColumn('note');
        });
    }
};
