<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateStudentDashboardJourneyStepsMappingTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('student_dashboard_journey_steps_mapping', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->nullable()
                ->constrained('students', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('step_id')
                ->nullable()
                ->constrained('student_dashboard_journey_steps', 'id')
                ->cascadeOnDelete();
            
            $table->integer('status')->nullable();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->integer('rating')->nullable();
            $table->integer('enrollment_id')->nullable();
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
        Schema::dropIfExists('student_dashboard_journey_steps_mapping');
    }
}
