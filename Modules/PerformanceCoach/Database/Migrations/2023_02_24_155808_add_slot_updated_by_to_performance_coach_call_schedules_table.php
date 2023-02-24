<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSlotUpdatedByToPerformanceCoachCallSchedulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('performance_coach_call_schedules', function (Blueprint $table) {
            $table
                ->foreignId('slot_id')
                ->nullable()
                ->constrained('performance_coach_slots')
                ->cascadeOnDelete();
            $table->string('slot_updated_by')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('performance_coach_call_schedules', function (Blueprint $table) {
            $table->dropColumn('slot_id');
            $table->dropColumn('slot_updated_by');
        });
    }
}
