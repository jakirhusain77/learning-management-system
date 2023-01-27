<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;

class CreatePerformanceCoachCallSchedulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('performance_coach_call_schedules', static function (
            Blueprint $table
        ) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();

            $table
                ->foreignId('performance_coach_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table
                ->foreignId('category_id')
                ->nullable()
                ->constrained('performance_coach_call_categories')
                ->cascadeOnDelete();

            $table->tinyInteger('type');
            $table
                ->string('is_old_pc')
                ->default(PerformanceCoachCallSchedule::NEW_PERFORMANCE_COACH);
            $table
                ->tinyInteger('status')
                ->default(PerformanceCoachCallSchedule::ACTIVE);
            $table->date('due_on');
            $table->date('overdue_on');
            $table->date('call_initiated_on')->nullable();
            $table->unsignedBigInteger('call_duration')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('performance_coach_call_schedules');
    }
}
