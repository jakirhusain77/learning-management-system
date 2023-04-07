<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRangeIdToPerformanceCoachCallSchedules extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('performance_coach_call_schedules', function (
            Blueprint $table
        ) {
            $table
                ->foreignId('range_id')
                ->nullable()
                ->constrained('performance_coach_ranges')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('performance_coach_call_schedules', function (
            Blueprint $table
        ) {
            $table->dropColumn('range_id');
        });
    }
}
