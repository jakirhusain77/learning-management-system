<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddIsParentStepToStudentDashboardJourneyStepsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('student_dashboard_journey_steps', function (Blueprint $table) {
            $table->integer('is_parent_step')
            ->after('reference_id')
            ->nullable();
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
