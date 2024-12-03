<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class UpdateStudentDashboardJourneyStepsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('student_dashboard_journey_steps', function (Blueprint $table) {
            $table->boolean('is_for_old')->nullable();
            $table->boolean('is_for_new')->nullable();
            $table->boolean('is_hide_for_old')->nullable();
            $table->boolean('is_hide_for_new')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('student_dashboard_journey_steps', function (Blueprint $table) {

        });
    }
}
