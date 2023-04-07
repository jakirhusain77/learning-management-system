<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudentReport;

class CreatePerformanceCoachStudentReportsTable extends Migration
{
    public function up(): void
    {
        Schema::create('performance_coach_student_reports', function (
            Blueprint $table
        ) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();
            $table->longText('comment');
            $table
                ->integer('is_mail_send')
                ->default(PerformanceCoachStudentReport::MAIL_SENT);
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
        Schema::dropIfExists('performance_coach_student_reports');
    }
}
