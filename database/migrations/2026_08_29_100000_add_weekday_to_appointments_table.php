<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->unsignedTinyInteger('weekday')->nullable()->after('end_at')->index();
        });

        DB::table('appointments')
            ->select(['id', 'start_at'])
            ->orderBy('id')
            ->chunkById(200, function ($appointments): void {
                foreach ($appointments as $appointment) {
                    DB::table('appointments')
                        ->where('id', $appointment->id)
                        ->update(['weekday' => Carbon::parse($appointment->start_at)->dayOfWeek]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('weekday');
        });
    }
};
