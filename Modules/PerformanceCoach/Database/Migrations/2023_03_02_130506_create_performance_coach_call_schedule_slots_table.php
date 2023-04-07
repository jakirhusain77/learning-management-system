<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePerformanceCoachCallScheduleSlotsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('performance_coach_call_schedule_slots', function (
            Blueprint $table
        ) {
            $table->id();
            $table
                ->foreignId('call_id')
                ->constrained('performance_coach_call_schedules')
                ->cascadeOnDelete();
            $table
                ->foreignId('slot_id')
                ->constrained('performance_coach_slots')
                ->cascadeOnDelete();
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
        Schema::dropIfExists('performance_coach_call_schedule_slots');
    }
}
