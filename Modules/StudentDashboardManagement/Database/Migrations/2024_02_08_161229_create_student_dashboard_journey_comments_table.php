<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateStudentDashboardJourneyCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('student_dashboard_journey_comments', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('step_mapping_id')
                ->nullable()
                ->constrained('student_dashboard_journey_steps_mapping', 'id')
                ->cascadeOnDelete();
            $table->text('feedback');
            $table->integer('type')->nullable();
            $table
                ->foreignId('step_id')
                ->nullable()
                ->constrained('student_dashboard_journey_steps', 'id')
                ->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('student_dashboard_journey_comments');
    }
}
