<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddCallSuspendedToPerformanceCoachCallSchedulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('performance_coach_call_schedules', function (Blueprint $table) {
            $table
                ->foreignId('suspended_category_id')
                ->nullable()
                ->constrained('performance_coach_call_suspended_categories')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('performance_coach_call_schedules', function (Blueprint $table) {
            $table->dropColumn('suspended_category_id');
        });
    }
}
