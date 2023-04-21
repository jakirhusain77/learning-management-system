<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePerformanceCoachStartAndPausesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('performance_coach_start_and_pauses', function (
            Blueprint $table
        ) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->constrained('students')
                ->onDelete('cascade');
            $table->string('status');
            $table->dateTime('pause_request_on');
            $table->dateTime('pause_approved_on')->nullable();
            $table
                ->foreignId('pause_approved_by')
                ->nullable()
                ->constrained('users')
                ->cascadeOnDelete();
            $table->dateTime('resume_request_on')->nullable();
            $table->dateTime('resume_approved_on')->nullable();
            $table
                ->foreignId('resume_approved_by')
                ->nullable()
                ->constrained('users')
                ->cascadeOnDelete();
            $table->dateTime('cancel_pause_request_on')->nullable();
            $table->dateTime('cancel_resume_request_on')->nullable();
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
        Schema::dropIfExists('performance_coach_start_and_pauses');
    }
}
