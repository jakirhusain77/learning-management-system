<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddIsHideForOldToStudentDashboardJourneyStepsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('student_dashboard_journey_steps', function (Blueprint $table) {
           if(!Schema::hasColumn('student_dashboard_journey_steps', 'is_hide_for_old')) {
                $table->boolean('is_hide_for_old')->nullable();
            }
            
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
