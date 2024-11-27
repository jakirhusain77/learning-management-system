<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddStepParentIdToStudentDashboardJourneyStepsMappingTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('student_dashboard_journey_steps_mapping', function (Blueprint $table) {
            $table->integer('step_sequence_id')->nullable()->after('step_id');
            $table->integer('step_parent_id')->nullable()->after('step_id');
            $table->integer('step_parent_sequence_id')->nullable()->after('step_parent_id');

        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('student_dashboard_journey_steps_mapping', function (Blueprint $table) {

        });
    }
}
