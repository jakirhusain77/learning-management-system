<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddBookedCallToPerformanceCoachCallSchedulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('performance_coach_call_schedules', function (Blueprint $table) {
            $table->date('booked_call')->nullable();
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
            $table->dropColumn('booked_call');
        });
    }
}
