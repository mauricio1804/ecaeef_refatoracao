<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes for the queries that run on every stock page (availability of each equipment)
     * and on the student sheet (answers of one sheet for one questionnaire).
     */
    public function up(): void
    {
        Schema::table('equipment_loan_items', function (Blueprint $table) {
            $table->index(['equipment_id', 'status']);
        });

        Schema::table('questionnaire_responses', function (Blueprint $table) {
            $table->index(['sheet_id', 'question_id']);
        });
    }

    public function down(): void
    {
        // MySQL may be using these indexes to back the foreign keys, so give them a plain index first.
        Schema::table('equipment_loan_items', function (Blueprint $table) {
            $table->index('equipment_id');
        });
        Schema::table('equipment_loan_items', function (Blueprint $table) {
            $table->dropIndex(['equipment_id', 'status']);
        });

        Schema::table('questionnaire_responses', function (Blueprint $table) {
            $table->index('sheet_id');
        });
        Schema::table('questionnaire_responses', function (Blueprint $table) {
            $table->dropIndex(['sheet_id', 'question_id']);
        });
    }
};
