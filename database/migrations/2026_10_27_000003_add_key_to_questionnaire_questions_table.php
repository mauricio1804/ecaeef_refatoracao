<?php

use Database\Seeders\AnamneseQuestionsSeeder;
use Database\Seeders\AvaliacaoFuncionalQuestionsSeeder;
use Database\Seeders\PerfilBioquimicoQuestionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('questionnaire_questions', function (Blueprint $table) {
            $table->string('key', 100)->nullable()->after('questionnaire_id');
            $table->unique(['questionnaire_id', 'key']);
        });

        // Give the existing questions their stable key (matched by text), keeping the answers linked to them.
        (new AnamneseQuestionsSeeder)->run();
        (new AvaliacaoFuncionalQuestionsSeeder)->run();
        (new PerfilBioquimicoQuestionsSeeder)->run();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // MySQL uses the unique (questionnaire_id, key) index to back the questionnaire_id foreign key,
        // so a plain index must exist before the unique one can be dropped.
        Schema::table('questionnaire_questions', function (Blueprint $table) {
            $table->index('questionnaire_id');
        });

        Schema::table('questionnaire_questions', function (Blueprint $table) {
            $table->dropUnique(['questionnaire_id', 'key']);
            $table->dropColumn('key');
        });
    }
};
