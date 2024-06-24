<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddReferenceIdToStudentDashboardJourneyStepsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('student_dashboard_journey_steps', function (Blueprint $table) {

            $table->foreignId('reference_id')
                    ->nullable()
                    ->constrained('student_dashboard_journey_steps', 'id')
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
        Schema::table('student_dashboard_journey_steps', function (Blueprint $table) {

        });
    }
}
