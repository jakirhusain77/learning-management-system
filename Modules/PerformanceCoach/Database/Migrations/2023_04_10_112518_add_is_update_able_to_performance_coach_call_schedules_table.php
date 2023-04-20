<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;

class AddIsUpdateAbleToPerformanceCoachCallSchedulesTable extends Migration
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
                ->string('is_update_able')
                ->default(PerformanceCoachCallSchedule::IS_UPDATE_ABLE);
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
            $table->dropColumn('is_update_able');
        });
    }
}
