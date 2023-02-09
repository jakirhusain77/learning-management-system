<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePerformanceCoachCallOutcomesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('performance_coach_call_outcomes', function (
            Blueprint $table
        ) {
            $table->id();
            $table
                ->foreignId('pc_call_schedule_id')
                ->constrained('performance_coach_call_schedules')
                ->cascadeOnDelete();
            $table->longText('outcome');
            $table->longText('link')->nullable();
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
        Schema::dropIfExists('performance_coach_call_outcomes');
    }
}
