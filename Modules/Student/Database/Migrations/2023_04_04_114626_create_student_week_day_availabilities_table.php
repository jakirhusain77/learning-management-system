<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateStudentWeekDayAvailabilitiesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('student_week_day_availabilities', function (
            Blueprint $table
        ) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();
            $table
                ->foreignId('range_id')
                ->constrained('performance_coach_ranges')
                ->cascadeOnDelete();
            $table
                ->foreignId('weekday_id')
                ->constrained('week_days')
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
        Schema::dropIfExists('student_week_day_availabilities');
    }
}
